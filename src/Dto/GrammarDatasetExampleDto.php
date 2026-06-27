<?php

namespace App\Dto;

final readonly class GrammarDatasetExampleDto
{
    public function __construct(
        public string $language,
        public string $incorrect,
        public string $correct,
        public string $errorType,
        public string $level,
        public ?string $source = null,
        public ?string $explanation = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $includeMetadata = false): array
    {
        $data = [
            'language' => $this->language,
            'incorrect' => $this->incorrect,
            'correct' => $this->correct,
            'error_type' => $this->errorType,
            'level' => $this->level,
        ];

        if ($includeMetadata) {
            $data['source'] = $this->source;
            $data['explanation'] = $this->explanation;
        }

        return $data;
    }
}
