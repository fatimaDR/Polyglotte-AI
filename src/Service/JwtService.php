<?php

namespace App\Service;

final class JwtService
{
    public function __construct(
        private readonly string $privateKeyPath,
        private readonly string $publicKeyPath,
        private readonly string $passphrase,
        private readonly int $ttl = 3600,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function generateToken(array $payload = [], ?int $ttl = null): string
    {
        $now = time();
        $exp = $now + ($ttl ?? $this->ttl);

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = array_merge($payload, [
            'iat' => $now,
            'exp' => $exp,
        ]);

        $encodedHeader = $this->base64UrlEncode((string) json_encode($header, JSON_UNESCAPED_SLASHES));
        $encodedPayload = $this->base64UrlEncode((string) json_encode($claims, JSON_UNESCAPED_SLASHES));

        $signature = $this->sign($encodedHeader . '.' . $encodedPayload);

        return $encodedHeader . '.' . $encodedPayload . '.' . $signature;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decodeToken(string $token): ?array
    {
        if (!$this->isValidToken($token)) {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $payloadJson = $this->base64UrlDecode($parts[1]);
        $payload = json_decode($payloadJson, true);

        return is_array($payload) ? $payload : null;
    }

    public function isValidToken(string $token): bool
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $signature = $this->base64UrlDecode($encodedSignature);
        if ($signature === '') {
            return false;
        }

        $publicKey = openssl_pkey_get_public((string) @file_get_contents($this->publicKeyPath));
        if ($publicKey === false) {
            return false;
        }

        $verified = openssl_verify($encodedHeader . '.' . $encodedPayload, $signature, $publicKey, OPENSSL_ALGO_SHA256);
        openssl_free_key($publicKey);
        if ($verified !== 1) {
            return false;
        }

        $payloadJson = $this->base64UrlDecode($encodedPayload);
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return false;
        }

        return !$this->isExpired($payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function isExpired(array $payload): bool
    {
        if (!isset($payload['exp'])) {
            return true;
        }

        return (int) $payload['exp'] < time();
    }

    public function getBearerToken(?string $authorizationHeader): ?string
    {
        if ($authorizationHeader === null) {
            return null;
        }

        if (!preg_match('/^Bearer\s+(.+)$/i', $authorizationHeader, $matches)) {
            return null;
        }

        return trim($matches[1]);
    }

    public function getTtl(): int
    {
        return $this->ttl;
    }

    private function sign(string $data): string
    {
        $privateKeyContent = (string) @file_get_contents($this->privateKeyPath);
        if ($privateKeyContent === '') {
            throw new \RuntimeException('Cle privee JWT introuvable.');
        }

        $privateKey = openssl_pkey_get_private($privateKeyContent, $this->passphrase);
        if ($privateKey === false) {
            throw new \RuntimeException('Impossible de charger la cle privee JWT.');
        }

        $signature = '';
        $ok = openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        openssl_free_key($privateKey);
        if (!$ok) {
            throw new \RuntimeException('Echec de signature JWT.');
        }

        return $this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }
}
