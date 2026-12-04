<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GoogleIdentityToken
{
    private function decode(string $value): string
    {
        if (! preg_match('/^[A-Za-z0-9_-]+$/D', $value)) throw new RuntimeException('Invalid token encoding');
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        if ($decoded === false) throw new RuntimeException('Invalid token encoding');
        return $decoded;
    }

    private function certificates(): array
    {
        $response = Http::timeout(5)->acceptJson()->get('https://www.googleapis.com/oauth2/v1/certs')->throw();
        $keys = $response->json();
        if (! is_array($keys) || ! $keys) throw new RuntimeException('Missing signing keys');
        preg_match('/(?:^|,)\s*max-age=(\d+)/i', $response->header('Cache-Control') ?? '', $match);
        $ttl = min(86400, (int) ($match[1] ?? 0));
        if ($ttl > 0) Cache::put('google-one-tap-certificates-v1', $keys, $ttl);
        return $keys;
    }

    public function verify(string $token, string $clientId, string $nonce): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) throw new RuntimeException('Invalid token');
        [$head, $body, $signature] = $parts;
        $header = json_decode($this->decode($head), true, 16, JSON_THROW_ON_ERROR);
        $claims = json_decode($this->decode($body), true, 32, JSON_THROW_ON_ERROR);
        if (! is_array($header) || ! is_array($claims) || ($header['alg'] ?? '') !== 'RS256' || ! is_string($header['kid'] ?? null)) throw new RuntimeException('Invalid token header');
        $keys = Cache::get('google-one-tap-certificates-v1') ?? $this->certificates();
        $cert = $keys[$header['kid']] ?? null;
        if (! is_string($cert) || openssl_verify($head.'.'.$body, $this->decode($signature), $cert, OPENSSL_ALGO_SHA256) !== 1) throw new RuntimeException('Invalid signature');
        if (! in_array($claims['iss'] ?? null, ['https://accounts.google.com','accounts.google.com'], true)
            || ($claims['aud'] ?? null) !== $clientId
            || (isset($claims['azp']) && $claims['azp'] !== $clientId)
            || ! is_int($claims['exp'] ?? null) || $claims['exp'] <= time()
            || ! is_int($claims['iat'] ?? null) || $claims['iat'] > time() + 60
            || ! is_string($claims['nonce'] ?? null) || ! hash_equals($nonce, $claims['nonce'])
            || ! is_string($claims['sub'] ?? null) || $claims['sub'] === ''
            || ($claims['email_verified'] ?? false) !== true
            || ! is_string($claims['email'] ?? null) || ! filter_var($claims['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid identity claims');
        }
        return $claims;
    }
}
