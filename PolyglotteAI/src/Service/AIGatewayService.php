<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AIGatewayService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $aiServiceUrl
    ) {}

    /**
     * Send a chat message to the Gemini-powered FastAPI microservice.
     */
    public function chat(
        string $userMessage,
        array  $history,
        string $language,
        string $level,
        string $mode
    ): string {
        try {
            $response = $this->httpClient->request('POST', $this->aiServiceUrl . '/chat', [
                'json'    => [
                    'message'  => $userMessage,
                    'history'  => $history,
                    'language' => $language,
                    'level'    => $level,
                    'mode'     => $mode,
                ],
                'timeout' => 60,
            ]);

            return $response->toArray()['reply'] ?? 'No response from AI service.';

        } catch (\Throwable) {
            return 'The AI service is currently unavailable. Please try again.';
        }
    }

    /**
     * Transcribe base64-encoded audio using Whisper (via the microservice).
     */
    public function transcribe(string $audioBase64, string $language): string
    {
        try {
            $response = $this->httpClient->request('POST', $this->aiServiceUrl . '/transcribe', [
                'json'    => [
                    'audio_b64' => $audioBase64,
                    'language'  => $language,
                ],
                'timeout' => 90,
            ]);

            return $response->toArray()['text'] ?? '';

        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Convert text to speech and return a base64-encoded MP3.
     * $engine: 'gtts' | 'elevenlabs' | 'coqui'
     */
    public function tts(string $text, string $language, string $engine = 'gtts'): string
    {
        try {
            $response = $this->httpClient->request('POST', $this->aiServiceUrl . '/tts', [
                'json'    => [
                    'text'     => $text,
                    'language' => $language,
                    'engine'   => $engine,
                ],
                'timeout' => 30,
            ]);

            return $response->toArray()['audio_b64'] ?? '';

        } catch (\Throwable) {
            return '';
        }
    }
}
