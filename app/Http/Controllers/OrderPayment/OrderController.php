<?php

namespace App\Http\Controllers\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderPayment\CheckoutRequest;
use App\Services\MejaQrService;
use App\Services\OrderPayment\CheckoutService;
use App\Services\OrderPayment\OrderStatusService;
use App\Services\OrderPayment\QrisPaymentService;
use App\Services\Pembeli\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly OrderStatusService $orderStatusService,
        private readonly QrisPaymentService $qrisPaymentService,
        private readonly MejaQrService $qrService,
        private readonly CartService $cartService,
    ) {}

    /**
     * Endpoint kontrak checkout multi-tenant (Anggota 4).
     */
    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $usedSessionCart = false;

        $idMeja = $validated['id_meja'] ?? null;
        if ($idMeja === null) {
            $activeMeja = $this->qrService->resolveActiveMejaFromSession($request->session());
            $idMeja = $activeMeja?->id_meja;
        }

        $items = $validated['items'] ?? null;
        if ($items === null && ! $this->cartService->isEmpty()) {
            $usedSessionCart = true;
            $items = array_values(array_map(fn (array $item) => [
                'id_menu' => (int) $item['id_menu'],
                'qty' => (int) $item['jumlah'],
                'catatan' => $item['catatan'] ?? null,
            ], $this->cartService->all()));
        }

        $namaPembeli = $validated['nama_pembeli']
            ?? (trim((string) $request->session()->get('nama_pembeli', '')) ?: null);

        $idempotencyKey = $validated['idempotency_key']
            ?? ($request->header('Idempotency-Key') ?: null);

        try {
            $result = $this->checkoutService->checkout([
                'id_meja' => $idMeja,
                'items' => $items ?? [],
                'metode_bayar' => $validated['metode_bayar'],
                'nama_pembeli' => $namaPembeli,
                'nomor_hp_pembeli' => $validated['nomor_hp_pembeli'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'catatan_tenant' => $validated['catatan_tenant'] ?? [],
                'idempotency_key' => $idempotencyKey,
            ]);

            if ($usedSessionCart && ! $result['idempotent_replay']) {
                $this->cartService->kosongkan();
            }

            return response()->json([
                'ok' => true,
                'idempotent_replay' => $result['idempotent_replay'],
                'message' => $result['idempotent_replay']
                    ? 'Permintaan checkout duplikat mengembalikan pesanan yang sudah dibuat.'
                    : 'Pesanan berhasil dibuat dan diteruskan ke tenant terkait.',
                'data' => $result['order'],
            ], $result['idempotent_replay'] ? 200 : 201);
        } catch (OrderPaymentException $e) {
            return response()->json([
                'ok' => false,
                'error_code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getStatusCode());
        }
    }

    /**
     * Endpoint kontrak status master order, sub-order per tenant, dan pembayaran.
     */
    public function show(string $kodeOrder): JsonResponse
    {
        try {
            $data = $this->orderStatusService->getOrderStatusByCode($kodeOrder);

            return response()->json([
                'ok' => true,
                'data' => $data,
            ]);
        } catch (OrderPaymentException $e) {
            return response()->json([
                'ok' => false,
                'error_code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    /**
     * Membuat ulang transaksi QRIS sandbox bila upaya sebelumnya gagal.
     */
    public function retryQris(Request $request, string $kodeOrder): JsonResponse
    {
        $idempotencyKey = $request->input('idempotency_key')
            ?? ($request->header('Idempotency-Key') ?: null);

        try {
            $result = $this->qrisPaymentService->retryQrisTransaction(
                $kodeOrder,
                is_string($idempotencyKey) ? $idempotencyKey : null
            );

            return response()->json([
                'ok' => true,
                'idempotent_replay' => $result['idempotent_replay'],
                'message' => 'Transaksi QRIS sandbox siap dibayar.',
                'data' => $result['order'],
                'payment' => $result['payment'],
            ], $result['idempotent_replay'] ? 200 : 201);
        } catch (OrderPaymentException $e) {
            return response()->json([
                'ok' => false,
                'error_code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }
}
