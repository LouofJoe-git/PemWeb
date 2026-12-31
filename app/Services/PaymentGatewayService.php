<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PaymentGatewayService
{
    public const ALLOWED_METHODS = [
        'qris',
        'dana',
        'gopay',
        'shopeepay',
        'ovo',
        'linkaja',
        'seabank',
        'bca',
        'bri',
        'mandiri',
        'bni',
        'bsi',
        'jago',
        'blu',
    ];

    private function baseUrl(): string
    {
        return rtrim((string) config('services.payment.base_url', 'https://barapay.my.id/api/pg/v1'), '/');
    }

    private function apiKey(): string
    {
        return trim((string) config('services.payment.api_key', ''));
    }

    private function callbackSecret(): string
    {
        return trim((string) config('services.payment.callback_secret', ''));
    }

    private function defaultMode(): string
    {
        $mode = strtolower(trim((string) config('services.payment.mode', 'bara')));
        return in_array($mode, ['bara', 'own'], true) ? $mode : 'bara';
    }

    public function isLiveConfigured(): bool
    {
        $key = $this->apiKey();
        return $key !== '' && stripos($key, 'xxx') === false;
    }

    public function createTransaction(
        int $amount,
        string $ref,
        string $method = 'qris',
        ?string $customer = null,
        ?string $mode = null
    ): array {
        $amount = max(100, min(10000000, $amount));
        $method = strtolower(trim($method));
        if (!in_array($method, self::ALLOWED_METHODS, true)) {
            $method = 'qris';
        }

        $resolvedMode = $mode ? strtolower(trim($mode)) : $this->defaultMode();
        if ($method !== 'qris') {
            $resolvedMode = 'own';
        }
        if (!in_array($resolvedMode, ['bara', 'own'], true)) {
            $resolvedMode = 'bara';
        }

        if (!$this->isLiveConfigured()) {
            return $this->buildFallbackInvoice($amount, $ref, $resolvedMode, $method);
        }

        $payload = [
            'amount' => $amount,
            'ref' => substr($ref, 0, 64),
            'mode' => $resolvedMode,
        ];

        if ($resolvedMode === 'own') {
            $payload['method'] = $method;
        }

        if ($customer !== null && trim($customer) !== '') {
            $payload['customer'] = substr(trim($customer), 0, 60);
        }

        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey(),
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->timeout(15)->post($this->baseUrl() . '/transaction', $payload);

            $data = $response->json();

            if (!$response->successful() || empty($data['ok'])) {
                return [
                    'ok' => false,
                    'status_code' => $response->status(),
                    'error' => is_array($data) && !empty($data['error'])
                        ? (string) $data['error']
                        : 'Layanan pembayaran sedang gangguan, silakan coba lagi.',
                ];
            }

            $isQris = strtolower((string) ($data['method'] ?? $method)) === 'qris';
            $dest = $this->resolveDestinationAccount($method, $data);

            return [
                'ok' => true,
                'simulated' => false,
                'id' => (string) ($data['id'] ?? ''),
                'ref' => (string) ($data['ref'] ?? $ref),
                'mode' => (string) ($data['mode'] ?? $resolvedMode),
                'method' => (string) ($data['method'] ?? $method),
                'amount' => (int) ($data['amount'] ?? $amount),
                'unique' => (int) ($data['unique'] ?? 0),
                'total' => (int) ($data['total'] ?? $amount),
                'fee' => (int) ($data['fee'] ?? 0),
                'status' => strtoupper((string) ($data['status'] ?? 'PENDING')),
                'qr_string' => ($isQris && isset($data['qr_string'])) ? (string) $data['qr_string'] : null,
                'account_number' => $dest['number'],
                'account_name' => $dest['name'],
                'created_at' => $data['created_at'] ?? gmdate('Y-m-d\TH:i:s.000\Z'),
                'expired_at' => $data['expired_at'] ?? gmdate('Y-m-d\TH:i:s.000\Z', time() + 3000),
                'paid_at' => $data['paid_at'] ?? null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status_code' => 503,
                'error' => 'Tidak dapat terhubung ke server pembayaran saat ini.',
            ];
        }
    }

    public function checkStatus(string $paymentId): array
    {
        if (!$this->isLiveConfigured() || str_starts_with($paymentId, 'CPTPAY-')) {
            return [
                'ok' => true,
                'simulated' => true,
                'id' => $paymentId,
                'status' => 'PENDING',
            ];
        }

        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey(),
                'Accept' => 'application/json',
            ])->timeout(12)->get($this->baseUrl() . '/transaction/' . urlencode($paymentId));

            $data = $response->json();

            if (!$response->successful() || empty($data['ok'])) {
                return [
                    'ok' => false,
                    'status_code' => $response->status(),
                    'error' => is_array($data) && !empty($data['error'])
                        ? (string) $data['error']
                        : 'Gagal memeriksa status pembayaran.',
                ];
            }

            return [
                'ok' => true,
                'simulated' => false,
                'id' => (string) ($data['id'] ?? $paymentId),
                'ref' => (string) ($data['ref'] ?? ''),
                'method' => (string) ($data['method'] ?? 'qris'),
                'amount' => (int) ($data['amount'] ?? 0),
                'unique' => (int) ($data['unique'] ?? 0),
                'total' => (int) ($data['total'] ?? 0),
                'status' => strtoupper((string) ($data['status'] ?? 'PENDING')),
                'qr_string' => isset($data['qr_string']) ? (string) $data['qr_string'] : null,
                'expired_at' => $data['expired_at'] ?? null,
                'paid_at' => $data['paid_at'] ?? null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status_code' => 503,
                'error' => 'Koneksi ke server pembayaran terputus.',
            ];
        }
    }

    public function verifyCallback(string $rawBody, string $timestamp, string $signature): bool
    {
        $secret = $this->callbackSecret();
        if ($secret === '' || $timestamp === '' || $signature === '') {
            return false;
        }

        $nowMs = (int) round(microtime(true) * 1000);
        if (abs($nowMs - (int) $timestamp) > 300000) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    public function resolveDestinationAccount(string $method, array $remoteData = []): array
    {
        $m = strtolower(trim($method));
        if ($m === 'qris') {
            return ['number' => null, 'name' => null];
        }

        $remoteNumber = $remoteData['account_number']
            ?? $remoteData['va_number']
            ?? $remoteData['number']
            ?? $remoteData['target']
            ?? null;
        $remoteName = $remoteData['account_name']
            ?? $remoteData['holder']
            ?? $remoteData['name']
            ?? null;

        $envKey = 'PAYMENT_ACCOUNT_' . strtoupper($m);
        $envNum = trim((string) env($envKey, ''));
        $envName = trim((string) env('PAYMENT_ACCOUNT_NAME', 'Cepatik Kampus UMM'));

        $defaults = [
            'dana' => '0812-3456-7890',
            'gopay' => '0812-3456-7890',
            'shopeepay' => '0812-3456-7890',
            'ovo' => '0812-3456-7890',
            'linkaja' => '0812-3456-7890',
            'bca' => '3850-4412-90',
            'bri' => '0051-01-084210-50-4',
            'mandiri' => '144-00-2189450-7',
            'bni' => '0842-1940-52',
            'bsi' => '7189-4201-65',
            'seabank' => '9014-8821-0345',
            'jago' => '1024-8891-4420',
            'blu' => '0024-8812-3901',
        ];

        return [
            'number' => $remoteNumber ?: ($envNum !== '' ? $envNum : ($defaults[$m] ?? '0812-3456-7890')),
            'name' => $remoteName ?: $envName,
        ];
    }

    private function buildFallbackInvoice(int $amount, string $ref, string $mode, string $method): array
    {
        $unique = random_int(11, 99);
        $total = $amount + $unique;
        $id = 'CPTPAY-' . strtoupper(substr(md5($ref . microtime(true)), 0, 10));
        $isQris = strtolower($method) === 'qris';

        $qrPayload = $isQris ? sprintf(
            '00020101021226580014ID.CEPATIK.UMM01189360050300000898740212%s52045999530336054%02d%d5802ID5914CEPATIK KAMPUS6006MALANG6304%s',
            str_pad(preg_replace('/[^A-Z0-9]/', '', $ref), 12, '0'),
            strlen((string) $total),
            $total,
            strtoupper(substr(hash('crc32b', $id . $total), 0, 4))
        ) : null;

        $dest = $this->resolveDestinationAccount($method);

        return [
            'ok' => true,
            'simulated' => true,
            'id' => $id,
            'ref' => $ref,
            'mode' => $mode,
            'method' => $method,
            'amount' => $amount,
            'unique' => $unique,
            'total' => $total,
            'fee' => 0,
            'status' => 'PENDING',
            'qr_string' => $qrPayload,
            'account_number' => $dest['number'],
            'account_name' => $dest['name'],
            'created_at' => gmdate('Y-m-d\TH:i:s.000\Z'),
            'expired_at' => gmdate('Y-m-d\TH:i:s.000\Z', time() + 3000),
            'paid_at' => null,
        ];
    }
}
