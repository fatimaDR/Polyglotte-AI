<?php

namespace App\Service;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

final class TutorPipelineService
{
    public function __construct(
        private readonly JwtService $jwtService,
        private readonly TutorPromptService $tutorPromptService,
        private readonly TutorSpeechToTextService $speechToTextService,
        private readonly TutorLlmService $llmService,
        private readonly TutorTextToSpeechService $textToSpeechService,
        private readonly TutorMemoryService $memoryService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function interact(array $payload, ?string $authorizationHeader): array
    {
        $language = isset($payload['language']) ? trim((string) $payload['language']) : 'fr';
        $textInput = isset($payload['text']) ? trim((string) $payload['text']) : '';
        $audioBase64 = isset($payload['audio']) ? trim((string) $payload['audio']) : '';

        if ($textInput === '' && $audioBase64 === '') {
            throw new BadRequestHttpException('Le champ text ou audio est obligatoire.');
        }

        $transcript = $textInput;
        if ($transcript === '' && $audioBase64 !== '') {
            $transcript = $this->speechToTextService->transcribeBase64Audio($audioBase64, $language);
        }

        $token = $this->jwtService->getBearerToken($authorizationHeader);
        $claims = $token ? $this->jwtService->decodeToken($token) : null;
        
        if ($token !== null && $claims === null) {
            throw new UnauthorizedHttpException('Bearer', 'Session expiree. Veuillez vous reconnecter.');
        }

        $userId = $this->resolveUserId($claims);
        $memory = $userId === null ? $this->createAnonymousMemory() : $this->memoryService->load($userId);

        $llmResponse = $this->llmService->buildTutorResponse(
            $this->tutorPromptService->getSystemPrompt(),
            $transcript,
            $language,
            $memory
        );

        $audioResponse = $this->textToSpeechService->synthesizeBase64($llmResponse['text'], $language);

        $updatedMemory = $userId === null
            ? $this->createAnonymousMemory($transcript, $llmResponse['detectedLevel'], $llmResponse['detectedErrors'])
            : $this->memoryService->storeInteraction(
                $userId,
                $transcript,
                $llmResponse['detectedLevel'],
                $llmResponse['detectedErrors']
            );

        return [
            'input' => [
                'language' => $language,
                'transcript' => $transcript,
            ],
            'output' => [
                'text' => $llmResponse['text'],
                'audio' => $audioResponse,
            ],
            'memory' => $updatedMemory,
        ];
    }

    /**
     * @param array<string, mixed>|null $claims
     */
    private function resolveUserId(?array $claims): ?string
    {
        if (!is_array($claims) || !isset($claims['sub'])) {
            return null;
        }

        $userId = trim((string) $claims['sub']);

        return $userId === '' ? null : $userId;
    }

    /**
     * @param array<int, string> $detectedErrors
     * @return array<string, mixed>
     */
    private function createAnonymousMemory(
        ?string $input = null,
        string $level = 'A1',
        array $detectedErrors = [],
    ): array {
        $history = [];
        if ($input !== null && trim($input) !== '') {
            $history[] = [
                'at' => (new \DateTimeImmutable())->format(DATE_ATOM),
                'input' => trim($input),
            ];
        }

        return [
            'userId' => 'anonymous',
            'level' => $this->normalizeLevel($level),
            'errors' => $this->normalizeErrors($detectedErrors),
            'history' => $history,
            'updatedAt' => $history === [] ? null : (new \DateTimeImmutable())->format(DATE_ATOM),
            'persistent' => false,
        ];
    }

    private function normalizeLevel(string $level): string
    {
        $level = strtoupper(trim($level));

        return in_array($level, ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], true) ? $level : 'A1';
    }

    /**
     * @param array<mixed> $errors
     * @return array<int, string>
     */
    private function normalizeErrors(array $errors): array
    {
        $normalized = [];
        foreach ($errors as $error) {
            if (!is_string($error)) {
                continue;
            }

            $error = trim($error);
            if ($error !== '') {
                $normalized[] = mb_substr($error, 0, 255);
            }
        }

        return array_values(array_unique($normalized));
    }
}
