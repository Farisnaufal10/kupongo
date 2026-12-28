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
            ->assertSee('Konfirmasi Pembayaran Tunai')
            ->assertSee('cash-confirm-modal')
            ->assertSee('Ya, Pembayaran Diterima')
            ->assertDontSee('return confirm(', false);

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

    #[Test]
    public function halaman_status_pesanan_qris_dan_tunai_berhasil_dirender(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        // 1. Metode QRIS (menunggu_pembayaran) -> harus HTTP 200 & menampilkan QR SVG
        $qrisCheckout = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_QRIS,
            'nama_pembeli' => 'Raka QRIS',
            'items' => [['id_menu' => $m1->id_menu, 'qty' => 1]],
        ])->assertStatus(201);

        $qrisKode = $qrisCheckout->json('data.kode_order');
        $qrisTxId = $qrisCheckout->json('data.qris.transaction_id');

        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Raka QRIS'])
            ->assertRedirect(route('pembeli.index'));

        $this->withSession(['kupongo.pembeli_order_codes' => [$qrisKode]])
            ->get(route('order-payment.web.order-status', ['kodeOrder' => $qrisKode]))
            ->assertOk()
            ->assertSee($qrisKode)
            ->assertSee('Pembayaran QRIS Sandbox')
            ->assertSee('<svg', false)
            ->assertSee($qrisTxId);

        // 2. Metode Tunai -> harus HTTP 200 & tidak merender panel/SVG QRIS
        $tunaiCheckout = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_TUNAI,
            'nama_pembeli' => 'Dina Tunai',
            'items' => [['id_menu' => $m1->id_menu, 'qty' => 1]],
        ])->assertStatus(201);

        $tunaiKode = $tunaiCheckout->json('data.kode_order');

        $this->withSession(['kupongo.pembeli_order_codes' => [$qrisKode, $tunaiKode]])
            ->get(route('order-payment.web.order-status', ['kodeOrder' => $tunaiKode]))
            ->assertOk()
            ->assertSee($tunaiKode)
            ->assertSee('Instruksi Pembayaran Tunai')
            ->assertDontSee('Pembayaran QRIS Sandbox');
    }

    #[Test]
    public function web_checkout_mencatat_semua_kode_order_di_session_tanpa_duplikasi_dan_tampil_di_pesanan(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Fajar Session'])
            ->assertRedirect(route('pembeli.index'));

        // 1. Checkout pertama -> menyimpan kode order pertama
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_TUNAI,
            'idempotency_key' => 'idem-session-key-1',
        ])->assertRedirect();

        $order1 = Order::latest('id_order')->firstOrFail();
        $this->assertSame($order1->kode_order, session('last_kode_order'));
        $this->assertSame([$order1->kode_order], session('kupongo.pembeli_order_codes'));

        // 2. Checkout ulang dengan idempotency key yang sama -> tidak boleh duplikat
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_TUNAI,
            'idempotency_key' => 'idem-session-key-1',
        ])->assertRedirect(route('order-payment.web.order-status', ['kodeOrder' => $order1->kode_order]));

        $this->assertSame($order1->kode_order, session('last_kode_order'));
        $this->assertSame([$order1->kode_order], session('kupongo.pembeli_order_codes'));

        // 3. Checkout kedua berurutan tanpa membuka /pesanan -> tetap mempertahankan order1 + menambah order2
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_QRIS,
            'idempotency_key' => 'idem-session-key-2',
        ])->assertRedirect();

        $order2 = Order::latest('id_order')->firstOrFail();
        $this->assertNotSame($order1->kode_order, $order2->kode_order);
        $this->assertSame($order2->kode_order, session('last_kode_order'));
        $this->assertSame([$order1->kode_order, $order2->kode_order], session('kupongo.pembeli_order_codes'));

        // 4. Checkout gagal (menu habis saat submit) -> tidak menambahkan kode order ke session
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $m1->update(['is_tersedia' => false]);

        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_TUNAI,
            'idempotency_key' => 'idem-session-key-fail',
        ])->assertRedirect(route('pembeli.keranjang'))
            ->assertSessionHas('error');

        $this->assertSame($order2->kode_order, session('last_kode_order'));
        $this->assertSame([$order1->kode_order, $order2->kode_order], session('kupongo.pembeli_order_codes'));

        // Checkout gagal karena keranjang kosong juga tidak mengubah session
        app(\App\Services\Pembeli\CartService::class)->kosongkan();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_TUNAI,
        ])->assertRedirect(route('pembeli.keranjang'))
            ->assertSessionHas('error');

        $this->assertSame([$order1->kode_order, $order2->kode_order], session('kupongo.pembeli_order_codes'));

        // 5. Halaman Pesanan Aktif dan Riwayat Pesanan membaca kedua kode order dari session
        $order1->update(['status_pembayaran' => Order::STATUS_SUDAH_DIBAYAR]);
        SubOrder::where('id_order', $order1->id_order)->update([
            'status_pembayaran' => SubOrder::STATUS_PEMBAYARAN_SUDAH,
            'status_pesanan' => SubOrder::STATUS_PESANAN_SELESAI,
        ]);

        $this->get(route('pembeli.pesanan'))
            ->assertOk()
            ->assertSee($order2->kode_order)
            ->assertDontSee($order1->kode_order);

        $this->get(route('pembeli.pesanan.riwayat'))
            ->assertOk()
            ->assertSee($order1->kode_order)
            ->assertDontSee($order2->kode_order);
    }

    #[Test]
    public function pembeli_a_tidak_bisa_mengakses_atau_memodifikasi_order_pembeli_b(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        // Buat order QRIS milik Pembeli B dengan transaksi gagal (supaya retry valid bila tidak diproteksi)
        $orderBRes = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_QRIS,
            'nama_pembeli' => 'Pembeli B Rahasia',
            'nomor_hp_pembeli' => '081299990000',
            'items' => [['id_menu' => $m1->id_menu, 'qty' => 1]],
        ])->assertStatus(201);

        $kodeOrderB = $orderBRes->json('data.kode_order');
        $orderB = Order::where('kode_order', $kodeOrderB)->firstOrFail();

        // Simulasikan pembayaran B gagal agar retry benar-benar akan membuat payment baru bila lolos otorisasi
        Payment::where('id_order', $orderB->id_order)->update([
            'status_pembayaran' => Payment::STATUS_GAGAL,
        ]);
        $initialPaymentCountB = Payment::where('id_order', $orderB->id_order)->count();

        // Pembeli A masuk dengan konteks meja & nama yang SAMA (untuk membuktikan cek bukan berdasarkan meja+nama)
        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Pembeli B Rahasia'])
            ->assertRedirect(route('pembeli.index'));

        // 1. Pembeli A tidak bisa melihat detail order B
        $this->get(route('order-payment.web.order-status', ['kodeOrder' => $kodeOrderB]))
            ->assertRedirect(route('pembeli.pesanan'))
            ->assertSessionHas('error')
            ->assertDontSee('081299990000');

        // 2. Pembeli A tidak bisa simulasi QRIS pada order B
        $this->post(route('order-payment.web.qris-simulate', ['kodeOrder' => $kodeOrderB]))
            ->assertForbidden();

        // 3. Pembeli A tidak bisa retry QRIS pada order B
        $this->post(route('order-payment.web.qris-retry', ['kodeOrder' => $kodeOrderB]))
            ->assertForbidden();

        // 4 & 5. Status pembayaran order B dan jumlah record payment tidak berubah
        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $orderB->fresh()->status_pembayaran);
        $this->assertSame($initialPaymentCountB, Payment::where('id_order', $orderB->id_order)->count());
    }

    #[Test]
    public function akses_detail_status_dan_aksi_qris_tanpa_session_pembeli_diarahkan_ke_scan_qr(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        $orderRes = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_QRIS,
            'items' => [['id_menu' => $m1->id_menu, 'qty' => 1]],
        ])->assertStatus(201);

        $kodeOrder = $orderRes->json('data.kode_order');

        // Tanpa session pembeli -> langsung single redirect ke scan-qr (bukan double redirect)
        $this->get(route('order-payment.web.order-status', ['kodeOrder' => $kodeOrder]))
            ->assertRedirect(route('pembeli.scan-info'));

        $this->post(route('order-payment.web.qris-simulate', ['kodeOrder' => $kodeOrder]))
            ->assertRedirect(route('pembeli.scan-info'));

        $this->post(route('order-payment.web.qris-retry', ['kodeOrder' => $kodeOrder]))
            ->assertRedirect(route('pembeli.scan-info'));

        // Kode order tidak ditemukan tanpa session juga langsung ke scan-qr
        $this->get(route('order-payment.web.order-status', ['kodeOrder' => 'ORD-TIDAK-ADA']))
            ->assertRedirect(route('pembeli.scan-info'));
    }

    #[Test]
    public function simulasi_qris_nonaktif_secara_default_meskipun_driver_fake(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Gita Default'])
            ->assertRedirect(route('pembeli.index'));

        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_QRIS,
        ])->assertRedirect();

        $order = Order::latest('id_order')->firstOrFail();

        $this->assertFalse(config('qris.simulation_enabled'));
        config(['qris.driver' => 'fake']);

        $this->get(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]))
            ->assertOk()
            ->assertSee($order->kode_order)
            ->assertDontSee('Simulasikan Pembayaran QRIS Berhasil');

        $this->post(route('order-payment.web.qris-simulate', ['kodeOrder' => $order->kode_order]))
            ->assertForbidden();

        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $order->fresh()->status_pembayaran);
    }

    #[Test]
    public function simulasi_qris_aktif_saat_driver_fake_dan_simulation_enabled_true_termasuk_di_production(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Gita Simulasi'])
            ->assertRedirect(route('pembeli.index'));

        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_QRIS,
        ])->assertRedirect();

        $order = Order::latest('id_order')->firstOrFail();

        config([
            'qris.driver' => 'fake',
            'qris.simulation_enabled' => true,
        ]);
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->get(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]))
                ->assertOk()
                ->assertSee($order->kode_order)
                ->assertSee('Simulasikan Pembayaran QRIS Berhasil');

            $this->post(route('order-payment.web.qris-simulate', ['kodeOrder' => $order->kode_order]), [
                '_token' => session()->token(),
            ])->assertRedirect(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]));

            $this->assertSame(Order::STATUS_SUDAH_DIBAYAR, $order->fresh()->status_pembayaran);
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    #[Test]
    public function simulasi_qris_nonaktif_jika_driver_bukan_fake_meskipun_simulation_enabled_true(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Gita NonFake'])
            ->assertRedirect(route('pembeli.index'));

        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_QRIS,
        ])->assertRedirect();

        $order = Order::latest('id_order')->firstOrFail();

        config([
            'qris.driver' => 'midtrans',
            'qris.simulation_enabled' => true,
        ]);

        $this->get(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]))
            ->assertOk()
            ->assertSee($order->kode_order)
            ->assertDontSee('Simulasikan Pembayaran QRIS Berhasil');

        $this->post(route('order-payment.web.qris-simulate', ['kodeOrder' => $order->kode_order]))
            ->assertForbidden();

        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $order->fresh()->status_pembayaran);
    }

    #[Test]
    public function endpoint_status_json_terproteksi_session_dan_tidak_membocorkan_data_sensitif(): void
    {
        [$meja, , , $m1] = $this->setupFixture();

        // Buat order QRIS milik Pembeli B dengan data sensitif
        $orderBRes = $this->postJson(route('order-payment.checkout'), [
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_QRIS,
            'nama_pembeli' => 'Pembeli B Sensitif',
            'nomor_hp_pembeli' => '081277778888',
            'items' => [['id_menu' => $m1->id_menu, 'qty' => 1]],
        ])->assertStatus(201);

        $kodeOrderB = $orderBRes->json('data.kode_order');

        // 1. Tanpa session pembeli -> ditolak (403 JSON / redirect)
        $this->getJson(route('order-payment.web.order-status-json', ['kodeOrder' => $kodeOrderB]))
            ->assertStatus(403)
            ->assertJsonPath('ok', false);

        // 2. Pembeli A (session valid, bukan pemilik order B) -> 403
        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Pembeli A'])->assertRedirect(route('pembeli.index'));

        $this->getJson(route('order-payment.web.order-status-json', ['kodeOrder' => $kodeOrderB]))
            ->assertStatus(403)
            ->assertJsonPath('ok', false)
            ->assertDontSee('081277778888');

        // 3. Pemilik order B dapat mengakses status JSON tanpa data sensitif
        $res = $this->withSession(['kupongo.pembeli_order_codes' => [$kodeOrderB]])
            ->getJson(route('order-payment.web.order-status-json', ['kodeOrder' => $kodeOrderB]));

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status_pembayaran', Order::STATUS_MENUNGGU_PEMBAYARAN)
            ->assertJsonPath('is_terminal', false)
            ->assertJsonStructure([
                'ok',
                'status_pembayaran',
                'is_terminal',
                'sub_orders' => [
                    ['kode_suborder', 'status_pembayaran', 'status_pesanan', 'waktu_selesai'],
                ],
            ])
            ->assertJsonMissingPath('nomor_hp_pembeli')
            ->assertJsonMissingPath('qr_string')
            ->assertJsonMissingPath('nama_pembeli')
            ->assertDontSee('081277778888')
            ->assertDontSee('KUPONGO-QRIS-SANDBOX');
    }

    #[Test]
    public function endpoint_status_json_mencerminkan_update_multi_tenant_tanpa_mengubah_pembayaran(): void
    {
        [$meja, $u1, , $m1, $u2, $t2] = $this->setupFixture();

        $m2 = Menu::create([
            'id_tenant' => $t2->id_tenant,
            'nama_menu' => 'Es Teh Manis',
            'harga' => '8000.00',
            'is_tersedia' => true,
            'is_active' => true,
        ]);

        // Pembeli masuk & checkout Tunai 2 tenant
        $token = app(\App\Services\MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]))->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Hani Polling'])->assertRedirect(route('pembeli.index'));

        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m1->id_menu])->assertOk();
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $m2->id_menu])->assertOk();
        $this->post(route('order-payment.web.checkout'), [
            'metode_bayar' => Order::METODE_TUNAI,
        ])->assertRedirect();

        $order = Order::latest('id_order')->firstOrFail();
        $sub1 = SubOrder::where('id_order', $order->id_order)->where('id_tenant', $m1->id_tenant)->firstOrFail();
        $sub2 = SubOrder::where('id_order', $order->id_order)->where('id_tenant', $t2->id_tenant)->firstOrFail();

        // Verifikasi halaman HTML memuat atribut polling & selector DOM yang dipakai JS
        $this->get(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]))
            ->assertOk()
            ->assertSee('id="order-status-page"', false)
            ->assertSee('data-order-status-url="' . route('order-payment.web.order-status-json', ['kodeOrder' => $order->kode_order]) . '"', false)
            ->assertSee('data-order-terminal="0"', false)
            ->assertSee('data-master-status-badge', false)
            ->assertSee('data-tunai-panel', false)
            ->assertSee('data-suborder-kode="' . $sub1->kode_suborder . '"', false)
            ->assertSee('data-suborder-kode="' . $sub2->kode_suborder . '"', false)
            ->assertSee('data-sub-pay-badge', false)
            ->assertSee('data-sub-kitchen-badge', false);

        // Tenant 1 konfirmasi tunai & mulai proses -> master sebagian_dibayar, Tenant 2 tetap menunggu
        $this->actingAs($u1)
            ->post(route('order-payment.tenant.web.confirm-cash', ['subOrder' => $sub1->id_suborder]))
            ->assertRedirect(route('tenant.pesanan'));
        $this->actingAs($u1)
            ->patch(route('order-payment.tenant.web.update-status', ['subOrder' => $sub1->id_suborder]), [
                'status_pesanan' => SubOrder::STATUS_PESANAN_DIPROSES,
            ])
            ->assertRedirect(route('tenant.pesanan'));

        $paymentCountBefore = Payment::where('id_order', $order->id_order)->count();

        $midRes = $this->withSession([
            'kupongo.pembeli_order_codes' => [$order->kode_order],
            'last_kode_order' => $order->kode_order,
        ])->getJson(route('order-payment.web.order-status-json', ['kodeOrder' => $order->kode_order]));

        $midRes->assertOk()
            ->assertJsonPath('status_pembayaran', Order::STATUS_SEBAGIAN_DIBAYAR)
            ->assertJsonPath('is_terminal', false);

        $subsMid = collect($midRes->json('sub_orders'))->keyBy('kode_suborder');
        $this->assertSame(SubOrder::STATUS_PEMBAYARAN_SUDAH, $subsMid[$sub1->kode_suborder]['status_pembayaran']);
        $this->assertSame(SubOrder::STATUS_PESANAN_DIPROSES, $subsMid[$sub1->kode_suborder]['status_pesanan']);
        $this->assertSame(SubOrder::STATUS_PEMBAYARAN_MENUNGGU, $subsMid[$sub2->kode_suborder]['status_pembayaran']);
        $this->assertSame(SubOrder::STATUS_PESANAN_MENUNGGU, $subsMid[$sub2->kode_suborder]['status_pesanan']);

        // Polling tidak boleh mengubah record payment
        $this->assertSame($paymentCountBefore, Payment::where('id_order', $order->id_order)->count());

        // Kedua tenant menyelesaikan pesanan -> is_terminal = true
        $this->actingAs($u1)
            ->patch(route('order-payment.tenant.web.update-status', ['subOrder' => $sub1->id_suborder]), [
                'status_pesanan' => SubOrder::STATUS_PESANAN_SIAP,
            ]);
        $this->actingAs($u1)
            ->patch(route('order-payment.tenant.web.update-status', ['subOrder' => $sub1->id_suborder]), [
                'status_pesanan' => SubOrder::STATUS_PESANAN_SELESAI,
            ]);

        $this->actingAs($u2)
            ->post(route('order-payment.tenant.web.confirm-cash', ['subOrder' => $sub2->id_suborder]));
        $this->actingAs($u2)
            ->patch(route('order-payment.tenant.web.update-status', ['subOrder' => $sub2->id_suborder]), [
                'status_pesanan' => SubOrder::STATUS_PESANAN_DIPROSES,
            ]);
        $this->actingAs($u2)
            ->patch(route('order-payment.tenant.web.update-status', ['subOrder' => $sub2->id_suborder]), [
                'status_pesanan' => SubOrder::STATUS_PESANAN_SIAP,
            ]);
        $this->actingAs($u2)
            ->patch(route('order-payment.tenant.web.update-status', ['subOrder' => $sub2->id_suborder]), [
                'status_pesanan' => SubOrder::STATUS_PESANAN_SELESAI,
            ]);

        $finalRes = $this->withSession([
            'kupongo.pembeli_order_codes' => [$order->kode_order],
            'last_kode_order' => $order->kode_order,
        ])->getJson(route('order-payment.web.order-status-json', ['kodeOrder' => $order->kode_order]));

        $finalRes->assertOk()
            ->assertJsonPath('status_pembayaran', Order::STATUS_SUDAH_DIBAYAR)
            ->assertJsonPath('is_terminal', true);

        $subsFinal = collect($finalRes->json('sub_orders'))->keyBy('kode_suborder');
        $this->assertNotNull($subsFinal[$sub1->kode_suborder]['waktu_selesai']);
        $this->assertNotNull($subsFinal[$sub2->kode_suborder]['waktu_selesai']);
    }
}
