<?php

namespace App\Services\OrderPayment;

use App\Contracts\OrderPayment\QrisGatewayInterface;
use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Support\OrderPayment\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrisPaymentService
{
    public function __construct(
        private readonly QrisGatewayInterface $qrisGateway,
        private readonly OrderStatusService $orderStatusService,
    ) {}

    /**
     * Memproses webhook/callback dari gateway QRIS sandbox secara atomik dan idempoten.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handleWebhook(array $payload): array
    {
        $parsed = $this->qrisGateway->parseWebhookPayload($payload);

        return DB::transaction(function () use ($parsed) {
            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->where('transaction_id', $parsed['transaction_id'])
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                throw new OrderPaymentException(
                    'Transaksi QRIS tidak ditemukan.',
                    'QRIS_TRANSACTION_NOT_FOUND',
                    404
                );
            }

            if ($payment->metode_pembayaran !== Payment::METODE_QRIS || $payment->id_suborder !== null) {
                throw new OrderPaymentException(
                    'Transaksi bukan pembayaran QRIS master order.',
                    'INVALID_QRIS_PAYMENT',
                    422
                );
            }

            $expectedCents = Money::toCents((string) $payment->jumlah_bayar);
            $incomingCents = Money::toCents($parsed['amount']);

            if ($incomingCents !== $expectedCents) {
                throw new OrderPaymentException(
                    'Nominal webhook QRIS tidak cocok dengan total tagihan order.',
                    'QRIS_AMOUNT_MISMATCH',
                    422,
                    [
                        'expected' => Money::fromCents($expectedCents),
                        'received' => Money::fromCents($incomingCents),
                    ]
                );
            }

            /** @var Order|null $order */
            $order = Order::query()
                ->where('id_order', $payment->id_order)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new OrderPaymentException('Master order tidak ditemukan.', 'ORDER_NOT_FOUND', 404);
            }

            $incomingStatus = $parsed['status'];
            $currentStatus = $payment->status_pembayaran;

            // Idempotency / proteksi transisi status terminal
            if ($currentStatus === Payment::STATUS_BERHASIL) {
                if ($incomingStatus === Payment::STATUS_BERHASIL) {
                    return [
                        'idempotent_replay' => true,
                        'payment' => $this->orderStatusService->formatPaymentContract($payment),
                        'order' => $this->orderStatusService->formatOrderContract($order),
                    ];
                }

                throw new OrderPaymentException(
                    'Pembayaran QRIS yang sudah berhasil tidak dapat diubah ke status lain.',
                    'QRIS_ALREADY_SETTLED',
                    409
                );
            }

            if (in_array($currentStatus, [Payment::STATUS_GAGAL, Payment::STATUS_KEDALUWARSA], true)) {
                if ($incomingStatus === $currentStatus) {
                    return [
                        'idempotent_replay' => true,
                        'payment' => $this->orderStatusService->formatPaymentContract($payment),
                        'order' => $this->orderStatusService->formatOrderContract($order),
                    ];
                }

                throw new OrderPaymentException(
                    "Transaksi QRIS sudah berstatus {$currentStatus} dan tidak dapat diproses ulang.",
                    'QRIS_TERMINAL_STATE',
                    409
                );
            }

            $subOrders = SubOrder::query()
                ->where('id_order', $order->id_order)
                ->lockForUpdate()
                ->get();

            if ($incomingStatus === Payment::STATUS_BERHASIL) {
                if (in_array($order->status_pembayaran, [Order::STATUS_DIBATALKAN, Order::STATUS_KEDALUWARSA], true)) {
                    throw new OrderPaymentException(
                        'Order sudah dibatalkan atau kedaluwarsa.',
                        'ORDER_TERMINAL_STATE',
                        409
                    );
                }

                $paidAt = $parsed['paid_at'] !== null ? Carbon::parse($parsed['paid_at']) : now();

                $payment->update([
                    'status_pembayaran' => Payment::STATUS_BERHASIL,
                    'waktu_pembayaran' => $paidAt,
                    'payload_transaksi' => $parsed['raw_payload'],
                ]);

                foreach ($subOrders as $subOrder) {
                    if ($subOrder->status_pembayaran !== SubOrder::STATUS_PEMBAYARAN_DIBATALKAN) {
                        $subOrder->update([
                            'status_pembayaran' => SubOrder::STATUS_PEMBAYARAN_SUDAH,
                        ]);
                    }
                }

                $order->update([
                    'status_pembayaran' => Order::STATUS_SUDAH_DIBAYAR,
                ]);
            } elseif ($incomingStatus === Payment::STATUS_GAGAL) {
                $payment->update([
                    'status_pembayaran' => Payment::STATUS_GAGAL,
                    'payload_transaksi' => $parsed['raw_payload'],
                ]);
            } elseif ($incomingStatus === Payment::STATUS_KEDALUWARSA) {
                $payment->update([
                    'status_pembayaran' => Payment::STATUS_KEDALUWARSA,
                    'payload_transaksi' => $parsed['raw_payload'],
                ]);

                $order->update([
                    'status_pembayaran' => Order::STATUS_KEDALUWARSA,
                ]);

                foreach ($subOrders as $subOrder) {
                    if ($subOrder->status_pembayaran === SubOrder::STATUS_PEMBAYARAN_MENUNGGU) {
                        $subOrder->update([
                            'status_pembayaran' => SubOrder::STATUS_PEMBAYARAN_DIBATALKAN,
                            'status_pesanan' => SubOrder::STATUS_PESANAN_DIBATALKAN,
                        ]);
                    }
                }
            } else {
                $payment->update([
                    'payload_transaksi' => $parsed['raw_payload'],
                ]);
            }

            return [
                'idempotent_replay' => false,
                'payment' => $this->orderStatusService->formatPaymentContract($payment->fresh()),
                'order' => $this->orderStatusService->formatOrderContract($order->fresh()),
            ];
        });
    }

    /**
     * Membuat ulang transaksi QRIS sandbox baru bila percobaan sebelumnya gagal
     * dan master order masih menunggu pembayaran.
     *
     * @return array<string, mixed>
     */
    public function retryQrisTransaction(string $kodeOrder, ?string $idempotencyKey = null): array
    {
        $normalizedKey = $idempotencyKey !== null && trim($idempotencyKey) !== ''
            ? trim($idempotencyKey)
            : null;

        return DB::transaction(function () use ($kodeOrder, $normalizedKey) {
            /** @var Order|null $order */
            $order = Order::query()
                ->where('kode_order', trim($kodeOrder))
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new OrderPaymentException('Order tidak ditemukan.', 'ORDER_NOT_FOUND', 404);
            }

            if ($order->metode_pembayaran !== Order::METODE_QRIS) {
                throw new OrderPaymentException('Order ini tidak menggunakan metode QRIS.', 'INVALID_PAYMENT_METHOD', 422);
            }

            if ($order->status_pembayaran !== Order::STATUS_MENUNGGU_PEMBAYARAN) {
                throw new OrderPaymentException(
                    "Order berstatus {$order->status_pembayaran} dan tidak dapat membuat transaksi QRIS baru.",
                    'ORDER_NOT_PAYABLE',
                    409
                );
            }

            if ($normalizedKey !== null) {
                $existingByKey = Payment::query()
                    ->where('idempotency_key', $normalizedKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingByKey !== null) {
                    if ((int) $existingByKey->id_order !== (int) $order->id_order) {
                        throw new OrderPaymentException('Idempotency key sudah digunakan oleh order lain.', 'IDEMPOTENCY_CONFLICT', 409);
                    }

                    return [
                        'idempotent_replay' => true,
                        'payment' => $this->orderStatusService->formatPaymentContract($existingByKey),
                        'order' => $this->orderStatusService->formatOrderContract($order),
                    ];
                }
            }

            $activePending = Payment::query()
                ->where('id_order', $order->id_order)
                ->where('metode_pembayaran', Payment::METODE_QRIS)
                ->where('status_pembayaran', Payment::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            if ($activePending !== null) {
                return [
                    'idempotent_replay' => true,
                    'payment' => $this->orderStatusService->formatPaymentContract($activePending),
                    'order' => $this->orderStatusService->formatOrderContract($order),
                ];
            }

            $payment = Payment::create([
                'id_order' => (int) $order->id_order,
                'id_suborder' => null,
                'kode_payment' => $this->generateUniquePaymentCode(),
                'idempotency_key' => $normalizedKey,
                'transaction_id' => null,
                'metode_pembayaran' => Payment::METODE_QRIS,
                'jumlah_bayar' => $order->total_harga,
                'status_pembayaran' => Payment::STATUS_PENDING,
            ]);

            $gatewayResponse = $this->qrisGateway->createTransaction($order, $payment);

            $payment->update([
                'transaction_id' => $gatewayResponse['transaction_id'],
                'payload_transaksi' => $gatewayResponse['raw_payload'],
            ]);

            return [
                'idempotent_replay' => false,
                'payment' => $this->orderStatusService->formatPaymentContract($payment->fresh()),
                'order' => $this->orderStatusService->formatOrderContract($order->fresh()),
            ];
        });
    }

    private function generateUniquePaymentCode(): string
    {
        do {
            $code = 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Payment::where('kode_payment', $code)->exists());

        return $code;
    }
}
