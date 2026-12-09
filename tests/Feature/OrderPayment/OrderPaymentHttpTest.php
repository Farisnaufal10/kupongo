<?php

namespace Tests\Feature\OrderPayment;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderPaymentHttpTest extends TestCase
{
    use DatabaseTransactions;

    private function setupFixture(): array
    {
        $meja = Meja::create([
            'nomor_meja' => 'H-'.substr(uniqid(), -6),
            'kapasitas' => 4,
            'status' => Meja::STATUS_TERSEDIA,
        ]);

        $u1 = User::create([
            'username' => 'http_t1_'.uniqid(),
            'name' => 'Tenant 1',
            'password' => Hash::make('secret123'),
            'role' => 'tenant',
            'is_active' => true,
        ]);
        $t1 = Tenant::create([
            'id_user' => $u1->id_user,
            'nama_tenant' => 'Tenant HTTP 1',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active' => true,
        ]);
        $m1 = Menu::create([
            'id_tenant' => $t1->id_tenant,
            'nama_menu' => 'Ayam Bakar',
            'harga' => '28000.00',
            'is_tersedia' => true,
            'is_active' => true,
        ]);

        $u2 = User::create([
            'username' => 'http_t2_'.uniqid(),
            'name' => 'Tenant 2',
            'password' => Hash::make('secret123'),
            'role' => 'tenant',
            'is_active' => true,
        ]);
        $t2 = Tenant::create([
            'id_user' => $u2->id_user,
            'nama_tenant' => 'Tenant HTTP 2',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active' => true,
        ]);

        return [$meja, $u1, $t1, $m1, $u2, $t2];
    }

    #[Test]
    public function endpoint_checkout_mengabaikan_harga_browser_dan_status_order_dapat_diakses(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        $response = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_TUNAI,
            'nama_pembeli' => 'Siti Aminah',
            'items' => [
                [
                    'id_menu' => $m1->id_menu,
                    'qty' => 2,
                    'harga' => 1, // manipulasi harga dari browser harus diabaikan
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.total_harga', '56000.00')
            ->assertJsonPath('data.status_pembayaran', Order::STATUS_MENUNGGU_PEMBAYARAN);

        $kodeOrder = $response->json('data.kode_order');

        $this->getJson(route('order-payment.orders.show', ['kodeOrder' => $kodeOrder]))
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.kode_order', $kodeOrder);
    }

    #[Test]
    public function endpoint_konfirmasi_tunai_tenant_terproteksi_otorisasi_lintas_tenant(): void
    {
        [$meja, $u1, , $m1, $u2] = $this->setupFixture();

        $checkoutRes = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_TUNAI,
            'items' => [['id_menu' => $m1->id_menu, 'qty' => 1]],
        ])->assertStatus(201);

        $subOrderId = $checkoutRes->json('data.sub_orders.0.id_suborder');

        // Tamu ditolak
        $this->postJson(route('order-payment.tenant.sub-orders.confirm-cash', ['subOrder' => $subOrderId]))
            ->assertStatus(401);

        // Tenant lain ditolak 403
        $this->actingAs($u2)
            ->postJson(route('order-payment.tenant.sub-orders.confirm-cash', ['subOrder' => $subOrderId]))
            ->assertStatus(403);

        // Tenant pemilik berhasil konfirmasi
        $this->actingAs($u1)
            ->postJson(route('order-payment.tenant.sub-orders.confirm-cash', ['subOrder' => $subOrderId]), [
                'jumlah_bayar' => '28000.00',
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.status_pembayaran', Order::STATUS_SUDAH_DIBAYAR);
    }

    #[Test]
    public function webhook_qris_memverifikasi_signature_tanpa_csrf_dan_memproses_pelunasan(): void
    {
        config(['qris.webhook_secret' => 'sandbox-secret-test']);

        [$meja, , , $m1] = $this->setupFixture();

        $checkoutRes = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_QRIS,
            'items' => [['id_menu' => $m1->id_menu, 'qty' => 2]],
        ])->assertStatus(201);

        $txId = $checkoutRes->json('data.qris.transaction_id');
        $kodeOrder = $checkoutRes->json('data.kode_order');

        // Tanpa signature ditolak 401
        $this->postJson(route('order-payment.webhooks.qris'), [
            'transaction_id' => $txId,
            'status' => 'berhasil',
            'amount' => '56000.00',
        ])->assertStatus(401);

        // Signature valid (HMAC-SHA256 atas raw body) diterima
        $payload = json_encode([
            'transaction_id' => $txId,
            'status' => 'berhasil',
            'amount' => '56000.00',
        ], JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $payload, 'sandbox-secret-test');

        $this->call(
            'POST',
            route('order-payment.webhooks.qris'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_QRIS_SIGNATURE' => $sig,
            ],
            $payload
        )->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.status_pembayaran', Order::STATUS_SUDAH_DIBAYAR);

        $this->assertSame(
            Payment::STATUS_BERHASIL,
            Payment::where('transaction_id', $txId)->value('status_pembayaran')
        );
        $this->assertSame(
            SubOrder::STATUS_PEMBAYARAN_SUDAH,
            SubOrder::whereHas('order', fn ($q) => $q->where('kode_order', $kodeOrder))->value('status_pembayaran')
        );
    }

    #[Test]
    public function alur_web_ui_checkout_pembeli_dan_konfirmasi_tunai_tenant_berjalan_end_to_end(): void
    {
        [$meja, $u1, , $m1] = $this->setupFixture();

        // Pembeli scan meja -> isi identitas -> tambah ke keranjang -> checkout via web UI
        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Dewi Lestari'])
            ->assertRedirect(route('pembeli.index'));

        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->get(route('pembeli.keranjang'))
            ->assertOk()
            ->assertSee('Buat Pesanan');

        $checkoutResponse = $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_TUNAI,
            'catatan' => 'Jangan terlalu pedas',
        ]);

        $order = Order::latest('id_order')->firstOrFail();
        $checkoutResponse->assertRedirect(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]));

        $this->get(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]))
            ->assertOk()
            ->assertSee($order->kode_order)
            ->assertSee('Menunggu Pembayaran');

        // Tenant lihat antrean pesanan dan konfirmasi tunai via tombol web UI
        $subOrder = SubOrder::where('id_order', $order->id_order)->firstOrFail();

        $this->actingAs($u1)
            ->get(route('tenant.pesanan'))
            ->assertOk()
            ->assertSee($subOrder->kode_suborder)
            ->assertSee('Konfirmasi Pembayaran Tunai');

        $this->actingAs($u1)
            ->post(route('order-payment.tenant.web.confirm-cash', ['subOrder' => $subOrder->id_suborder]))
            ->assertRedirect(route('tenant.pesanan'));

        $this->assertSame(Order::STATUS_SUDAH_DIBAYAR, $order->fresh()->status_pembayaran);

        // Tenant memproses status dapur -> selesai, lalu muncul di riwayat transaksi
        $this->actingAs($u1)
            ->patch(route('order-payment.tenant.web.update-status', ['subOrder' => $subOrder->id_suborder]), [
                'status_pesanan' => SubOrder::STATUS_PESANAN_DIPROSES,
            ])
            ->assertRedirect(route('tenant.pesanan'));

        $this->actingAs($u1)
            ->get(route('tenant.riwayat'))
            ->assertOk()
            ->assertSee($subOrder->kode_suborder);
    }
}
