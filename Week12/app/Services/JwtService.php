<?php

namespace App\Services;

use App\Models\User;

/**
 * JwtService - Implementasi Standar RFC 7519 JSON Web Token (Algoritma HS256 / HMAC-SHA256)
 *
 * Struktur Token JWT (3 Bagian dipisahkan titik):
 * 1. Header    : {"alg":"HS256","typ":"JWT"} -> base64url
 * 2. Payload   : {"sub":1,"email":"...","role":"...","iat":...,"exp":...} -> base64url
 * 3. Signature : HMAC-SHA256(header.payload, JWT_SECRET) -> base64url
 */
class JwtService
{
    /**
     * Ambil kunci rahasia JWT dari .env (`JWT_SECRET`) dengan fallback ke `APP_KEY`
     */
    private static function secret(): string
    {
        $secret = env('JWT_SECRET');
        if (is_string($secret) && $secret !== '') {
            return $secret;
        }
        return (string) config('app.key', 'cepatik-week11-jwt-secret-key-2026');
    }

    /**
     * Encode data menjadi format Base64URL sesuai spesifikasi RFC 7519
     */
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decode string Base64URL kembali ke string mentah
     */
    private static function base64UrlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }

    /**
     * Generate token JWT untuk user yang berhasil login (Task 01)
     */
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

    /**
     * Verifikasi token JWT (Header, Payload, Signature, & Expiration) — digunakan oleh JwtMiddleware (Task 02)
     *
     * @return array|null Mengembalikan array payload jika valid, atau null jika invalid / expired.
     */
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

        // Cocokkan HMAC-SHA256 signature secara timing-safe (hash_equals)
        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        $expectedSignature = hash_hmac('sha256', $signingInput, self::secret(), true);

        if (!hash_equals($expectedSignature, $signatureProvided)) {
            return null;
        }

        // Periksa waktu kedaluwarsa token (`exp`)
        if (isset($payload['exp']) && time() > (int) $payload['exp']) {
            return null;
        }

        return $payload;
    }
}
