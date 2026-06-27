<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client HTTP pour l'API Ollama (LLM local).
 * Remplace OpenAIClient — Ollama n'a pas besoin de clé API.
 * Endpoints utilisés :
 *   POST /api/chat     → complétion avec historique de messages
 *   POST /api/generate → complétion simple (prompt brut)
 *   GET  /api/tags     → liste les modèles disponibles
 */
final class OllamaClient
{
    /**
     * @param string $baseUrl  Ex: http://localhost:11434
     * @param string $model    Ex: tinyllama, gemma:2b, mistral
     * @param int    $timeout  Timeout en secondes
     */
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
        private readonly string $model,
        private readonly int    $timeout = 300,
    ) {
    }

    // ─────────────────────────────────────────────────────────────
    // API PUBLIQUE
    // ─────────────────────────────────────────────────────────────

    /**
     * Envoie une liste de messages et retourne la réponse du modèle.
     *
     * @param  array<array{role: string, content: string}> $messages
     * @param  array<string, mixed>                        $options
     * @return string
     */
    public function chat(array $messages, array $options = []): string
    {
        $payload = array_merge([
            'model'    => $this->model,
            'messages' => $messages,
            'stream'   => false,
        ], $options);

        $response = $this->postJson('/api/chat', $payload);

        $content = $response['message']['content'] ?? null;
        if (!is_string($content) || $content === '') {
            throw new \RuntimeException('Réponse Ollama vide ou format inattendu.');
        }

        return $content;
    }

    /**
     * Génération simple depuis un prompt brut.
     *
     * @param  string               $prompt
     * @param  array<string, mixed> $options
     * @return string
     */
    public function generate(string $prompt, array $options = []): string
    {
        $payload = array_merge([
            'model'  => $this->model,
            'prompt' => $prompt,
            'stream' => false,
        ], $options);

        $response = $this->postJson('/api/generate', $payload);

        $content = $response['response'] ?? null;
        if (!is_string($content) || $content === '') {
            throw new \RuntimeException('Réponse Ollama generate vide ou format inattendu.');
        }

        return $content;
    }

    /**
     * Liste les modèles installés localement.
     *
     * @return array<string>
     */
    public function listModels(): array
    {
        $response = $this->getJson('/api/tags');
        return array_column($response['models'] ?? [], 'name');
    }

    /**
     * Vérifie qu'Ollama tourne et que le modèle est disponible.
     *
     * @throws \RuntimeException
     */
    public function healthCheck(): void
    {
        try {
            $models = $this->listModels();
        } catch (\RuntimeException $e) {
            throw new \RuntimeException('Ollama inaccessible : ' . $e->getMessage());
        }

        $modelBase = explode(':', $this->model)[0];
        $found = array_filter($models, fn(string $m) => str_starts_with($m, $modelBase));

        if (empty($found)) {
            throw new \RuntimeException(sprintf(
                'Le modèle "%s" n\'est pas installé. Modèles disponibles : %s',
                $this->model,
                implode(', ', $models) ?: '(aucun)',
            ));
        }
    }

    // ─────────────────────────────────────────────────────────────
    // MÉTHODES PRIVÉES
    // ─────────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function postJson(string $path, array $payload): array
    {
        $url = rtrim($this->baseUrl, '/') . $path;
        try {
            $response = $this->httpClient->request('POST', $url, [
                'json' => $payload,
                'timeout' => $this->timeout,
                'verify_peer' => false,
                'verify_host' => false,
            ]);
            $raw = $response->getContent(false);
            $httpCode = $response->getStatusCode();
        } catch (\Throwable $e) {
            throw new \RuntimeException("Erreur réseau Ollama ($path) : " . $e->getMessage(), 0, $e);
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            throw new \RuntimeException("Réponse Ollama non JSON pour $path : " . substr($raw, 0, 200));
        }

        if ($httpCode >= 400) {
            $msg = $decoded['error'] ?? "Erreur HTTP $httpCode";
            throw new \RuntimeException("Ollama ($path) HTTP $httpCode : $msg");
        }

        return $decoded;
    }

    /**
     * @return array<string, mixed>
     */
    private function getJson(string $path): array
    {
        $url = rtrim($this->baseUrl, '/') . $path;
        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => $this->timeout,
                'verify_peer' => false,
                'verify_host' => false,
            ]);
            $raw = $response->getContent(false);
            $httpCode = $response->getStatusCode();
        } catch (\Throwable $e) {
            throw new \RuntimeException("Erreur réseau Ollama ($path) : " . $e->getMessage(), 0, $e);
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            throw new \RuntimeException("Réponse Ollama non JSON pour $path : " . substr($raw, 0, 200));
        }

        if ($httpCode >= 400) {
            $msg = $decoded['error'] ?? "Erreur HTTP $httpCode";
            throw new \RuntimeException("Ollama ($path) HTTP $httpCode : $msg");
        }

        return $decoded;
    }
}
