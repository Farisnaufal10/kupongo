<?php

namespace App\Contracts\OrderPayment;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

interface QrisGatewayInterface
{
    /**
     * Daftarkan transaksi QRIS master order ke payment gateway sandbox.
     *
     * @param  array<string, mixed>  $options
     * @return array{
     *     transaction_id: string,
     *     qr_string: string,
     *     expires_at: string,
     *     raw_payload: array<string, mixed>
     * }
     */
    public function createTransaction(Order $order, Payment $payment, array $options = []): array;

    /**
     * Verifikasi keaslian origin/signature webhook dari payment gateway.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(Request $request, array $payload): bool;

    /**
     * Normalisasi payload webhook gateway menjadi format internal KuponGo.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     transaction_id: string,
     *     status: string,
     *     amount: string,
     *     paid_at: string|null,
     *     raw_payload: array<string, mixed>
     * }
     */
    public function parseWebhookPayload(array $payload): array;
}
