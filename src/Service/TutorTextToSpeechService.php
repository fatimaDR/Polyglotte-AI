<?php

namespace App\Service;

final class TutorTextToSpeechService
{
    public function synthesizeBase64(string $text, string $language): string
    {
        // Point d'integration TTS: remplacer par appel API de synthese vocale.
        // On renvoie une chaine base64 dummy pour garder le contrat de reponse.
        $placeholder = sprintf('TTS[%s]: %s', strtoupper($language), mb_substr($text, 0, 120));

        return base64_encode($placeholder);
    }
}

