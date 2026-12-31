<?php

namespace App\Services;

use App\Models\User;

class JwtService
{

    private static function secret(): string
    {
        $secret = env('JWT_SECRET');
        if (is_string($secret) && $secret !== '') {
            return $secret;
        }
        return (string) config('app.key', 'cepatik-week11-jwt-secret-key-2026');
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }

    public static function generateToken(User $user, int $ttlSeconds = 3600): string
    {
        $now = time();

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss'        => config('app.url', 'http://localhost:8000'),
            'sub'        => (int) $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'role'       => $user->role,
            'kiosk_slug' => $user->kiosk_slug,
            'iat'        => $now,
            'exp'        => $now + $ttlSeconds,
        ];

        $headerEncoded = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));

        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        $signatureRaw = hash_hmac('sha256', $signingInput, self::secret(), true);
        $signatureEncoded = self::base64UrlEncode($signatureRaw);

        return $signingInput . '.' . $signatureEncoded;
    }

    public static function verifyToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $headerJson = self::base64UrlDecode($headerEncoded);
        $payloadJson = self::base64UrlDecode($payloadEncoded);
        $signatureProvided = self::base64UrlDecode($signatureEncoded);

        if ($headerJson === null || $payloadJson === null || $signatureProvided === null) {
            return null;
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);

        if (!is_array($header) || !is_array($payload)) {
            return null;
        }

        if (($header['alg'] ?? '') !== 'HS256' || ($header['typ'] ?? '') !== 'JWT') {
            return null;
        }

        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        $expectedSignature = hash_hmac('sha256', $signingInput, self::secret(), true);

        if (!hash_equals($expectedSignature, $signatureProvided)) {
            return null;
        }

        if (isset($payload['exp']) && time() > (int) $payload['exp']) {
            return null;
        }

        return $payload;
    }
}
