<?php

namespace App\Services\OrderPayment\Gateways;

use App\Contracts\OrderPayment\QrisGatewayInterface;
use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Adapter QRIS Sandbox / Fake Gateway untuk pengembangan dan pengujian terisolasi
 * sebelum kredensial penyedia Payment Gateway produksi ditetapkan.
 */
class FakeQrisGateway implements QrisGatewayInterface
{
    public function createTransaction(Order $order, Payment $payment, array $options = []): array
    {
        $transactionId = 'QRIS-SBX-'.Str::upper(Str::random(12));
        $expiryMinutes = max(1, (int) config('qris.expiry_minutes', 15));
        $expiresAt = Carbon::now()->addMinutes($expiryMinutes)->toIso8601String();
        $merchantName = (string) config('qris.merchant_name', "Sentra Kuliner D'Kupon");
        $amount = number_format((float) $payment->jumlah_bayar, 2, '.', '');

        $qrString = sprintf(
            'KUPONGO-QRIS-SANDBOX|MERCHANT=%s|ORDER=%s|PAY=%s|TX=%s|AMOUNT=%s|EXP=%s',
            $merchantName,
            $order->kode_order,
            $payment->kode_payment,
            $transactionId,
            $amount,
            $expiresAt
        );

        return [
            'transaction_id' => $transactionId,
            'qr_string' => $qrString,
            'expires_at' => $expiresAt,
            'raw_payload' => [
                'provider' => 'fake_sandbox',
                'merchant_name' => $merchantName,
                'kode_order' => $order->kode_order,
                'kode_payment' => $payment->kode_payment,
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'currency' => 'IDR',
                'status' => 'pending',
                'qr_string' => $qrString,
                'expires_at' => $expiresAt,
            ],
        ];
    }

    public function verifyWebhookSignature(Request $request, array $payload): bool
    {
        $secret = (string) config('qris.webhook_secret', '');
        if ($secret === '') {
            return false;
        }

        // Mendukung header HMAC-SHA256 atas raw body (X-Qris-Signature)
        $signatureHeader = (string) $request->header('X-Qris-Signature', '');
        if ($signatureHeader !== '') {
            $rawBody = $request->getContent();
            $expectedHmac = hash_hmac('sha256', $rawBody, $secret);

            return hash_equals($expectedHmac, strtolower(trim($signatureHeader)));
        }

        // Atau token callback statis (X-Callback-Token) seperti pola gateway Indonesia
        $callbackToken = (string) $request->header('X-Callback-Token', '');
        if ($callbackToken !== '') {
            return hash_equals($secret, trim($callbackToken));
        }

        return false;
    }

    public function parseWebhookPayload(array $payload): array
    {
        $transactionId = trim((string) ($payload['transaction_id'] ?? ''));
        if ($transactionId === '') {
            throw new OrderPaymentException(
                'Payload webhook tidak menyertakan transaction_id.',
                'WEBHOOK_INVALID_PAYLOAD',
                422
            );
        }

        $rawStatus = strtolower(trim((string) ($payload['status'] ?? '')));
        $mappedStatus = match ($rawStatus) {
            'berhasil', 'paid', 'settlement', 'success', 'completed' => Payment::STATUS_BERHASIL,
            'gagal', 'failed', 'deny', 'cancel', 'failure' => Payment::STATUS_GAGAL,
            'kedaluwarsa', 'expired', 'expire' => Payment::STATUS_KEDALUWARSA,
            'pending' => Payment::STATUS_PENDING,
            default => throw new OrderPaymentException(
                'Status webhook QRIS tidak dikenali.',
                'WEBHOOK_UNKNOWN_STATUS',
                422,
                ['status' => $rawStatus]
            ),
        };

        $rawAmount = $payload['amount'] ?? $payload['jumlah_bayar'] ?? null;
        if ($rawAmount === null || ! is_numeric($rawAmount)) {
            throw new OrderPaymentException(
                'Payload webhook tidak menyertakan nominal pembayaran yang valid.',
                'WEBHOOK_INVALID_AMOUNT',
                422
            );
        }

        $paidAt = isset($payload['paid_at']) && is_string($payload['paid_at']) && trim($payload['paid_at']) !== ''
            ? trim($payload['paid_at'])
            : null;

        return [
            'transaction_id' => $transactionId,
            'status' => $mappedStatus,
            'amount' => number_format((float) $rawAmount, 2, '.', ''),
            'paid_at' => $paidAt,
            'raw_payload' => $payload,
        ];
    }
}
