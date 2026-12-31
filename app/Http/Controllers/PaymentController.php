<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function create(Request $request, PaymentGatewayService $gateway)
    {
        HomeController::ensureDatabaseReady();

        $ticketCode = strtoupper(trim((string) $request->input('ticket_code', '')));
        $method = strtolower(trim((string) $request->input('method', 'qris')));
        $customer = trim((string) $request->input('customer', ''));

        $order = Order::where('ticket_code', $ticketCode)->first();
        if (!$order) {
            return response()->json([
                'ok' => false,
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        if ($order->payment_status === 'PAID') {
            return response()->json([
                'ok' => true,
                'already_paid' => true,
                'data' => $this->formatPaymentPayload($order, !$gateway->isLiveConfigured()),
                'order' => $order->toClientArray(),
            ], 200);
        }

        $amount = $order->calculateTotal();
        $ref = $order->ticket_code . '-' . substr((string) time(), -4);
        $customerName = $customer !== '' ? $customer : ($order->recipient_name ?: 'Mahasiswa UMM');

        $invoice = $gateway->createTransaction($amount, $ref, $method, $customerName);

        if (empty($invoice['ok'])) {
            return response()->json([
                'ok' => false,
                'message' => $invoice['error'] ?? 'Gagal membuat tagihan pembayaran.',
            ], (int) ($invoice['status_code'] ?? 502));
        }

        $order->update([
            'payment_method' => $invoice['method'] ?? $method,
            'payment_mode' => $invoice['mode'] ?? 'bara',
            'payment_status' => $invoice['status'] ?? 'PENDING',
            'payment_id' => $invoice['id'] ?? null,
            'payment_unique' => (int) ($invoice['unique'] ?? 0),
            'payment_total' => (int) ($invoice['total'] ?? $amount),
            'payment_qr_string' => $invoice['qr_string'] ?? null,
            'payment_expired_at' => $invoice['expired_at'] ?? null,
            'payment_paid_at' => $invoice['paid_at'] ?? null,
        ]);

        $fresh = $order->fresh();

        return response()->json([
            'ok' => true,
            'simulated' => !empty($invoice['simulated']),
            'data' => $this->formatPaymentPayload($fresh, !empty($invoice['simulated'])),
            'order' => $fresh->toClientArray(),
        ], 200);
    }

    public function status($ticketCode, PaymentGatewayService $gateway)
    {
        HomeController::ensureDatabaseReady();

        $code = strtoupper(trim((string) $ticketCode));
        $order = Order::where('ticket_code', $code)->first();

        if (!$order) {
            return response()->json([
                'ok' => false,
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        $isSimulated = !$gateway->isLiveConfigured() || str_starts_with((string) $order->payment_id, 'CPTPAY-');

        if ($order->payment_status !== 'PAID' && !empty($order->payment_id) && !$isSimulated) {
            $remote = $gateway->checkStatus((string) $order->payment_id);
            if (!empty($remote['ok'])) {
                $remoteStatus = strtoupper((string) ($remote['status'] ?? 'PENDING'));
                if ($remoteStatus === 'PAID') {
                    $order->update([
                        'payment_status' => 'PAID',
                        'payment_paid_at' => $remote['paid_at'] ?? gmdate('Y-m-d\TH:i:s.000\Z'),
                        'status' => $order->status === 'Menunggu Pembayaran' ? 'Menunggu Cetak' : $order->status,
                    ]);
                    $order = $order->fresh();
                } elseif ($remoteStatus === 'EXPIRED') {
                    $order->update(['payment_status' => 'EXPIRED']);
                    $order = $order->fresh();
                }
            }
        }

        return response()->json([
            'ok' => true,
            'simulated' => $isSimulated,
            'data' => $this->formatPaymentPayload($order, $isSimulated),
            'order' => $order->toClientArray(),
        ], 200);
    }

    public function confirmDemo($ticketCode, PaymentGatewayService $gateway)
    {
        HomeController::ensureDatabaseReady();

        if ($gateway->isLiveConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Mode pembayaran aktif memerlukan verifikasi otomatis dari pembayaran asli.',
            ], 403);
        }

        $code = strtoupper(trim((string) $ticketCode));
        $order = Order::where('ticket_code', $code)->first();
        if (!$order) {
            return response()->json(['ok' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $order->update([
            'payment_status' => 'PAID',
            'payment_paid_at' => gmdate('Y-m-d\TH:i:s.000\Z'),
            'status' => $order->status === 'Menunggu Pembayaran' ? 'Menunggu Cetak' : $order->status,
        ]);

        $fresh = $order->fresh();

        return response()->json([
            'ok' => true,
            'simulated' => true,
            'data' => $this->formatPaymentPayload($fresh, true),
            'order' => $fresh->toClientArray(),
        ], 200);
    }

    public function callback(Request $request, PaymentGatewayService $gateway)
    {
        HomeController::ensureDatabaseReady();

        $rawBody = (string) $request->getContent();
        $timestamp = (string) $request->header('x-barapay-timestamp', '');
        $signature = (string) $request->header('x-barapay-signature', '');

        if (!$gateway->verifyCallback($rawBody, $timestamp, $signature)) {
            return response()->json(['ok' => false, 'error' => 'Invalid signature'], 401);
        }

        $event = json_decode($rawBody, true);
        if (!is_array($event)) {
            return response()->json(['ok' => false, 'error' => 'Invalid payload'], 400);
        }

        if (($event['event'] ?? '') !== 'payment.paid') {
            return response()->json(['ok' => true], 200);
        }

        $paymentId = (string) ($event['id'] ?? '');
        $ref = (string) ($event['ref'] ?? '');
        $baseTicket = explode('-', $ref);
        $ticketCandidate = count($baseTicket) >= 2 ? ($baseTicket[0] . '-' . $baseTicket[1]) : $ref;

        $order = null;
        if ($paymentId !== '') {
            $order = Order::where('payment_id', $paymentId)->first();
        }
        if (!$order && $ticketCandidate !== '') {
            $order = Order::where('ticket_code', strtoupper($ticketCandidate))->first();
        }

        if ($order && $order->payment_status !== 'PAID') {
            $verified = true;
            if ($paymentId !== '' && $gateway->isLiveConfigured()) {
                $check = $gateway->checkStatus($paymentId);
                $verified = !empty($check['ok']) && strtoupper((string) ($check['status'] ?? '')) === 'PAID';
            }

            if ($verified) {
                $order->update([
                    'payment_status' => 'PAID',
                    'payment_paid_at' => (string) ($event['paid_at'] ?? gmdate('Y-m-d\TH:i:s.000\Z')),
                    'status' => $order->status === 'Menunggu Pembayaran' ? 'Menunggu Cetak' : $order->status,
                ]);
            }
        }

        return response()->json(['ok' => true], 200);
    }

    private function formatPaymentPayload(Order $order, bool $simulated): array
    {
        $method = strtolower((string) ($order->payment_method ?: 'qris'));
        $gateway = app(PaymentGatewayService::class);
        $dest = $gateway->resolveDestinationAccount($method);

        return [
            'payment_id' => $order->payment_id,
            'ticket_code' => $order->ticket_code,
            'method' => $method,
            'method_label' => $order->getPaymentMethodLabel(),
            'amount' => $order->calculateTotal(),
            'unique' => (int) ($order->payment_unique ?: 0),
            'total' => (int) ($order->payment_total ?: $order->calculateTotal()),
            'status' => strtoupper((string) ($order->payment_status ?: 'PENDING')),
            'qr_string' => ($method === 'qris' && $order->payment_status === 'PENDING') ? $order->payment_qr_string : null,
            'account_number' => $dest['number'],
            'account_name' => $dest['name'],
            'expired_at' => $order->payment_expired_at,
            'paid_at' => $order->payment_paid_at,
            'simulated' => $simulated,
        ];
    }
}
