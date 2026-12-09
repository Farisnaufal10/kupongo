<?php

namespace App\Services\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\SubOrder;
use Illuminate\Support\Collection;

class OrderStatusService
{
    /**
     * Hitung ulang status pembayaran master order berdasarkan status seluruh sub-order terkait.
     * Wajib dipanggil di dalam DB::transaction() dengan master order & sub-orders terkunci.
     */
    public function recalculateMasterPaymentStatus(Order $order): Order
    {
        if (in_array($order->status_pembayaran, [
            Order::STATUS_DIBATALKAN,
            Order::STATUS_KEDALUWARSA,
        ], true)) {
            return $order;
        }

        $subOrders = SubOrder::query()
            ->where('id_order', $order->id_order)
            ->lockForUpdate()
            ->get();

        if ($subOrders->isEmpty()) {
            return $order;
        }

        $activeSubOrders = $subOrders->filter(
            fn (SubOrder $subOrder) => $subOrder->status_pembayaran !== SubOrder::STATUS_PEMBAYARAN_DIBATALKAN
        );

        if ($activeSubOrders->isEmpty()) {
            $order->status_pembayaran = Order::STATUS_DIBATALKAN;
            $order->save();

            return $order;
        }

        $paidCount = $activeSubOrders->where('status_pembayaran', SubOrder::STATUS_PEMBAYARAN_SUDAH)->count();
        $totalActive = $activeSubOrders->count();

        if ($paidCount === 0) {
            $order->status_pembayaran = Order::STATUS_MENUNGGU_PEMBAYARAN;
        } elseif ($paidCount < $totalActive) {
            $order->status_pembayaran = Order::STATUS_SEBAGIAN_DIBAYAR;
        } else {
            $order->status_pembayaran = Order::STATUS_SUDAH_DIBAYAR;
        }

        $order->save();

        return $order;
    }

    /**
     * Kontrak respons status order standar untuk Pembeli, Tenant, dan Pengelola.
     *
     * @return array<string, mixed>
     */
    public function getOrderStatusByCode(string $kodeOrder): array
    {
        $order = Order::query()
            ->where('kode_order', trim($kodeOrder))
            ->with([
                'meja',
                'subOrders' => fn ($q) => $q->orderBy('id_suborder'),
                'subOrders.tenant',
                'subOrders.orderDetails' => fn ($q) => $q->orderBy('id_detail'),
                'payments' => fn ($q) => $q->orderBy('id_payment'),
            ])
            ->first();

        if (! $order) {
            throw new OrderPaymentException(
                'Pesanan tidak ditemukan.',
                'ORDER_NOT_FOUND',
                404
            );
        }

        return $this->formatOrderContract($order);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatOrderContract(Order $order): array
    {
        $order->loadMissing([
            'meja',
            'subOrders.tenant',
            'subOrders.orderDetails',
            'payments',
        ]);

        /** @var Collection<int, SubOrder> $subOrders */
        $subOrders = $order->subOrders->sortBy('id_suborder')->values();

        /** @var Collection<int, Payment> $payments */
        $payments = $order->payments->sortBy('id_payment')->values();

        $latestQrisPayment = $payments
            ->where('metode_pembayaran', Payment::METODE_QRIS)
            ->last();

        return [
            'id_order' => (int) $order->id_order,
            'kode_order' => (string) $order->kode_order,
            'id_meja' => (int) $order->id_meja,
            'nomor_meja' => $order->meja?->nomor_meja,
            'nama_pembeli' => $order->nama_pembeli,
            'nomor_hp_pembeli' => $order->nomor_hp_pembeli,
            'metode_pembayaran' => (string) $order->metode_pembayaran,
            'total_harga' => number_format((float) $order->total_harga, 2, '.', ''),
            'status_pembayaran' => (string) $order->status_pembayaran,
            'waktu_pesan' => $order->waktu_pesan?->toIso8601String(),
            'catatan' => $order->catatan,
            'sub_orders' => $subOrders->map(function (SubOrder $subOrder) {
                return [
                    'id_suborder' => (int) $subOrder->id_suborder,
                    'kode_suborder' => (string) $subOrder->kode_suborder,
                    'id_tenant' => (int) $subOrder->id_tenant,
                    'nama_tenant' => $subOrder->tenant?->nama_tenant,
                    'subtotal' => number_format((float) $subOrder->subtotal, 2, '.', ''),
                    'status_pembayaran' => (string) $subOrder->status_pembayaran,
                    'status_pesanan' => (string) $subOrder->status_pesanan,
                    'catatan' => $subOrder->catatan,
                    'waktu_selesai' => $subOrder->waktu_selesai?->toIso8601String(),
                    'items' => $subOrder->orderDetails->map(fn (OrderDetail $detail) => [
                        'id_detail' => (int) $detail->id_detail,
                        'id_menu' => $detail->id_menu !== null ? (int) $detail->id_menu : null,
                        'nama_menu' => (string) $detail->nama_menu,
                        'harga_satuan' => number_format((float) $detail->harga_satuan, 2, '.', ''),
                        'jumlah' => (int) $detail->jumlah,
                        'subtotal' => number_format((float) $detail->subtotal, 2, '.', ''),
                        'catatan' => $detail->catatan,
                    ])->values()->all(),
                ];
            })->all(),
            'payments' => $payments->map(fn (Payment $payment) => $this->formatPaymentContract($payment))->all(),
            'qris' => $latestQrisPayment ? [
                'kode_payment' => (string) $latestQrisPayment->kode_payment,
                'transaction_id' => $latestQrisPayment->transaction_id,
                'status_pembayaran' => (string) $latestQrisPayment->status_pembayaran,
                'qr_string' => $latestQrisPayment->payload_transaksi['qr_string'] ?? null,
                'expires_at' => $latestQrisPayment->payload_transaksi['expires_at'] ?? null,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatPaymentContract(Payment $payment): array
    {
        return [
            'id_payment' => (int) $payment->id_payment,
            'id_order' => (int) $payment->id_order,
            'id_suborder' => $payment->id_suborder !== null ? (int) $payment->id_suborder : null,
            'kode_payment' => (string) $payment->kode_payment,
            'idempotency_key' => $payment->idempotency_key,
            'transaction_id' => $payment->transaction_id,
            'metode_pembayaran' => (string) $payment->metode_pembayaran,
            'jumlah_bayar' => number_format((float) $payment->jumlah_bayar, 2, '.', ''),
            'status_pembayaran' => (string) $payment->status_pembayaran,
            'waktu_pembayaran' => $payment->waktu_pembayaran?->toIso8601String(),
        ];
    }
}
