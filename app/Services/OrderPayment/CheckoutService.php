<?php

namespace App\Services\OrderPayment;

use App\Contracts\OrderPayment\QrisGatewayInterface;
use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Support\OrderPayment\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private readonly QrisGatewayInterface $qrisGateway,
        private readonly OrderStatusService $orderStatusService,
    ) {}

    /**
     * Memproses checkout multi-tenant secara atomik:
     * 1. Validasi meja, status buka/aktif tenant, dan ketersediaan menu di server.
     * 2. Hitung ulang seluruh harga di server dari database (abaikan nominal dari browser).
     * 3. Buat tepat 1 master order + 1 sub-order per tenant + snapshot order_details.
     * 4. Inisialisasi pembayaran pending (QRIS via gateway sandbox, atau tunai jika memakai idempotency_key).
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     idempotent_replay: bool,
     *     order: array<string, mixed>
     * }
     */
    public function checkout(array $payload): array
    {
        $idMeja = (int) ($payload['id_meja'] ?? 0);
        $metodeBayar = strtolower(trim((string) ($payload['metode_bayar'] ?? '')));
        $rawItems = $payload['items'] ?? [];
        $idempotencyKey = isset($payload['idempotency_key']) && trim((string) $payload['idempotency_key']) !== ''
            ? trim((string) $payload['idempotency_key'])
            : null;

        if ($idMeja <= 0) {
            throw new OrderPaymentException('Meja pemesanan tidak valid.', 'INVALID_MEJA', 422);
        }

        if (! in_array($metodeBayar, [Order::METODE_QRIS, Order::METODE_TUNAI], true)) {
            throw new OrderPaymentException('Metode pembayaran harus berupa qris atau tunai.', 'INVALID_PAYMENT_METHOD', 422);
        }

        $normalizedItems = $this->normalizeItems(is_array($rawItems) ? $rawItems : []);

        try {
            return DB::transaction(function () use ($payload, $idMeja, $metodeBayar, $normalizedItems, $idempotencyKey) {
                if ($idempotencyKey !== null) {
                    $existingPayment = Payment::query()
                        ->where('idempotency_key', $idempotencyKey)
                        ->lockForUpdate()
                        ->first();

                    if ($existingPayment !== null) {
                        return $this->buildReplayResponse($existingPayment, $idMeja, $metodeBayar);
                    }
                }

                $meja = Meja::query()
                    ->where('id_meja', $idMeja)
                    ->lockForUpdate()
                    ->first();

                if (! $meja) {
                    throw new OrderPaymentException('Meja tidak ditemukan.', 'MEJA_NOT_FOUND', 404);
                }

                if ($meja->status === Meja::STATUS_TIDAK_AKTIF) {
                    throw new OrderPaymentException(
                        "Meja {$meja->nomor_meja} sedang tidak aktif dan tidak dapat digunakan untuk pemesanan.",
                        'MEJA_INACTIVE',
                        422
                    );
                }

                $menuIds = array_keys($normalizedItems);
                $menus = Menu::query()
                    ->whereIn('id_menu', $menuIds)
                    ->lockForUpdate()
                    ->with('tenant.user')
                    ->get()
                    ->keyBy('id_menu');

                /** @var array<int, array{tenant: Tenant, subtotal_cents: int, lines: list<array<string, mixed>>}> $groupedByTenant */
                $groupedByTenant = [];
                $masterTotalCents = 0;

                foreach ($normalizedItems as $menuId => $requested) {
                    /** @var Menu|null $menu */
                    $menu = $menus->get($menuId);

                    if (! $menu || ! $menu->is_active || ! $menu->is_tersedia) {
                        $nama = $menu?->nama_menu ?? "#{$menuId}";

                        throw new OrderPaymentException(
                            "Menu {$nama} sedang tidak tersedia atau sudah habis.",
                            'MENU_UNAVAILABLE',
                            422,
                            ['id_menu' => $menuId]
                        );
                    }

                    $tenant = $menu->tenant;
                    if (! $tenant || ! $tenant->is_active || ($tenant->user && ! $tenant->user->is_active)) {
                        throw new OrderPaymentException(
                            'Tenant pemilik menu sedang tidak aktif.',
                            'TENANT_INACTIVE',
                            422,
                            ['id_menu' => $menuId]
                        );
                    }

                    if ($tenant->status_operasional !== Tenant::STATUS_OPERASIONAL_BUKA) {
                        throw new OrderPaymentException(
                            "Tenant {$tenant->nama_tenant} sedang tutup dan tidak menerima pesanan.",
                            'TENANT_CLOSED',
                            422,
                            ['id_tenant' => (int) $tenant->id_tenant]
                        );
                    }

                    $qty = $requested['qty'];
                    $unitPriceCents = Money::toCents((string) $menu->harga);
                    $lineSubtotalCents = $unitPriceCents * $qty;

                    $tenantId = (int) $tenant->id_tenant;
                    if (! isset($groupedByTenant[$tenantId])) {
                        $groupedByTenant[$tenantId] = [
                            'tenant' => $tenant,
                            'subtotal_cents' => 0,
                            'lines' => [],
                        ];
                    }

                    $groupedByTenant[$tenantId]['subtotal_cents'] += $lineSubtotalCents;
                    $groupedByTenant[$tenantId]['lines'][] = [
                        'id_menu' => (int) $menu->id_menu,
                        'nama_menu' => (string) $menu->nama_menu,
                        'harga_satuan' => Money::fromCents($unitPriceCents),
                        'jumlah' => $qty,
                        'subtotal' => Money::fromCents($lineSubtotalCents),
                        'catatan' => $requested['catatan'],
                    ];

                    $masterTotalCents += $lineSubtotalCents;
                }

                ksort($groupedByTenant);

                $kodeOrder = $this->generateUniqueOrderCode();
                $namaPembeli = isset($payload['nama_pembeli']) && trim((string) $payload['nama_pembeli']) !== ''
                    ? mb_substr(trim((string) $payload['nama_pembeli']), 0, 100)
                    : null;
                $nomorHp = isset($payload['nomor_hp_pembeli']) && trim((string) $payload['nomor_hp_pembeli']) !== ''
                    ? mb_substr(trim((string) $payload['nomor_hp_pembeli']), 0, 20)
                    : null;
                $catatanOrder = isset($payload['catatan']) && trim((string) $payload['catatan']) !== ''
                    ? trim((string) $payload['catatan'])
                    : null;

                $order = Order::create([
                    'kode_order' => $kodeOrder,
                    'id_meja' => (int) $meja->id_meja,
                    'nama_pembeli' => $namaPembeli,
                    'nomor_hp_pembeli' => $nomorHp,
                    'metode_pembayaran' => $metodeBayar,
                    'total_harga' => Money::fromCents($masterTotalCents),
                    'status_pembayaran' => Order::STATUS_MENUNGGU_PEMBAYARAN,
                    'waktu_pesan' => now(),
                    'catatan' => $catatanOrder,
                ]);

                $tenantNotes = is_array($payload['catatan_tenant'] ?? null) ? $payload['catatan_tenant'] : [];
                $firstSubOrder = null;

                foreach ($groupedByTenant as $tenantId => $group) {
                    $rawTenantNote = $tenantNotes[$tenantId] ?? $tenantNotes[(string) $tenantId] ?? null;
                    $tenantNote = is_string($rawTenantNote) && trim($rawTenantNote) !== ''
                        ? trim($rawTenantNote)
                        : null;

                    $subOrder = SubOrder::create([
                        'id_order' => (int) $order->id_order,
                        'id_tenant' => $tenantId,
                        'kode_suborder' => "SUB-{$kodeOrder}-T{$tenantId}",
                        'subtotal' => Money::fromCents($group['subtotal_cents']),
                        'status_pembayaran' => SubOrder::STATUS_PEMBAYARAN_MENUNGGU,
                        'status_pesanan' => SubOrder::STATUS_PESANAN_MENUNGGU,
                        'catatan' => $tenantNote,
                    ]);

                    $firstSubOrder ??= $subOrder;

                    foreach ($group['lines'] as $line) {
                        OrderDetail::create([
                            'id_suborder' => (int) $subOrder->id_suborder,
                            'id_menu' => $line['id_menu'],
                            'nama_menu' => $line['nama_menu'],
                            'harga_satuan' => $line['harga_satuan'],
                            'jumlah' => $line['jumlah'],
                            'subtotal' => $line['subtotal'],
                            'catatan' => $line['catatan'],
                        ]);
                    }
                }

                if ($metodeBayar === Order::METODE_QRIS) {
                    $payment = Payment::create([
                        'id_order' => (int) $order->id_order,
                        'id_suborder' => null,
                        'kode_payment' => $this->generateUniquePaymentCode(),
                        'idempotency_key' => $idempotencyKey,
                        'transaction_id' => null,
                        'metode_pembayaran' => Payment::METODE_QRIS,
                        'jumlah_bayar' => Money::fromCents($masterTotalCents),
                        'status_pembayaran' => Payment::STATUS_PENDING,
                    ]);

                    $gatewayResponse = $this->qrisGateway->createTransaction($order, $payment);

                    $payment->update([
                        'transaction_id' => $gatewayResponse['transaction_id'],
                        'payload_transaksi' => $gatewayResponse['raw_payload'],
                    ]);
                } elseif ($idempotencyKey !== null && $firstSubOrder !== null) {
                    // Catat kunci idempotensi pada transaksi tunai pending pertama untuk mencegah duplikasi order saat retry
                    Payment::create([
                        'id_order' => (int) $order->id_order,
                        'id_suborder' => (int) $firstSubOrder->id_suborder,
                        'kode_payment' => $this->generateUniquePaymentCode(),
                        'idempotency_key' => $idempotencyKey,
                        'transaction_id' => null,
                        'metode_pembayaran' => Payment::METODE_TUNAI,
                        'jumlah_bayar' => $firstSubOrder->subtotal,
                        'status_pembayaran' => Payment::STATUS_PENDING,
                        'catatan' => 'Menunggu pembayaran tunai di kasir tenant.',
                    ]);
                }

                return [
                    'idempotent_replay' => false,
                    'order' => $this->orderStatusService->formatOrderContract($order),
                ];
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($idempotencyKey !== null) {
                $existingPayment = Payment::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existingPayment !== null) {
                    return $this->buildReplayResponse($existingPayment, $idMeja, $metodeBayar);
                }
            }

            throw $e;
        }
    }

    /**
     * @param  array<int, mixed>  $rawItems
     * @return array<int, array{qty: int, catatan: string|null}>
     */
    private function normalizeItems(array $rawItems): array
    {
        if ($rawItems === []) {
            throw new OrderPaymentException('Daftar item pesanan tidak boleh kosong.', 'EMPTY_ITEMS', 422);
        }

        $normalized = [];

        foreach ($rawItems as $row) {
            if (! is_array($row)) {
                throw new OrderPaymentException('Format item pesanan tidak valid.', 'INVALID_ITEM_FORMAT', 422);
            }

            $menuId = (int) ($row['id_menu'] ?? 0);
            $qty = (int) ($row['qty'] ?? $row['jumlah'] ?? 0);
            $catatan = isset($row['catatan']) && trim((string) $row['catatan']) !== ''
                ? trim((string) $row['catatan'])
                : null;

            if ($menuId <= 0 || $qty <= 0 || $qty > 99) {
                throw new OrderPaymentException(
                    'Setiap item harus memiliki id_menu valid dan qty antara 1 sampai 99.',
                    'INVALID_ITEM_QTY',
                    422
                );
            }

            if (isset($normalized[$menuId])) {
                $combinedQty = $normalized[$menuId]['qty'] + $qty;
                if ($combinedQty > 99) {
                    throw new OrderPaymentException(
                        'Total kuantitas per menu maksimal 99 porsi.',
                        'INVALID_ITEM_QTY',
                        422
                    );
                }
                $normalized[$menuId]['qty'] = $combinedQty;
                if ($catatan !== null) {
                    $normalized[$menuId]['catatan'] = $catatan;
                }
            } else {
                $normalized[$menuId] = [
                    'qty' => $qty,
                    'catatan' => $catatan,
                ];
            }
        }

        return $normalized;
    }

    /**
     * @return array{idempotent_replay: bool, order: array<string, mixed>}
     */
    private function buildReplayResponse(Payment $existingPayment, int $idMeja, string $metodeBayar): array
    {
        $order = Order::query()
            ->where('id_order', $existingPayment->id_order)
            ->first();

        if (! $order) {
            throw new OrderPaymentException('Order idempotensi tidak ditemukan.', 'ORDER_NOT_FOUND', 404);
        }

        if ((int) $order->id_meja !== $idMeja || $order->metode_pembayaran !== $metodeBayar) {
            throw new OrderPaymentException(
                'Idempotency key sudah digunakan untuk parameter checkout berbeda.',
                'IDEMPOTENCY_CONFLICT',
                409
            );
        }

        return [
            'idempotent_replay' => true,
            'order' => $this->orderStatusService->formatOrderContract($order),
        ];
    }

    private function generateUniqueOrderCode(): string
    {
        do {
            $code = 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Order::where('kode_order', $code)->exists());

        return $code;
    }

    private function generateUniquePaymentCode(): string
    {
        do {
            $code = 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Payment::where('kode_payment', $code)->exists());

        return $code;
    }
}
