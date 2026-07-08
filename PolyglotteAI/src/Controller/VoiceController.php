<?php

namespace App\Controller;

use App\Service\AIGatewayService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/voice')]
class VoiceController extends AbstractController
{
    public function __construct(
        private readonly AIGatewayService $ai
    ) {}

    /**
     * POST /voice/transcribe
     * Body: { audio_b64: string, language: string }
     * Returns: { text: string }
     */
    #[Route('/transcribe', name: 'voice_transcribe', methods: ['POST'])]
    public function transcribe(Request $request): JsonResponse
    {
        $data     = json_decode($request->getContent(), true) ?? [];
        $audioB64 = $data['audio_b64'] ?? '';
        $language = $data['language']  ?? 'fr';

        if (empty($audioB64)) {
            return $this->json(
                ['error' => 'Missing audio data.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $text = $this->ai->transcribe($audioB64, $language);

        return $this->json(['text' => $text]);
    }

    /**
     * POST /voice/tts
     * Body: { text: string, language: string, engine: 'gtts'|'elevenlabs'|'coqui' }
     * Returns: { audio_b64: string }   ← base64 MP3
     */
    #[Route('/tts', name: 'voice_tts', methods: ['POST'])]
    public function tts(Request $request): JsonResponse
    {
        $data     = json_decode($request->getContent(), true) ?? [];
        $text     = $data['text']     ?? '';
        $language = $data['language'] ?? 'fr';
        $engine   = $data['engine']   ?? 'gtts';

        if (empty($text)) {
            return $this->json(
                ['error' => 'Missing text.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $audioB64 = $this->ai->tts($text, $language, $engine);

        return $this->json(['audio_b64' => $audioB64]);
    }
}
