<?php

namespace Tests\Feature\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderPayment\CashPaymentService;
use App\Services\OrderPayment\CheckoutService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CashPaymentTest extends TestCase
{
    use DatabaseTransactions;

    private function seedTwoTenantCashOrder(): array
    {
        $meja = Meja::create([
            'nomor_meja' => 'C-'.substr(uniqid(), -6),
            'kapasitas' => 4,
            'status' => Meja::STATUS_TERSEDIA,
        ]);

        $u1 = User::create([
            'username' => 'cash_t1_'.uniqid(),
            'name' => 'Tenant 1',
            'password' => Hash::make('secret123'),
            'role' => 'tenant',
            'is_active' => true,
        ]);
        $t1 = Tenant::create([
            'id_user' => $u1->id_user,
            'nama_tenant' => 'Warung Satu',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active' => true,
        ]);
        $m1 = Menu::create([
            'id_tenant' => $t1->id_tenant,
            'nama_menu' => 'Soto',
            'harga' => '30000.00',
            'is_tersedia' => true,
            'is_active' => true,
        ]);

        $u2 = User::create([
            'username' => 'cash_t2_'.uniqid(),
            'name' => 'Tenant 2',
            'password' => Hash::make('secret123'),
            'role' => 'tenant',
            'is_active' => true,
        ]);
        $t2 = Tenant::create([
            'id_user' => $u2->id_user,
            'nama_tenant' => 'Kedai Dua',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active' => true,
        ]);
        $m2 = Menu::create([
            'id_tenant' => $t2->id_tenant,
            'nama_menu' => 'Es Teh',
            'harga' => '10000.00',
            'is_tersedia' => true,
            'is_active' => true,
        ]);

        /** @var CheckoutService $checkout */
        $checkout = app(CheckoutService::class);
        $res = $checkout->checkout([
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_TUNAI,
            'items' => [
                ['id_menu' => $m1->id_menu, 'qty' => 2], // 60.000
                ['id_menu' => $m2->id_menu, 'qty' => 1], // 10.000
            ],
        ]);

        $order = Order::findOrFail($res['order']['id_order']);
        $sub1 = SubOrder::where('id_order', $order->id_order)->where('id_tenant', $t1->id_tenant)->firstOrFail();
        $sub2 = SubOrder::where('id_order', $order->id_order)->where('id_tenant', $t2->id_tenant)->firstOrFail();

        return [$order, $t1, $sub1, $t2, $sub2];
    }

    #[Test]
    public function konfirmasi_tunai_bertahap_mengubah_status_master_dari_menunggu_ke_sebagian_lalu_sudah_dibayar(): void
    {
        [$order, $t1, $sub1, $t2, $sub2] = $this->seedTwoTenantCashOrder();

        /** @var CashPaymentService $cashService */
        $cashService = app(CashPaymentService::class);

        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $order->status_pembayaran);

        // Tenant 1 konfirmasi sub-order 1
        $res1 = $cashService->confirmSubOrderPayment($sub1->id_suborder, $t1->id_tenant, '60000.00');
        $this->assertFalse($res1['idempotent_replay']);
        $this->assertSame(Order::STATUS_SEBAGIAN_DIBAYAR, $res1['order']['status_pembayaran']);
        $this->assertSame(SubOrder::STATUS_PEMBAYARAN_SUDAH, $sub1->fresh()->status_pembayaran);
        $this->assertSame(SubOrder::STATUS_PESANAN_MENUNGGU, $sub1->fresh()->status_pesanan);
        $this->assertSame(SubOrder::STATUS_PEMBAYARAN_MENUNGGU, $sub2->fresh()->status_pembayaran);

        // Tenant 2 konfirmasi sub-order 2
        $res2 = $cashService->confirmSubOrderPayment($sub2->id_suborder, $t2->id_tenant, '10000.00');
        $this->assertSame(Order::STATUS_SUDAH_DIBAYAR, $res2['order']['status_pembayaran']);
        $this->assertSame(2, Payment::where('id_order', $order->id_order)->where('status_pembayaran', Payment::STATUS_BERHASIL)->count());
    }

    #[Test]
    public function konfirmasi_tunai_menolak_lintas_tenant_nominal_salah_dan_konfirmasi_ganda(): void
    {
        [$order, $t1, $sub1, $t2] = $this->seedTwoTenantCashOrder();

        /** @var CashPaymentService $cashService */
        $cashService = app(CashPaymentService::class);

        // Tenant 2 tidak boleh mengonfirmasi sub-order Tenant 1
        try {
            $cashService->confirmSubOrderPayment($sub1->id_suborder, $t2->id_tenant, '60000.00');
            $this->fail('Seharusnya menolak konfirmasi lintas tenant.');
        } catch (OrderPaymentException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        // Nominal tidak cocok ditolak
        try {
            $cashService->confirmSubOrderPayment($sub1->id_suborder, $t1->id_tenant, '50000.00');
            $this->fail('Seharusnya menolak nominal tidak sesuai.');
        } catch (OrderPaymentException $e) {
            $this->assertSame('AMOUNT_MISMATCH', $e->getErrorCode());
        }

        // Konfirmasi sah pertama
        $cashService->confirmSubOrderPayment($sub1->id_suborder, $t1->id_tenant, '60000.00');

        // Konfirmasi ulang tanpa idempotency key ditolak (409)
        try {
            $cashService->confirmSubOrderPayment($sub1->id_suborder, $t1->id_tenant, '60000.00');
            $this->fail('Seharusnya menolak konfirmasi ganda.');
        } catch (OrderPaymentException $e) {
            $this->assertSame(409, $e->getStatusCode());
            $this->assertSame('ALREADY_PAID', $e->getErrorCode());
        }
    }
}
