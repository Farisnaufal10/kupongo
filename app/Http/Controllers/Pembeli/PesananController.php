<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PesananController extends Controller
{
    public const SESSION_ORDER_CODES_KEY = 'kupongo.pembeli_order_codes';

    /**
     * Tampilkan daftar pesanan aktif milik sesi pembeli saat ini.
     */
    public function index(Request $request): View
    {
        $allOrders = $this->loadSessionOrders($this->resolveSessionOrderCodes($request));

        [$riwayatOrders, $aktifOrders] = $allOrders->partition(
            fn (Order $order): bool => $this->isOrderSelesai($order)
        );

        return view('pembeli.pesanan.index', [
            'orders' => $aktifOrders->values(),
            'riwayatCount' => $riwayatOrders->count(),
        ]);
    }

    /**
     * Tampilkan daftar riwayat pesanan selesai/dibatalkan/kedaluwarsa milik sesi pembeli.
     */
    public function riwayat(Request $request): View
    {
        $allOrders = $this->loadSessionOrders($this->resolveSessionOrderCodes($request));

        [$riwayatOrders, $aktifOrders] = $allOrders->partition(
            fn (Order $order): bool => $this->isOrderSelesai($order)
        );

        return view('pembeli.pesanan.riwayat', [
            'orders' => $riwayatOrders->values(),
            'aktifCount' => $aktifOrders->count(),
        ]);
    }

    /**
     * Ambil daftar kode order yang benar-benar terikat dengan session pembeli saat ini.
     * Tidak menggunakan fallback id_meja + nama_pembeli agar tidak membocorkan pesanan lain.
     *
     * @return list<string>
     */
    private function resolveSessionOrderCodes(Request $request): array
    {
        $session = $request->session();
        $stored = $session->get(self::SESSION_ORDER_CODES_KEY, []);

        $codes = [];
        if (is_array($stored)) {
            foreach ($stored as $item) {
                if (is_string($item)) {
                    $trimmed = trim($item);
                    if ($trimmed !== '' && ! in_array($trimmed, $codes, true)) {
                        $codes[] = $trimmed;
                    }
                }
            }
        }

        $lastKodeOrder = $session->get('last_kode_order');
        if (is_string($lastKodeOrder)) {
            $trimmedLast = trim($lastKodeOrder);
            if ($trimmedLast !== '' && ! in_array($trimmedLast, $codes, true)) {
                $codes[] = $trimmedLast;
                $session->put(self::SESSION_ORDER_CODES_KEY, $codes);
            }
        }

        return $codes;
    }

    /**
     * Muat master order beserta meja, sub-order, dan tenant berdasarkan kode order di session.
     *
     * @param  list<string>  $orderCodes
     * @return Collection<int, Order>
     */
    private function loadSessionOrders(array $orderCodes): Collection
    {
        if ($orderCodes === []) {
            return collect();
        }

        return Order::query()
            ->whereIn('kode_order', $orderCodes)
            ->with([
                'meja',
                'subOrders' => fn ($query) => $query->orderBy('id_suborder'),
                'subOrders.tenant',
            ])
            ->orderByDesc('waktu_pesan')
            ->orderByDesc('id_order')
            ->get();
    }

    /**
     * Tentukan apakah sebuah master order masuk kategori Riwayat berdasarkan status aktual DB.
     */
    private function isOrderSelesai(Order $order): bool
    {
        if (in_array($order->status_pembayaran, [
            Order::STATUS_DIBATALKAN,
            Order::STATUS_KEDALUWARSA,
        ], true)) {
            return true;
        }

        if (in_array($order->status_pembayaran, [
            Order::STATUS_MENUNGGU_PEMBAYARAN,
            Order::STATUS_SEBAGIAN_DIBAYAR,
        ], true)) {
            return false;
        }

        if ($order->subOrders->isEmpty()) {
            return false;
        }

        return $order->subOrders->every(function (SubOrder $subOrder): bool {
            return in_array($subOrder->status_pesanan, [
                SubOrder::STATUS_PESANAN_SELESAI,
                SubOrder::STATUS_PESANAN_DIBATALKAN,
            ], true);
        });
    }
}
