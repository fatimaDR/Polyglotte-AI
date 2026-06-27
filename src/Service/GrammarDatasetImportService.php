<?php

namespace App\Service;

final class GrammarDatasetImportService
{
    /**
     * @param list<array<string, mixed>> $datasetSources
     */
    public function __construct(
        private readonly HuggingFaceDatasetClient $client,
        private readonly GrammarDatasetNormalizer $normalizer,
        private readonly string $rawDatasetDir,
        private readonly string $processedDatasetDir,
        private readonly array $datasetSources,
        private readonly int $defaultLimit,
        private readonly int $defaultPageSize,
    ) {
    }

    /**
     * @return array{imported: list<array<string, mixed>>, skipped: list<array<string, mixed>>, failed: list<array<string, mixed>>}
     */
    public function import(?string $language = null, ?string $sourceKey = null, ?int $limit = null, ?int $pageSize = null): array
    {
        $this->ensureLanguageDirectories($this->rawDatasetDir);
        $this->ensureLanguageDirectories($this->processedDatasetDir);
        $result = ['imported' => [], 'skipped' => [], 'failed' => []];
        $limit = max(1, $limit ?? $this->defaultLimit);
        $pageSize = max(1, min($pageSize ?? $this->defaultPageSize, 100));

        foreach ($this->datasetSources as $source) {
            if (!$this->matchesSource($source, $language, $sourceKey)) {
                continue;
            }

            if (($source['enabled'] ?? false) !== true) {
                $result['skipped'][] = [
                    'source' => $source['key'] ?? 'unknown',
                    'reason' => $source['reason'] ?? 'Source disabled.',
                ];
                continue;
            }

            try {
                $result['imported'] = array_merge($result['imported'], $this->importSource($source, $language, $limit, $pageSize));
            } catch (\Throwable $exception) {
                $result['failed'][] = [
                    'source' => $source['key'] ?? 'unknown',
                    'dataset' => $source['dataset'] ?? 'unknown',
                    'message' => $exception->getMessage(),
                ];
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $source
     * @return list<array<string, mixed>>
     */
    private function importSource(array $source, ?string $language, int $limit, int $pageSize): array
    {
        $sourceKey = $this->requireString($source, 'key');
        $dataset = $this->requireString($source, 'dataset');
        $config = isset($source['config']) && is_string($source['config']) ? $source['config'] : 'default';
        $splits = isset($source['splits']) && is_array($source['splits']) ? $source['splits'] : ['train'];
        $languages = $this->resolveLanguages($source, $language);
        $summary = [];

        foreach ($languages as $targetLanguage) {
            $processedExamples = [];
            $rawRows = 0;
            $rawPaths = [];

            foreach ($splits as $split) {
                if (!is_string($split) || $split === '') {
                    continue;
                }

                $offset = 0;
                $written = 0;
                $path = $this->rawFilePath($targetLanguage, $sourceKey, $split);
                $handle = fopen($path, 'wb');
                if ($handle === false) {
                    throw new \RuntimeException(sprintf('Unable to write raw dataset file "%s".', $path));
                }

                try {
                    while ($written < $limit) {
                        $length = min($pageSize, $limit - $written);
                        $rows = $this->client->fetchRows($dataset, $config, $split, $offset, $length);
                        if ($rows === []) {
                            break;
                        }

                        foreach ($rows as $row) {
                            fwrite($handle, json_encode([
                                'source' => $sourceKey,
                                'dataset' => $dataset,
                                'config' => $config,
                                'split' => $split,
                                'target_language' => $targetLanguage,
                                'row' => $row,
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
                            $written++;
                            $rawRows++;

                            foreach ($this->normalizer->normalize($source, $row, $targetLanguage) as $example) {
                                $key = sha1($example->language . "\n" . $example->incorrect . "\n" . $example->correct . "\n" . $example->errorType);
                                $processedExamples[$key] = $example->toArray();
                            }

                            if ($written >= $limit) {
                                break;
                            }
                        }

                        $offset += count($rows);
                    }
                } finally {
                    fclose($handle);
                }

                $rawPaths[] = $path;
            }

            $processedPath = $this->processedFilePath($targetLanguage, $sourceKey);
            $processedRecords = array_values($processedExamples);
            usort($processedRecords, static fn (array $a, array $b): int => strcmp((string) ($a['incorrect'] ?? ''), (string) ($b['incorrect'] ?? '')));
            $this->writeProcessedFile($processedPath, $processedRecords);

            $summary[] = [
                'source' => $sourceKey,
                'language' => $targetLanguage,
                'raw_rows' => $rawRows,
                'processed_records' => count($processedRecords),
                'raw_paths' => $rawPaths,
                'processed_path' => $processedPath,
            ];
        }

        return $summary;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function matchesSource(array $source, ?string $language, ?string $sourceKey): bool
    {
        if ($sourceKey !== null && ($source['key'] ?? null) !== $sourceKey) {
            return false;
        }

        if ($language === null) {
            return true;
        }

        return isset($source['languages']) && is_array($source['languages']) && in_array($language, $source['languages'], true);
    }

    /**
     * @param array<string, mixed> $source
     * @return list<string>
     */
    private function resolveLanguages(array $source, ?string $language): array
    {
        if ($language !== null) {
            return [$language];
        }

        $languages = [];
        if (isset($source['languages']) && is_array($source['languages'])) {
            foreach ($source['languages'] as $sourceLanguage) {
                if (is_string($sourceLanguage) && in_array($sourceLanguage, ['fr', 'en'], true)) {
                    $languages[] = $sourceLanguage;
                }
            }
        }

        return array_values(array_unique($languages));
    }

    private function ensureLanguageDirectories(string $baseDir): void
    {
        foreach (['fr', 'en'] as $language) {
            $dir = $baseDir . DIRECTORY_SEPARATOR . $language;
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new \RuntimeException(sprintf('Unable to create dataset directory "%s".', $dir));
            }
        }
    }

    private function rawFilePath(string $language, string $sourceKey, string $split): string
    {
        return $this->rawDatasetDir
            . DIRECTORY_SEPARATOR
            . $language
            . DIRECTORY_SEPARATOR
            . preg_replace('/[^a-z0-9_\\-]+/i', '_', $sourceKey . '_' . $split)
            . '.jsonl';
    }

    private function processedFilePath(string $language, string $sourceKey): string
    {
        return $this->processedDatasetDir
            . DIRECTORY_SEPARATOR
            . $language
            . DIRECTORY_SEPARATOR
            . preg_replace('/[^a-z0-9_\\-]+/i', '_', $sourceKey)
            . '.json';
    }

    /**
     * @param list<array<string, mixed>> $records
     */
    private function writeProcessedFile(string $path, array $records): void
    {
        $encoded = json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($encoded)) {
            throw new \RuntimeException(sprintf('Unable to encode processed dataset file "%s".', $path));
        }

        if (file_put_contents($path, $encoded . "\n") === false) {
            throw new \RuntimeException(sprintf('Unable to write processed dataset file "%s".', $path));
        }
    }

    /**
     * @param array<string, mixed> $source
     */
    private function requireString(array $source, string $key): string
    {
        if (!isset($source[$key]) || !is_string($source[$key]) || $source[$key] === '') {
            throw new \RuntimeException(sprintf('Grammar dataset source is missing "%s".', $key));
        }

        return $source[$key];
    }
}
