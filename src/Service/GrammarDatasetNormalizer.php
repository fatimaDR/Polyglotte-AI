<?php

namespace App\Service;

use App\Dto\GrammarDatasetExampleDto;

final class GrammarDatasetNormalizer
{
    /**
     * @param array<string, mixed> $source
     * @param array<string, mixed> $row
     * @return list<GrammarDatasetExampleDto>
     */
    public function normalize(array $source, array $row, ?string $forcedLanguage = null): array
    {
        $resolvedLanguage = $this->resolveLanguage($source, $row);
        if (isset($source['language_field']) && is_string($source['language_field']) && $resolvedLanguage === null) {
            return [];
        }

        if ($forcedLanguage !== null && $resolvedLanguage !== null && $resolvedLanguage !== $forcedLanguage) {
            return [];
        }

        $language = $forcedLanguage ?? $resolvedLanguage;
        if ($language === null || !in_array($language, ['fr', 'en'], true)) {
            return [];
        }

        $incorrect = $this->fieldAsString($row, (string) ($source['incorrect_field'] ?? ''));
        $correctValues = $this->fieldAsStringList($row, (string) ($source['correct_field'] ?? ''));

        if (isset($source['strip_incorrect_prefix']) && is_string($source['strip_incorrect_prefix'])) {
            $incorrect = $this->stripPrefix($incorrect, $source['strip_incorrect_prefix']);
        }

        $incorrect = $this->cleanSentence($incorrect);
        $errorType = $this->resolveErrorType($source, $row);
        $level = $this->normalizeLevel(isset($source['level']) ? (string) $source['level'] : 'A1');
        $sourceKey = isset($source['key']) && is_string($source['key']) ? $source['key'] : null;
        $explanation = $this->fieldAsNullableString($row, isset($source['explanation_field']) ? (string) $source['explanation_field'] : '');

        $examples = [];
        foreach ($correctValues as $correct) {
            $correct = $this->cleanSentence($correct);
            if ($incorrect === '' || $correct === '' || $incorrect === $correct) {
                continue;
            }

            $examples[] = new GrammarDatasetExampleDto(
                $language,
                $incorrect,
                $correct,
                $errorType,
                $level,
                $sourceKey,
                $explanation,
            );
        }

        return $examples;
    }

    /**
     * @param array<string, mixed> $source
     * @param array<string, mixed> $row
     */
    private function resolveLanguage(array $source, array $row): ?string
    {
        $languageField = isset($source['language_field']) && is_string($source['language_field']) ? $source['language_field'] : null;
        if ($languageField !== null) {
            if (!isset($row[$languageField])) {
                return null;
            }

            $rawLanguage = (string) $row[$languageField];
            if (isset($source['language_map']) && is_array($source['language_map']) && isset($source['language_map'][$rawLanguage])) {
                $mapped = $source['language_map'][$rawLanguage];
                return is_string($mapped) ? $mapped : null;
            }

            return in_array($rawLanguage, ['fr', 'en'], true) ? $rawLanguage : null;
        }

        if (isset($source['languages']) && is_array($source['languages']) && count($source['languages']) === 1) {
            $language = reset($source['languages']);
            return is_string($language) ? $language : null;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $source
     * @param array<string, mixed> $row
     */
    private function resolveErrorType(array $source, array $row): string
    {
        $values = [];
        foreach (['error_type_field', 'secondary_error_type_field'] as $fieldConfig) {
            if (!isset($source[$fieldConfig]) || !is_string($source[$fieldConfig])) {
                continue;
            }

            $field = $source[$fieldConfig];
            if (!array_key_exists($field, $row)) {
                continue;
            }

            $fieldValue = $row[$field];
            if (is_array($fieldValue)) {
                foreach ($fieldValue as $item) {
                    if (is_string($item) && trim($item) !== '') {
                        $values[] = trim($item);
                    }
                }
            } elseif (is_string($fieldValue) && trim($fieldValue) !== '') {
                $values[] = trim($fieldValue);
            }
        }

        if ($values !== []) {
            return implode(',', array_values(array_unique($values)));
        }

        return isset($source['error_type']) && is_string($source['error_type']) ? $source['error_type'] : 'unknown';
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fieldAsString(array $row, string $field): string
    {
        if ($field === '' || !array_key_exists($field, $row)) {
            return '';
        }

        $value = $row[$field];

        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @param array<string, mixed> $row
     * @return list<string>
     */
    private function fieldAsStringList(array $row, string $field): array
    {
        if ($field === '' || !array_key_exists($field, $row)) {
            return [];
        }

        $value = $row[$field];
        if (is_array($value)) {
            $values = [];
            foreach ($value as $item) {
                if (is_scalar($item) && trim((string) $item) !== '') {
                    $values[] = trim((string) $item);
                }
            }

            return array_values(array_unique($values));
        }

        return is_scalar($value) && trim((string) $value) !== '' ? [trim((string) $value)] : [];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fieldAsNullableString(array $row, string $field): ?string
    {
        if ($field === '' || !array_key_exists($field, $row) || !is_scalar($row[$field])) {
            return null;
        }

        $value = trim((string) $row[$field]);

        return $value === '' ? null : $value;
    }

    private function stripPrefix(string $value, string $prefix): string
    {
        $trimmed = ltrim($value);

        return stripos($trimmed, $prefix) === 0 ? trim(substr($trimmed, strlen($prefix))) : $value;
    }

    private function cleanSentence(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function normalizeLevel(string $level): string
    {
        $level = strtoupper(trim($level));

        return in_array($level, ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], true) ? $level : 'A1';
    }
}
