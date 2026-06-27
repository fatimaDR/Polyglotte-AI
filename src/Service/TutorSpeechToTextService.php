<?php

namespace App\Service;

/**
 * Transcription audio locale via Whisper CLI.
 * N'a pas besoin d'OllamaClient — utilise directement le binaire whisper.
 */
final class TutorSpeechToTextService
{
    public function __construct(
        private readonly string $whisperBin,
        private readonly string $whisperModel,
    ) {
    }

    public function transcribeBase64Audio(
        string $audioBase64,
        string $language = 'fr',
    ): string {
        if ($audioBase64 === '') {
            return '';
        }

        $decoded = base64_decode($audioBase64, true);
        if ($decoded === false || $decoded === '') {
            throw new \InvalidArgumentException('Audio base64 invalide.');
        }

        $tmpDir   = sys_get_temp_dir();
        $audioPath = $tmpDir . '/' . uniqid('audio_', true) . '.wav';
        $outputDir = $tmpDir . '/' . uniqid('whisper_', true);

        file_put_contents($audioPath, $decoded);
        mkdir($outputDir, 0777, true);

        try {
            return $this->runWhisper($audioPath, $language, $outputDir);
        } finally {
            // Nettoyage fichiers temporaires
            if (is_file($audioPath)) {
                unlink($audioPath);
            }
            foreach (glob($outputDir . '/*') ?: [] as $f) {
                unlink($f);
            }
            if (is_dir($outputDir)) {
                rmdir($outputDir);
            }
        }
    }

    private function runWhisper(string $audioPath, string $language, string $outputDir): string
    {
        $command = sprintf(
            '%s %s --model %s --language %s --output_dir %s --output_format txt 2>&1',
            escapeshellcmd($this->whisperBin),
            escapeshellarg($audioPath),
            escapeshellarg($this->whisperModel),
            escapeshellarg($language),
            escapeshellarg($outputDir),
        );

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new \RuntimeException('Erreur Whisper : ' . implode("\n", $output));
        }

        $txtFiles = glob($outputDir . '/*.txt') ?: [];
        if (empty($txtFiles)) {
            throw new \RuntimeException('Whisper n\'a produit aucune transcription.');
        }

        $text = trim((string) file_get_contents($txtFiles[0]));
        if ($text === '') {
            throw new \RuntimeException('Transcription Whisper vide.');
        }

        return $text;
    }
}
