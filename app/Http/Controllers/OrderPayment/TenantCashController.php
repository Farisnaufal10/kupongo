<?php

namespace App\Http\Controllers\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderPayment\ConfirmCashPaymentRequest;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Services\OrderPayment\CashPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantCashController extends Controller
{
    public function __construct(
        private readonly CashPaymentService $cashPaymentService,
    ) {}

    /**
     * Mengembalikan antrean sub-order & status pembayaran milik tenant yang login.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('current_tenant');
        $statusFilter = $request->query('status_pembayaran');

        $queue = $this->cashPaymentService->getTenantPaymentQueue(
            (int) $tenant->id_tenant,
            is_string($statusFilter) ? $statusFilter : null
        );

        return response()->json([
            'ok' => true,
            'data' => $queue->map(fn (SubOrder $subOrder) => [
                'id_suborder' => (int) $subOrder->id_suborder,
                'kode_suborder' => (string) $subOrder->kode_suborder,
                'id_order' => (int) $subOrder->id_order,
                'kode_order' => $subOrder->order?->kode_order,
                'nomor_meja' => $subOrder->order?->meja?->nomor_meja,
                'nama_pembeli' => $subOrder->order?->nama_pembeli,
                'metode_pembayaran' => $subOrder->order?->metode_pembayaran,
                'subtotal' => number_format((float) $subOrder->subtotal, 2, '.', ''),
                'status_pembayaran' => (string) $subOrder->status_pembayaran,
                'status_pesanan' => (string) $subOrder->status_pesanan,
                'items' => $subOrder->orderDetails->map(fn ($detail) => [
                    'nama_menu' => (string) $detail->nama_menu,
                    'harga_satuan' => number_format((float) $detail->harga_satuan, 2, '.', ''),
                    'jumlah' => (int) $detail->jumlah,
                    'subtotal' => number_format((float) $detail->subtotal, 2, '.', ''),
                    'catatan' => $detail->catatan,
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }

    /**
     * Konfirmasi pembayaran tunai untuk sub-order milik tenant yang sedang login.
     */
    public function confirmCash(ConfirmCashPaymentRequest $request, SubOrder $subOrder): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('current_tenant');
        $validated = $request->validated();

        $idempotencyKey = $validated['idempotency_key']
            ?? ($request->header('Idempotency-Key') ?: null);

        try {
            $result = $this->cashPaymentService->confirmSubOrderPayment(
                idSubOrder: (int) $subOrder->id_suborder,
                actorTenantId: (int) $tenant->id_tenant,
                receivedAmount: $validated['jumlah_bayar'] ?? null,
                idempotencyKey: is_string($idempotencyKey) ? $idempotencyKey : null,
                catatan: $validated['catatan'] ?? null,
            );

            return response()->json([
                'ok' => true,
                'idempotent_replay' => $result['idempotent_replay'],
                'message' => $result['idempotent_replay']
                    ? 'Pembayaran tunai sub-order ini sudah terkonfirmasi sebelumnya.'
                    : 'Pembayaran tunai sub-order berhasil dikonfirmasi.',
                'payment' => $result['payment'],
                'order' => $result['order'],
            ]);
        } catch (OrderPaymentException $e) {
            return response()->json([
                'ok' => false,
                'error_code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getStatusCode());
        }
    }
}
