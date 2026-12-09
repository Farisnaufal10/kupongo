<?php

namespace App\Http\Controllers\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MejaQrService;
use App\Services\OrderPayment\CheckoutService;
use App\Services\OrderPayment\OrderStatusService;
use App\Services\OrderPayment\QrisPaymentService;
use App\Services\Pembeli\CartService;
use App\Support\QrCodeSvgGenerator;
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

        $meja = $this->qrService->resolveActiveMejaFromSession($request->session());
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
            $request->session()->put('last_kode_order', $kodeOrder);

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
        try {
            $order = $this->orderStatusService->getOrderStatusByCode($kodeOrder);
        } catch (OrderPaymentException $e) {
            return redirect()
                ->route('pembeli.index')
                ->with('error', $e->getMessage());
        }

        $qrSvg = null;
        if (! empty($order['qris']['qr_string'])) {
            $qrSvg = QrCodeSvgGenerator::generate((string) $order['qris']['qr_string'], 220);
        }

        return view('pembeli.order-status', [
            'order' => $order,
            'qrSvg' => $qrSvg,
            'canSimulateQris' => config('qris.driver', 'fake') === 'fake',
            'mejaContext' => $this->qrService->getSessionContext($request->session()),
            'namaPembeli' => $request->session()->get('nama_pembeli'),
            'cartCount' => $this->cartService->totalUnit(),
        ]);
    }

    public function simulateQrisSuccess(string $kodeOrder): RedirectResponse
    {
        if (config('qris.driver', 'fake') !== 'fake') {
            abort(403, 'Simulasi QRIS hanya tersedia pada mode sandbox lokal.');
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

    public function retryQris(string $kodeOrder): RedirectResponse
    {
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
}
