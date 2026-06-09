<?php

namespace App\Libraries;

use RuntimeException;

class JwtService
{
    private string $secret;
    private string $issuer;
    private int $ttlMinutes;

    public function __construct()
    {
        $this->secret = (string) env('authToken.secret', '');
        $this->issuer = (string) env('authToken.issuer', 'iregen-ci4');
        $this->ttlMinutes = max(1, (int) env('authToken.ttl', 60));

        if ($this->secret === '') {
            throw new RuntimeException('JWT secret is not configured.');
        }
    }

    public function issueToken(array $user): string
    {
        $issuedAt = time();
        $expiresAt = $issuedAt + ($this->ttlMinutes * 60);

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => $this->issuer,
            'sub' => (string) ($user['id'] ?? ''),
            'tenant_id' => (string) ($user['tenant_id'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'iat' => $issuedAt,
            'exp' => $expiresAt,
        ];

        $headerEncoded = $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));

        $signature = $this->sign($headerEncoded . '.' . $payloadEncoded);

        return $headerEncoded . '.' . $payloadEncoded . '.' . $signature;
    }

    public function decodeToken(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed token.');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $header = json_decode($this->base64UrlDecode($headerEncoded), true);
        $payload = json_decode($this->base64UrlDecode($payloadEncoded), true);

        if (! is_array($header) || ! is_array($payload)) {
            throw new RuntimeException('Invalid token payload.');
        }

        if (($header['alg'] ?? '') !== 'HS256') {
            throw new RuntimeException('Unsupported token algorithm.');
        }

        $expectedSignature = $this->sign($headerEncoded . '.' . $payloadEncoded);

        if (! hash_equals($expectedSignature, $signatureEncoded)) {
            throw new RuntimeException('Invalid token signature.');
        }

        $exp = $payload['exp'] ?? null;
        if (! is_int($exp) && ! ctype_digit((string) $exp)) {
            throw new RuntimeException('Invalid token expiration.');
        }

        if (time() >= (int) $exp) {
            throw new RuntimeException('Token has expired.');
        }

        $issuer = (string) ($payload['iss'] ?? '');
        if ($issuer !== $this->issuer) {
            throw new RuntimeException('Invalid token issuer.');
        }

        return $payload;
    }

    public function getTtlSeconds(): int
    {
        return $this->ttlMinutes * 60;
    }

    private function sign(string $data): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $data, $this->secret, true));
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid token encoding.');
        }

        return $decoded;
    }
}
