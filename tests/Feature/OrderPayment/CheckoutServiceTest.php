<?php

namespace Tests\Feature\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderPayment\CheckoutService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use DatabaseTransactions;

    private function createTenantWithMenu(string $statusOperasional = Tenant::STATUS_OPERASIONAL_BUKA, bool $tenantActive = true, string $harga = '25000.00', bool $menuTersedia = true, bool $menuActive = true): array
    {
        $user = User::create([
            'username' => 'tenant_'.uniqid(),
            'name' => 'Pemilik Tenant',
            'password' => Hash::make('secret123'),
            'role' => 'tenant',
            'is_active' => true,
        ]);

        $tenant = Tenant::create([
            'id_user' => $user->id_user,
            'nama_tenant' => 'Kedai '.uniqid(),
            'status_operasional' => $statusOperasional,
            'is_active' => $tenantActive,
        ]);

        $menu = Menu::create([
            'id_tenant' => $tenant->id_tenant,
            'nama_menu' => 'Menu '.uniqid(),
            'kategori' => 'makanan',
            'harga' => $harga,
            'is_tersedia' => $menuTersedia,
            'is_active' => $menuActive,
        ]);

        return [$tenant, $menu];
    }

    private function createMeja(string $status = Meja::STATUS_TERSEDIA): Meja
    {
        return Meja::create([
            'nomor_meja' => 'T-'.substr(uniqid(), -6),
            'kapasitas' => 4,
            'status' => $status,
        ]);
    }

    #[Test]
    public function multi_tenant_checkout_membuat_satu_master_order_dan_sub_order_per_tenant_dengan_snapshot_harga(): void
    {
        $meja = $this->createMeja();
        [$tenant1, $menu1] = $this->createTenantWithMenu(harga: '35000.00');
        [$tenant2, $menu2] = $this->createTenantWithMenu(harga: '18500.00');

        /** @var CheckoutService $service */
        $service = app(CheckoutService::class);

        $result = $service->checkout([
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_TUNAI,
            'nama_pembeli' => 'Budi Santoso',
            'items' => [
                ['id_menu' => $menu1->id_menu, 'qty' => 2, 'catatan' => 'Pedas'],
                ['id_menu' => $menu2->id_menu, 'qty' => 3, 'catatan' => 'Es sedikit'],
            ],
        ]);

        $this->assertFalse($result['idempotent_replay']);
        $orderData = $result['order'];
        $this->assertSame('125500.00', $orderData['total_harga']);
        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $orderData['status_pembayaran']);
        $this->assertCount(2, $orderData['sub_orders']);

        $order = Order::findOrFail($orderData['id_order']);
        $this->assertSame('125500.00', (string) $order->total_harga);

        $sub1 = SubOrder::where('id_order', $order->id_order)->where('id_tenant', $tenant1->id_tenant)->firstOrFail();
        $sub2 = SubOrder::where('id_order', $order->id_order)->where('id_tenant', $tenant2->id_tenant)->firstOrFail();

        $this->assertSame('70000.00', (string) $sub1->subtotal);
        $this->assertSame('55500.00', (string) $sub2->subtotal);

        // Ubah harga menu di master setelah checkout — snapshot order_details wajib tetap
        $menu1->update(['harga' => '99000.00']);
        $detail1 = OrderDetail::where('id_suborder', $sub1->id_suborder)->firstOrFail();
        $this->assertSame('35000.00', (string) $detail1->harga_satuan);
        $this->assertSame('70000.00', (string) $detail1->subtotal);
        $this->assertSame('Pedas', $detail1->catatan);
    }

    #[Test]
    public function checkout_menolak_meja_tidak_aktif_tenant_tutup_atau_menu_habis(): void
    {
        /** @var CheckoutService $service */
        $service = app(CheckoutService::class);

        $mejaNonaktif = $this->createMeja(Meja::STATUS_TIDAK_AKTIF);
        [, $menuAktif] = $this->createTenantWithMenu();

        try {
            $service->checkout([
                'id_meja' => $mejaNonaktif->id_meja,
                'metode_bayar' => Order::METODE_TUNAI,
                'items' => [['id_menu' => $menuAktif->id_menu, 'qty' => 1]],
            ]);
            $this->fail('Seharusnya menolak meja tidak aktif.');
        } catch (OrderPaymentException $e) {
            $this->assertSame('MEJA_INACTIVE', $e->getErrorCode());
        }

        $mejaAktif = $this->createMeja();
        [, $menuTenantTutup] = $this->createTenantWithMenu(statusOperasional: Tenant::STATUS_OPERASIONAL_TUTUP);

        try {
            $service->checkout([
                'id_meja' => $mejaAktif->id_meja,
                'metode_bayar' => Order::METODE_TUNAI,
                'items' => [['id_menu' => $menuTenantTutup->id_menu, 'qty' => 1]],
            ]);
            $this->fail('Seharusnya menolak tenant tutup.');
        } catch (OrderPaymentException $e) {
            $this->assertSame('TENANT_CLOSED', $e->getErrorCode());
        }

        [, $menuHabis] = $this->createTenantWithMenu(menuTersedia: false);

        try {
            $service->checkout([
                'id_meja' => $mejaAktif->id_meja,
                'metode_bayar' => Order::METODE_TUNAI,
                'items' => [['id_menu' => $menuHabis->id_menu, 'qty' => 1]],
            ]);
            $this->fail('Seharusnya menolak menu habis.');
        } catch (OrderPaymentException $e) {
            $this->assertSame('MENU_UNAVAILABLE', $e->getErrorCode());
        }
    }

    #[Test]
    public function checkout_berulang_dengan_idempotency_key_sama_tidak_membuat_order_ganda(): void
    {
        $meja = $this->createMeja();
        [, $menu] = $this->createTenantWithMenu(harga: '20000.00');

        /** @var CheckoutService $service */
        $service = app(CheckoutService::class);
        $key = 'idem-checkout-'.uniqid();

        $first = $service->checkout([
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_TUNAI,
            'idempotency_key' => $key,
            'items' => [['id_menu' => $menu->id_menu, 'qty' => 2]],
        ]);

        $second = $service->checkout([
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_TUNAI,
            'idempotency_key' => $key,
            'items' => [['id_menu' => $menu->id_menu, 'qty' => 2]],
        ]);

        $this->assertFalse($first['idempotent_replay']);
        $this->assertTrue($second['idempotent_replay']);
        $this->assertSame($first['order']['id_order'], $second['order']['id_order']);
        $this->assertSame(1, Order::where('kode_order', $first['order']['kode_order'])->count());
    }
}
