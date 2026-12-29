<?php

namespace App\Services;

/** Jetons JWT signés HS256 avec la clé de l'application, sans dépendance externe. */
class Jwt
{
    public function encode(array $claims, int $ttlSeconds): string
    {
        $claims += ['iat' => time(), 'exp' => time() + $ttlSeconds];
        $head = $this->b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $this->b64(json_encode($claims));

        return $head.'.'.$body.'.'.$this->b64(hash_hmac('sha256', $head.'.'.$body, $this->key(), true));
    }

    /** @return array<string,mixed>|null null si la signature est fausse ou le jeton expiré */
    public function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$head, $body, $sig] = $parts;
        if (! hash_equals($this->b64(hash_hmac('sha256', $head.'.'.$body, $this->key(), true)), $sig)) {
            return null;
        }
        $claims = json_decode($this->unb64($body), true);

        return is_array($claims) && ($claims['exp'] ?? 0) > time() ? $claims : null;
    }

    private function key(): string
    {
        $key = (string) config('app.key');

        return str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;
    }

    private function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function unb64(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }
}
