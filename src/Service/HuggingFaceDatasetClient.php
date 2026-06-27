<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final class HuggingFaceDatasetClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $rowsUrl,
        private readonly int $timeout,
        private readonly bool $verifySsl,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchRows(string $dataset, string $config, string $split, int $offset, int $length): array
    {
        $query = http_build_query([
            'dataset' => $dataset,
            'config' => $config,
            'split' => $split,
            'offset' => $offset,
            'length' => $length,
        ]);

        $url = rtrim($this->rowsUrl, '?') . '?' . $query;

        try {
            $response = $this->httpClient->request('GET', $url, [
                'headers' => [
                    'Accept' => 'application/json',
                ],
                'timeout' => $this->timeout,
                'verify_peer' => $this->verifySsl,
                'verify_host' => $this->verifySsl,
            ]);
            $raw = $response->getContent(false);
            $httpCode = $response->getStatusCode();
        } catch (\Throwable $e) {
            throw new \RuntimeException(sprintf('Hugging Face request failed for "%s": %s', $dataset, $e->getMessage()), 0, $e);
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException(sprintf('Hugging Face returned non-JSON data for "%s".', $dataset));
        }

        if ($httpCode >= 400) {
            $message = isset($decoded['error']) && is_string($decoded['error']) ? $decoded['error'] : 'unknown error';
            throw new \RuntimeException(sprintf('Hugging Face dataset "%s" failed with HTTP %d: %s', $dataset, $httpCode, $message));
        }

        if (!is_array($decoded['rows'] ?? null)) {
            return [];
        }

        $rows = [];
        foreach ($decoded['rows'] as $rowEnvelope) {
            if (is_array($rowEnvelope) && is_array($rowEnvelope['row'] ?? null)) {
                $rows[] = $rowEnvelope['row'];
            }
        }

        return $rows;
    }
}
