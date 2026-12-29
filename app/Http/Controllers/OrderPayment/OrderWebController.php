<?php

namespace App\Http\Controllers\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Models\Order;
use App\Models\SubOrder;
use App\Services\MejaQrService;
use App\Services\OrderPayment\CheckoutService;
use App\Services\OrderPayment\OrderStatusService;
use App\Services\OrderPayment\QrisPaymentService;
use App\Services\Pembeli\CartService;
use App\Support\QrCodeSvgGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderWebController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly OrderStatusService $orderStatusService,
        private readonly QrisPaymentService $qrisPaymentService,
        private readonly MejaQrService $qrService,
        private readonly CartService $cartService,
    ) {}

    public function checkout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'metode_bayar' => ['required', 'string', Rule::in([Order::METODE_QRIS, Order::METODE_TUNAI])],
            'nomor_hp_pembeli' => ['nullable', 'string', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ], [
            'metode_bayar.required' => 'Silakan pilih metode pembayaran terlebih dahulu.',
            'metode_bayar.in' => 'Metode pembayaran harus QRIS atau Tunai.',
        ]);

        $meja = $request->attributes->get('current_meja');
        if (! $meja instanceof Meja) {
            $meja = $this->qrService->resolveActiveMejaFromSession($request->session());
        }
        if (! $meja) {
            return redirect()
                ->route('pembeli.scan-info')
                ->with('error', 'Sesi meja tidak valid. Silakan pindai ulang QR Code meja.');
        }

        if ($this->cartService->isEmpty()) {
            return redirect()
                ->route('pembeli.keranjang')
                ->with('error', 'Keranjang belanja masih kosong.');
        }

        $items = array_values(array_map(fn (array $item) => [
            'id_menu' => (int) $item['id_menu'],
            'qty' => (int) $item['jumlah'],
            'catatan' => $item['catatan'] ?? null,
        ], $this->cartService->all()));

        $namaPembeli = trim((string) $request->session()->get('nama_pembeli', '')) ?: null;
        $idempotencyKey = ! empty($validated['idempotency_key'])
            ? (string) $validated['idempotency_key']
            : (string) Str::uuid();

        try {
            $result = $this->checkoutService->checkout([
                'id_meja' => (int) $meja->id_meja,
                'items' => $items,
                'metode_bayar' => $validated['metode_bayar'],
                'nama_pembeli' => $namaPembeli,
                'nomor_hp_pembeli' => $validated['nomor_hp_pembeli'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'idempotency_key' => $idempotencyKey,
            ]);

            if (! $result['idempotent_replay']) {
                $this->cartService->kosongkan();
            }

            $kodeOrder = $result['order']['kode_order'];
            $session = $request->session();
            $orderCodes = $session->get('kupongo.pembeli_order_codes', []);
            if (! is_array($orderCodes)) {
                $orderCodes = [];
            }

            $normalizedCodes = [];
            foreach ($orderCodes as $code) {
                if (is_string($code)) {
                    $trimmedCode = trim($code);
                    if ($trimmedCode !== '' && ! in_array($trimmedCode, $normalizedCodes, true)) {
                        $normalizedCodes[] = $trimmedCode;
                    }
                }
            }

            $trimmedKodeOrder = trim((string) $kodeOrder);
            if ($trimmedKodeOrder !== '' && ! in_array($trimmedKodeOrder, $normalizedCodes, true)) {
                $normalizedCodes[] = $trimmedKodeOrder;
            }

            $session->put('kupongo.pembeli_order_codes', $normalizedCodes);
            $session->put('last_kode_order', $kodeOrder);

            return redirect()
                ->route('order-payment.web.order-status', ['kodeOrder' => $kodeOrder])
                ->with('success', 'Pesanan berhasil dibuat! Silakan selesaikan pembayaran.');
        } catch (OrderPaymentException $e) {
            return redirect()
                ->route('pembeli.keranjang')
                ->with('error', $e->getMessage());
        }
    }

    public function showStatus(Request $request, string $kodeOrder): View|RedirectResponse
    {
        if (! $this->orderBelongsToSession($request, $kodeOrder)) {
            return redirect()
                ->route('pembeli.pesanan')
                ->with('error', 'Pesanan tidak ditemukan atau tidak termasuk dalam sesi Anda.');
        }

        try {
            $order = $this->orderStatusService->getOrderStatusByCode($kodeOrder);
        } catch (OrderPaymentException $e) {
            return redirect()
                ->route('pembeli.pesanan')
                ->with('error', $e->getMessage());
        }

        $qrSvg = null;
        if (
            ($order['metode_pembayaran'] ?? null) === Order::METODE_QRIS
            && ($order['status_pembayaran'] ?? null) === Order::STATUS_MENUNGGU_PEMBAYARAN
            && ! empty($order['qris']['qr_string'])
        ) {
            $generator = new QrCodeSvgGenerator();
            $qrPayload = (string) $order['qris']['qr_string'];

            try {
                $qrSvg = $generator->renderSvg($qrPayload, 220);
            } catch (\InvalidArgumentException) {
                // QrCodeSvgGenerator v1–6 ECC-M mendukung maksimal 106 byte.
                // Gunakan payload referensi ringkas agar QRIS sandbox tetap ter-render.
                $fallbackPayload = sprintf(
                    'KUPONGO|%s|%s|%s',
                    $order['kode_order'],
                    $order['qris']['transaction_id'] ?? $order['qris']['kode_payment'] ?? '',
                    $order['total_harga']
                );
                $qrSvg = $generator->renderSvg($fallbackPayload, 220);
            }
        }

        return view('pembeli.order-status', [
            'order' => $order,
            'qrSvg' => $qrSvg,
            'canSimulateQris' => $this->isSandboxQrisAllowed(),
            'mejaContext' => $this->qrService->getSessionContext($request->session()),
            'namaPembeli' => $request->session()->get('nama_pembeli'),
            'cartCount' => $this->cartService->totalUnit(),
        ]);
    }

    public function simulateQrisSuccess(Request $request, string $kodeOrder): RedirectResponse
    {
        if (! $this->isSandboxQrisAllowed()) {
            abort(403, 'Simulasi QRIS tidak diaktifkan.');
        }

        if (! $this->orderBelongsToSession($request, $kodeOrder)) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        try {
            $order = $this->orderStatusService->getOrderStatusByCode($kodeOrder);
            $txId = $order['qris']['transaction_id'] ?? null;

            if (! $txId) {
                return redirect()
                    ->route('order-payment.web.order-status', ['kodeOrder' => $kodeOrder])
                    ->with('error', 'Transaksi QRIS tidak ditemukan.');
            }

            $this->qrisPaymentService->handleWebhook([
                'transaction_id' => $txId,
                'status' => 'berhasil',
                'amount' => $order['total_harga'],
            ]);

            return redirect()
                ->route('order-payment.web.order-status', ['kodeOrder' => $kodeOrder])
                ->with('success', 'Simulasi pembayaran QRIS berhasil! Pesanan Anda diteruskan ke dapur tenant.');
        } catch (OrderPaymentException $e) {
            return redirect()
                ->route('order-payment.web.order-status', ['kodeOrder' => $kodeOrder])
                ->with('error', $e->getMessage());
        }
    }

    public function retryQris(Request $request, string $kodeOrder): RedirectResponse
    {
        if (! $this->orderBelongsToSession($request, $kodeOrder)) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        try {
            $this->qrisPaymentService->retryQrisTransaction($kodeOrder);

            return redirect()
                ->route('order-payment.web.order-status', ['kodeOrder' => $kodeOrder])
                ->with('success', 'Kode QRIS baru siap dibayar.');
        } catch (OrderPaymentException $e) {
            return redirect()
                ->route('order-payment.web.order-status', ['kodeOrder' => $kodeOrder])
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Endpoint JSON ringan untuk polling status pesanan otomatis di halaman Pembeli.
     * Hanya mengembalikan ringkasan status non-sensitif milik session aktif.
     */
    public function statusJson(Request $request, string $kodeOrder): JsonResponse
    {
        if (! $this->orderBelongsToSession($request, $kodeOrder)) {
            return response()->json([
                'ok' => false,
                'message' => 'Pesanan tidak ditemukan atau tidak termasuk dalam sesi Anda.',
            ], 403);
        }

        try {
            $payload = $this->orderStatusService->getCompactOrderStatusByCode($kodeOrder);
        } catch (OrderPaymentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return response()->json($payload);
    }

    /**
     * Endpoint JSON batch untuk polling beberapa pesanan aktif sekaligus dalam satu request.
     * Hanya mengembalikan order yang benar-benar terdaftar pada session Pembeli saat ini.
     */
    public function statusBatchJson(Request $request): JsonResponse
    {
        $sessionCodes = $this->getSessionOrderCodes($request);
        if ($sessionCodes === []) {
            return response()->json([
                'ok' => true,
                'orders' => (object) [],
            ]);
        }

        $rawCodes = $request->query('codes');
        if (is_string($rawCodes) && trim($rawCodes) !== '') {
            $requestedCodes = array_slice(array_values(array_filter(array_map(
                static fn (string $c) => trim($c),
                explode(',', $rawCodes)
            ), static fn (string $c) => $c !== '')), 0, 25);

            $allowedSet = array_flip($sessionCodes);
            $targetCodes = array_values(array_filter(
                array_unique($requestedCodes),
                static fn (string $code) => isset($allowedSet[$code])
            ));
        } else {
            $targetCodes = array_slice($sessionCodes, 0, 25);
        }

        $orders = $this->orderStatusService->getCompactOrdersStatusByCodes($targetCodes);

        return response()->json([
            'ok' => true,
            'orders' => $orders === [] ? (object) [] : $orders,
        ]);
    }

    private function isSandboxQrisAllowed(): bool
    {
        return config('qris.driver', 'fake') === 'fake'
            && config('qris.simulation_enabled', false) === true;
    }

    /**
     * @return list<string>
     */
    private function getSessionOrderCodes(Request $request): array
    {
        $session = $request->session();
        $codes = [];

        $lastKodeOrder = $session->get('last_kode_order');
        if (is_string($lastKodeOrder)) {
            $trimmedLast = trim($lastKodeOrder);
            if ($trimmedLast !== '') {
                $codes[] = $trimmedLast;
            }
        }

        $orderCodes = $session->get('kupongo.pembeli_order_codes', []);
        if (is_array($orderCodes)) {
            foreach ($orderCodes as $code) {
                if (is_string($code)) {
                    $trimmed = trim($code);
                    if ($trimmed !== '' && ! in_array($trimmed, $codes, true)) {
                        $codes[] = $trimmed;
                    }
                }
            }
        }

        return $codes;
    }

    private function orderBelongsToSession(Request $request, string $kodeOrder): bool
    {
        $target = trim($kodeOrder);
        if ($target === '') {
            return false;
        }

        return in_array($target, $this->getSessionOrderCodes($request), true);
    }
}
