<?php

namespace App\Services;

use App\Models\ApiLog;
use App\Models\DigitalService;
use App\Models\ServiceOrder;
use App\Models\ServicePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DigitalServiceOrderService
{
    /**
     * Create an internal Andrew.DevLog digital service order (strictly separated from Hostinger products).
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrder(DigitalService $service, array $data, ?int $userId = null): ServiceOrder
    {
        return DB::transaction(function () use ($service, $data, $userId): ServiceOrder {
            $subtotal = (int) $service->price;
            $discount = 0;
            $total = max(0, $subtotal - $discount);

            $gateway = in_array($data['payment_method'] ?? '', array_keys(ServiceOrder::PAYMENT_METHODS), true)
                ? (string) $data['payment_method']
                : (string) config('services.payment.default_gateway', 'manual_transfer');

            $mode = setting('payment_gateway_mode') ?: config('services.payment.mode', 'sandbox');

            $order = ServiceOrder::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => $userId,
                'digital_service_id' => $service->id,
                'customer_name' => trim((string) $data['customer_name']),
                'customer_email' => strtolower(trim((string) $data['customer_email'])),
                'customer_phone' => trim((string) $data['customer_phone']),
                'domain_name' => trim((string) ($data['domain_name'] ?? '')) ?: null,
                'hosting_provider' => trim((string) ($data['hosting_provider'] ?? '')) ?: null,
                'project_notes' => trim((string) ($data['project_notes'] ?? '')) ?: null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $total,
                'currency' => 'IDR',
                'status' => 'pending_payment',
                'payment_method' => $gateway,
                'tracking_token' => Str::random(40),
            ]);

            ServicePayment::create([
                'service_order_id' => $order->id,
                'payment_reference' => 'PAY-' . $order->order_code,
                'gateway' => $gateway,
                'mode' => in_array($mode, ['sandbox', 'production'], true) ? $mode : 'sandbox',
                'amount' => $total,
                'currency' => 'IDR',
                'status' => 'pending',
            ]);

            return $order->load(['service', 'latestPayment']);
        });
    }

    /**
     * Process an authenticated/signed payment gateway callback for Andrew.DevLog service orders.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status_code: int, message: string, order?: ServiceOrder}
     */
    public function handleGatewayCallback(string $gateway, array $payload, ?string $signatureHeader = null): array
    {
        $secret = trim((string) (setting('payment_webhook_secret') ?: config('services.payment.webhook_secret', '')));
        if ($secret === '') {
            ApiLog::record('payment', "/api/payments/callback/{$gateway}", 'POST', 503, false, null, 'WEBHOOK_NOT_CONFIGURED', 'Payment webhook secret belum dikonfigurasi.');

            return [
                'ok' => false,
                'status_code' => 503,
                'message' => 'Payment gateway webhook belum dikonfigurasi.',
            ];
        }

        $reference = trim((string) ($payload['payment_reference'] ?? $payload['order_id'] ?? ''));
        $rawStatus = strtolower(trim((string) ($payload['status'] ?? $payload['transaction_status'] ?? '')));

        $expectedSig = hash_hmac('sha256', $reference . '|' . $rawStatus, $secret);
        if (!$signatureHeader || !hash_equals($expectedSig, trim($signatureHeader))) {
            ApiLog::record('payment', "/api/payments/callback/{$gateway}", 'POST', 401, false, null, 'INVALID_SIGNATURE', 'Signature webhook tidak valid.');

            return [
                'ok' => false,
                'status_code' => 401,
                'message' => 'Signature callback tidak valid.',
            ];
        }

        $payment = ServicePayment::with('order')
            ->where('payment_reference', $reference)
            ->orWhereHas('order', fn ($q) => $q->where('order_code', $reference))
            ->first();

        if (!$payment || !$payment->order) {
            return [
                'ok' => false,
                'status_code' => 404,
                'message' => 'Transaksi pembayaran tidak ditemukan.',
            ];
        }

        $mappedPaymentStatus = match ($rawStatus) {
            'paid', 'settlement', 'capture', 'succeeded' => 'paid',
            'expire', 'expired' => 'expired',
            'refund', 'refunded' => 'refunded',
            'deny', 'cancel', 'failed' => 'failed',
            default => 'pending',
        };

        $sanitizedPayload = [
            'gateway' => $gateway,
            'reference' => $reference,
            'status' => $rawStatus,
            'received_at' => now()->toIso8601String(),
        ];

        $payment->update([
            'status' => $mappedPaymentStatus,
            'paid_at' => $mappedPaymentStatus === 'paid' ? ($payment->paid_at ?: now()) : $payment->paid_at,
            'gateway_payload' => $sanitizedPayload,
        ]);

        if ($mappedPaymentStatus === 'paid' && $payment->order->status === 'pending_payment') {
            $payment->order->update(['status' => 'paid']);
        } elseif (in_array($mappedPaymentStatus, ['failed', 'expired'], true) && $payment->order->status === 'pending_payment') {
            $payment->order->update(['status' => 'cancelled']);
        }

        ApiLog::record('payment', "/api/payments/callback/{$gateway}", 'POST', 200, true, null, null, "Callback {$gateway} diproses ({$mappedPaymentStatus}).");

        return [
            'ok' => true,
            'status_code' => 200,
            'message' => 'Callback pembayaran berhasil diproses.',
            'order' => $payment->order->fresh(['service', 'latestPayment']),
        ];
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'ADL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (ServiceOrder::where('order_code', $code)->exists());

        return $code;
    }
}
