<?php

namespace App\Service;

final class TutorLlmService
{
    public function __construct(
        private readonly OllamaClient $ollamaClient,
        private readonly string $llmModel,
    ) {
    }

    /**
     * @param  array<string, mixed> $memory
     * @return array{text: string, detectedLevel: string, detectedErrors: array<int, string>}
     */
    public function buildTutorResponse(
        string $systemPrompt,
        string $userText,
        string $language,
        array  $memory,
    ): array {
        $level  = isset($memory['level']) && is_string($memory['level']) ? $memory['level'] : 'A1';
        $errors = is_array($memory['errors'] ?? null) ? $memory['errors'] : [];

        // Ollama ne supporte pas response_format:json_object
        // → on impose le JSON explicitement dans le prompt
        $jsonInstruction = implode("\n", [
            'Réponds UNIQUEMENT avec un objet JSON valide, sans texte avant ni après.',
            'Format obligatoire :',
            '{"text":"<réponse pédagogique>","detectedLevel":"<A1|A2|B1|B2|C1|C2>","detectedErrors":["<erreur1>","<erreur2>"]}',
        ]);

        $userPrompt = sprintf(
            "Langue cible : %s\nNiveau estimé : %s\nErreurs fréquentes : %s\nTexte de l'apprenant : %s",
            $language,
            $level,
            json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $userText,
        );
        
        $systemPrompt .= sprintf(
            "\n\nNiveau actuel de l'apprenant : %s\nErreurs fréquentes : %s",
            $level,
            json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        
        $rawContent = $this->ollamaClient->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'system', 'content' => $jsonInstruction],
            ['role' => 'user',   'content' => $userPrompt],
        ], [
            'options' => ['temperature' => 0.3, 'top_p' => 0.9],
        ]);

        return $this->parseResponse($rawContent, $level);
    }

    /**
     * Parse la réponse JSON avec fallback si le modèle ajoute du texte autour.
     * (comportement fréquent avec gemma:2b / tinyllama)
     *
     * @return array{text: string, detectedLevel: string, detectedErrors: array<int, string>}
     */
    private function parseResponse(string $rawContent, string $fallbackLevel): array
    {
        // Tentative 1 : JSON direct
        $decoded = json_decode($rawContent, true);

        // Tentative 2 : extraction du bloc JSON dans la réponse
        if (!is_array($decoded)) {
            if (preg_match('/\{.*\}/s', $rawContent, $matches)) {
                $decoded = json_decode($matches[0], true);
            }
        }

        // Fallback : texte brut si JSON non respecté
        if (!is_array($decoded)) {
            return [
                'text'           => trim($rawContent),
                'detectedLevel'  => $fallbackLevel,
                'detectedErrors' => [],
            ];
        }

        $detectedErrors = [];
        if (is_array($decoded['detectedErrors'] ?? null)) {
            foreach ($decoded['detectedErrors'] as $err) {
                if (is_string($err) && $err !== '') {
                    $detectedErrors[] = $err;
                }
            }
        }

        return [
            'text'           => isset($decoded['text']) && is_string($decoded['text'])
                                    ? $decoded['text']
                                    : trim($rawContent),
            'detectedLevel'  => isset($decoded['detectedLevel']) && is_string($decoded['detectedLevel'])
                                    ? $decoded['detectedLevel']
                                    : $fallbackLevel,
            'detectedErrors' => $detectedErrors,
        ];
    }
}
