<?php

namespace App\Services\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Support\OrderPayment\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CashPaymentService
{
    public function __construct(
        private readonly OrderStatusService $orderStatusService,
    ) {}

    /**
     * Konfirmasi pembayaran tunai oleh akun Tenant yang berwenang.
     * Menjamin otorisasi lintas-tenant, kecocokan nominal, pencegahan konfirmasi ganda,
     * database locking (lockForUpdate), serta konsolidasi atomik status master order.
     *
     * @return array<string, mixed>
     */
    public function confirmSubOrderPayment(
        int $idSubOrder,
        int $actorTenantId,
        int|float|string|null $receivedAmount = null,
        ?string $idempotencyKey = null,
        ?string $catatan = null,
    ): array {
        $normalizedKey = $idempotencyKey !== null && trim($idempotencyKey) !== ''
            ? trim($idempotencyKey)
            : null;

        return DB::transaction(function () use ($idSubOrder, $actorTenantId, $receivedAmount, $normalizedKey, $catatan) {
            if ($normalizedKey !== null) {
                $existingByKey = Payment::query()
                    ->where('idempotency_key', $normalizedKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingByKey !== null) {
                    if ((int) $existingByKey->id_suborder !== $idSubOrder) {
                        throw new OrderPaymentException(
                            'Idempotency key sudah digunakan untuk sub-order lain.',
                            'IDEMPOTENCY_CONFLICT',
                            409
                        );
                    }

                    if ($existingByKey->status_pembayaran === Payment::STATUS_BERHASIL) {
                        $subOrder = SubOrder::findOrFail($idSubOrder);
                        $order = Order::findOrFail($subOrder->id_order);

                        return [
                            'idempotent_replay' => true,
                            'payment' => $this->orderStatusService->formatPaymentContract($existingByKey),
                            'order' => $this->orderStatusService->formatOrderContract($order),
                        ];
                    }
                }
            }

            /** @var SubOrder|null $subOrder */
            $subOrder = SubOrder::query()
                ->where('id_suborder', $idSubOrder)
                ->lockForUpdate()
                ->first();

            if (! $subOrder) {
                throw new OrderPaymentException('Sub-order tidak ditemukan.', 'SUBORDER_NOT_FOUND', 404);
            }

            if ((int) $subOrder->id_tenant !== $actorTenantId) {
                throw new OrderPaymentException(
                    'Anda tidak berwenang mengonfirmasi pembayaran sub-order milik tenant lain.',
                    'FORBIDDEN_TENANT',
                    403
                );
            }

            /** @var Order|null $order */
            $order = Order::query()
                ->where('id_order', $subOrder->id_order)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new OrderPaymentException('Master order tidak ditemukan.', 'ORDER_NOT_FOUND', 404);
            }

            if ($order->metode_pembayaran !== Order::METODE_TUNAI) {
                throw new OrderPaymentException(
                    'Konfirmasi tunai hanya berlaku untuk pesanan dengan metode pembayaran tunai.',
                    'INVALID_ORDER_PAYMENT_METHOD',
                    422
                );
            }

            if (in_array($order->status_pembayaran, [Order::STATUS_DIBATALKAN, Order::STATUS_KEDALUWARSA], true)) {
                throw new OrderPaymentException(
                    'Pesanan utama sudah dibatalkan atau kedaluwarsa.',
                    'ORDER_TERMINAL_STATE',
                    422
                );
            }

            if (
                $subOrder->status_pembayaran === SubOrder::STATUS_PEMBAYARAN_DIBATALKAN
                || $subOrder->status_pesanan === SubOrder::STATUS_PESANAN_DIBATALKAN
            ) {
                throw new OrderPaymentException(
                    'Sub-order sudah dibatalkan dan tidak dapat dikonfirmasi.',
                    'SUBORDER_CANCELLED',
                    422
                );
            }

            $alreadyPaidRecord = Payment::query()
                ->where('id_suborder', $subOrder->id_suborder)
                ->where('status_pembayaran', Payment::STATUS_BERHASIL)
                ->lockForUpdate()
                ->exists();

            if ($subOrder->status_pembayaran === SubOrder::STATUS_PEMBAYARAN_SUDAH || $alreadyPaidRecord) {
                throw new OrderPaymentException(
                    'Pembayaran tunai untuk sub-order ini sudah dikonfirmasi lunas sebelumnya.',
                    'ALREADY_PAID',
                    409
                );
            }

            $expectedCents = Money::toCents((string) $subOrder->subtotal);
            if ($receivedAmount !== null) {
                if (! is_numeric($receivedAmount)) {
                    throw new OrderPaymentException(
                        'Nominal uang tunai tidak valid.',
                        'INVALID_CASH_AMOUNT',
                        422
                    );
                }

                $receivedCents = Money::toCents($receivedAmount);
                if ($receivedCents !== $expectedCents) {
                    throw new OrderPaymentException(
                        'Nominal pembayaran tunai tidak sesuai dengan subtotal sub-order.',
                        'AMOUNT_MISMATCH',
                        422,
                        [
                            'expected' => Money::fromCents($expectedCents),
                            'received' => Money::fromCents($receivedCents),
                        ]
                    );
                }
            }

            $pendingPayment = Payment::query()
                ->where('id_order', $order->id_order)
                ->where('id_suborder', $subOrder->id_suborder)
                ->where('metode_pembayaran', Payment::METODE_TUNAI)
                ->where('status_pembayaran', Payment::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            $note = $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null;

            if ($pendingPayment !== null) {
                if ($normalizedKey !== null && $pendingPayment->idempotency_key === null) {
                    $pendingPayment->idempotency_key = $normalizedKey;
                }
                $pendingPayment->status_pembayaran = Payment::STATUS_BERHASIL;
                $pendingPayment->waktu_pembayaran = now();
                if ($note !== null) {
                    $pendingPayment->catatan = $note;
                }
                $pendingPayment->save();
                $payment = $pendingPayment;
            } else {
                $payment = Payment::create([
                    'id_order' => (int) $order->id_order,
                    'id_suborder' => (int) $subOrder->id_suborder,
                    'kode_payment' => $this->generateUniquePaymentCode(),
                    'idempotency_key' => $normalizedKey,
                    'transaction_id' => null,
                    'metode_pembayaran' => Payment::METODE_TUNAI,
                    'jumlah_bayar' => Money::fromCents($expectedCents),
                    'status_pembayaran' => Payment::STATUS_BERHASIL,
                    'waktu_pembayaran' => now(),
                    'catatan' => $note ?? 'Konfirmasi pembayaran tunai oleh tenant.',
                ]);
            }

            $subOrder->status_pembayaran = SubOrder::STATUS_PEMBAYARAN_SUDAH;
            $subOrder->save();

            $updatedOrder = $this->orderStatusService->recalculateMasterPaymentStatus($order);

            return [
                'idempotent_replay' => false,
                'payment' => $this->orderStatusService->formatPaymentContract($payment),
                'order' => $this->orderStatusService->formatOrderContract($updatedOrder),
            ];
        });
    }

    /**
     * Daftar antrean sub-order beserta status pembayaran dan item milik tenant tertentu.
     *
     * @return Collection<int, SubOrder>
     */
    public function getTenantPaymentQueue(int $tenantId, ?string $statusPembayaran = null): Collection
    {
        $query = SubOrder::query()
            ->where('id_tenant', $tenantId)
            ->with([
                'order.meja',
                'orderDetails',
                'payments',
            ])
            ->orderByDesc('id_suborder');

        if ($statusPembayaran !== null && trim($statusPembayaran) !== '') {
            $query->where('status_pembayaran', trim($statusPembayaran));
        }

        return $query->get();
    }

    private function generateUniquePaymentCode(): string
    {
        do {
            $code = 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Payment::where('kode_payment', $code)->exists());

        return $code;
    }
}
