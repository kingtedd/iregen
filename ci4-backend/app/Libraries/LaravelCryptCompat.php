<?php

namespace App\Libraries;

use InvalidArgumentException;

class LaravelCryptCompat
{
    private const CIPHER = 'AES-256-CBC';

    private ?string $key;

    public function __construct()
    {
        $this->key = $this->resolveKey();
    }

    public function hasKey(): bool
    {
        return is_string($this->key) && $this->key !== '';
    }

    public function encryptString(string $value): string
    {
        if (! $this->hasKey()) {
            return $value;
        }

        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        if (! is_int($ivLength) || $ivLength <= 0) {
            throw new InvalidArgumentException('Unable to determine cipher IV length.');
        }

        $iv = random_bytes($ivLength);
        $encrypted = openssl_encrypt($value, self::CIPHER, $this->key, 0, $iv);

        if ($encrypted === false) {
            throw new InvalidArgumentException('Failed to encrypt value.');
        }

        $ivBase64 = base64_encode($iv);

        $payload = [
            'iv' => $ivBase64,
            'value' => $encrypted,
            'mac' => hash_hmac('sha256', $ivBase64 . $encrypted, $this->key),
            'tag' => null,
        ];

        return base64_encode((string) json_encode($payload));
    }

    public function decryptString(string $payload): ?string
    {
        if (! $this->hasKey()) {
            return null;
        }

        $decoded = base64_decode($payload, true);
        if (! is_string($decoded)) {
            return null;
        }

        $data = json_decode($decoded, true);
        if (! is_array($data)) {
            return null;
        }

        $ivBase64 = $data['iv'] ?? null;
        $encrypted = $data['value'] ?? null;
        $mac = $data['mac'] ?? null;

        if (! is_string($ivBase64) || ! is_string($encrypted) || ! is_string($mac)) {
            return null;
        }

        $expectedMac = hash_hmac('sha256', $ivBase64 . $encrypted, $this->key);
        if (! hash_equals($expectedMac, $mac)) {
            return null;
        }

        $iv = base64_decode($ivBase64, true);
        if (! is_string($iv)) {
            return null;
        }

        $tag = $data['tag'] ?? null;
        if ($tag !== null && ! is_string($tag)) {
            $tag = null;
        }

        $decrypted = openssl_decrypt($encrypted, self::CIPHER, $this->key, 0, $iv, $tag ?? '');

        return is_string($decrypted) ? $decrypted : null;
    }

    private function resolveKey(): ?string
    {
        $candidates = [
            env('app.laravelAppKey'),
            env('laravel.appKey'),
            env('APP_KEY'),
        ];

        foreach ($candidates as $candidate) {
            $key = $this->decodeKey($candidate);
            if ($key !== null) {
                return $key;
            }
        }

        $rootEnvPath = realpath(dirname(ROOTPATH) . DIRECTORY_SEPARATOR . '.env');
        if (! is_string($rootEnvPath) || ! is_file($rootEnvPath)) {
            return null;
        }

        $lines = file($rootEnvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return null;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (! str_starts_with($trimmed, 'APP_KEY=')) {
                continue;
            }

            $raw = substr($trimmed, strlen('APP_KEY='));
            $raw = trim($raw, "\"'");

            $key = $this->decodeKey($raw);
            if ($key !== null) {
                return $key;
            }
        }

        return null;
    }

    private function decodeKey(mixed $candidate): ?string
    {
        if (! is_string($candidate) || trim($candidate) === '') {
            return null;
        }

        $candidate = trim($candidate);

        if (str_starts_with($candidate, 'base64:')) {
            $decoded = base64_decode(substr($candidate, 7), true);
            if (! is_string($decoded)) {
                return null;
            }

            return strlen($decoded) === 32 ? $decoded : null;
        }

        return strlen($candidate) === 32 ? $candidate : null;
    }
}
