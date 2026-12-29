<?php

namespace Tests\Feature\Pembeli;

use App\Http\Controllers\Pembeli\PesananController;
use App\Models\Meja;
use App\Models\Order;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MejaQrService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PesananPembeliTest extends TestCase
{
    use DatabaseTransactions;

    private Meja $meja;

    protected function setUp(): void
    {
        parent::setUp();
        $this->meja = $this->masukSebagaiPembeli('Arga Test');
    }

    private function masukSebagaiPembeli(string $namaPembeli): Meja
    {
        $meja = Meja::create([
            'nomor_meja' => 'M-' . strtoupper(substr(uniqid(), -6)),
            'kapasitas' => 4,
            'status' => Meja::STATUS_AKTIF,
        ]);

        $token = app(MejaQrService::class)->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]));
        $this->post(route('pembeli.identitas.store'), [
            'nama_pembeli' => $namaPembeli,
        ]);

        return $meja;
    }

    private function buatTenant(string $nama): Tenant
    {
        $user = User::create([
            'username' => 'tenant_' . uniqid(),
            'name' => $nama,
            'password' => bcrypt('password'),
            'role' => 'tenant',
            'is_active' => true,
        ]);

        return Tenant::create([
            'id_user' => $user->id_user,
            'nama_tenant' => $nama,
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active' => true,
        ]);
    }

    private function buatOrder(
        Meja $meja,
        string $statusPembayaran,
        string $metode = Order::METODE_QRIS,
        float $total = 50000,
        string $namaPembeli = 'Arga Test'
    ): Order {
        $kode = 'ORD-TEST-' . strtoupper(substr(uniqid(), -8));

        return Order::create([
            'kode_order' => $kode,
            'id_meja' => $meja->id_meja,
            'nama_pembeli' => $namaPembeli,
            'metode_pembayaran' => $metode,
            'total_harga' => $total,
            'status_pembayaran' => $statusPembayaran,
            'waktu_pesan' => now(),
        ]);
    }

    private function buatSubOrder(
        Order $order,
        Tenant $tenant,
        string $statusPembayaran,
        string $statusPesanan,
        float $subtotal = 25000
    ): SubOrder {
        return SubOrder::create([
            'id_order' => $order->id_order,
            'id_tenant' => $tenant->id_tenant,
            'kode_suborder' => 'SUB-' . $order->kode_order . '-T' . $tenant->id_tenant,
            'subtotal' => $subtotal,
            'status_pembayaran' => $statusPembayaran,
            'status_pesanan' => $statusPesanan,
        ]);
    }

    #[Test]
    public function halaman_pesanan_dan_riwayat_dilindungi_konteks_pembeli(): void
    {
        $this->flushSession();

        $this->get(route('pembeli.pesanan'))
            ->assertRedirect(route('pembeli.scan-info'));

        $this->get(route('pembeli.pesanan.riwayat'))
            ->assertRedirect(route('pembeli.scan-info'));
    }

    #[Test]
    public function empty_state_tampil_saat_session_belum_memiliki_pesanan(): void
    {
        $this->get(route('pembeli.pesanan'))
            ->assertStatus(200)
            ->assertSee('Belum Ada Pesanan Aktif')
            ->assertSee(route('pembeli.pesanan.riwayat'), false)
            ->assertSee(route('pembeli.index'), false);

        $this->get(route('pembeli.pesanan.riwayat'))
            ->assertStatus(200)
            ->assertSee('Belum Ada Riwayat Pesanan')
            ->assertSee(route('pembeli.pesanan'), false);
    }

    #[Test]
    public function bottom_nav_menggunakan_link_pesanan_tanpa_modal_popup(): void
    {
        $response = $this->get(route('pembeli.pesanan'));

        $response->assertStatus(200);
        $response->assertSee('href="' . route('pembeli.pesanan') . '"', false);
        $response->assertDontSee('id="btn-nav-pesanan"', false);
        $response->assertDontSee('id="modal-pesanan"', false);
        $response->assertSee('id="nav-pesanan"', false);
        $response->assertSee('text-brand-forest font-bold', false);
    }

    #[Test]
    public function tidak_menampilkan_order_dengan_meja_dan_nama_sama_jika_bukan_milik_session(): void
    {
        $tenant = $this->buatTenant('Tenant Asing');
        $orderOrangLain = $this->buatOrder(
            $this->meja,
            Order::STATUS_SUDAH_DIBAYAR,
            Order::METODE_QRIS,
            30000,
            'Arga Test'
        );
        $this->buatSubOrder(
            $orderOrangLain,
            $tenant,
            SubOrder::STATUS_PEMBAYARAN_SUDAH,
            SubOrder::STATUS_PESANAN_DIPROSES,
            30000
        );

        $this->get(route('pembeli.pesanan'))
            ->assertStatus(200)
            ->assertSee('Belum Ada Pesanan Aktif')
            ->assertDontSee($orderOrangLain->kode_order);

        $this->get(route('pembeli.pesanan.riwayat'))
            ->assertStatus(200)
            ->assertSee('Belum Ada Riwayat Pesanan')
            ->assertDontSee($orderOrangLain->kode_order);
    }

    #[Test]
    public function menampilkan_progres_sub_order_multi_tenant_pada_pesanan_aktif(): void
    {
        $tenantA = $this->buatTenant('Ayam Geprek Test');
        $tenantB = $this->buatTenant('Dimsum House Test');

        $order = $this->buatOrder($this->meja, Order::STATUS_SUDAH_DIBAYAR, Order::METODE_QRIS, 51000);
        $subA = $this->buatSubOrder(
            $order,
            $tenantA,
            SubOrder::STATUS_PEMBAYARAN_SUDAH,
            SubOrder::STATUS_PESANAN_DIPROSES,
            27000
        );
        $subB = $this->buatSubOrder(
            $order,
            $tenantB,
            SubOrder::STATUS_PEMBAYARAN_SUDAH,
            SubOrder::STATUS_PESANAN_MENUNGGU,
            24000
        );

        $response = $this->withSession(['last_kode_order' => $order->kode_order])
            ->get(route('pembeli.pesanan'));

        $response->assertStatus(200);
        $response->assertSee($order->kode_order);
        $response->assertSee('Meja ' . $this->meja->nomor_meja);
        $response->assertSee('Ayam Geprek Test');
        $response->assertSee($subA->kode_suborder);
        $response->assertSee('Diproses');
        $response->assertSee('27.000');
        $response->assertSee('Dimsum House Test');
        $response->assertSee($subB->kode_suborder);
        $response->assertSee('Menunggu Antrean');
        $response->assertSee('24.000');
        $response->assertSee('Lunas');
        $response->assertSee(route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]), false);
    }

    #[Test]
    public function klasifikasi_pesanan_aktif_dan_riwayat_sesuai_status_aktual(): void
    {
        $tenant = $this->buatTenant('Tenant Klasifikasi');

        // Aktif: menunggu pembayaran meski sub-order selesai
        $ordMenunggu = $this->buatOrder($this->meja, Order::STATUS_MENUNGGU_PEMBAYARAN, Order::METODE_TUNAI, 20000);
        $this->buatSubOrder($ordMenunggu, $tenant, SubOrder::STATUS_PEMBAYARAN_MENUNGGU, SubOrder::STATUS_PESANAN_SELESAI, 20000);

        // Aktif: sebagian dibayar
        $ordSebagian = $this->buatOrder($this->meja, Order::STATUS_SEBAGIAN_DIBAYAR, Order::METODE_TUNAI, 20000);
        $this->buatSubOrder($ordSebagian, $tenant, SubOrder::STATUS_PEMBAYARAN_MENUNGGU, SubOrder::STATUS_PESANAN_MENUNGGU, 20000);

        // Aktif: sudah dibayar tapi masih ada sub-order siap_disajikan
        $ordSiap = $this->buatOrder($this->meja, Order::STATUS_SUDAH_DIBAYAR, Order::METODE_QRIS, 20000);
        $this->buatSubOrder($ordSiap, $tenant, SubOrder::STATUS_PEMBAYARAN_SUDAH, SubOrder::STATUS_PESANAN_SIAP, 20000);

        // Riwayat: sudah dibayar dan seluruh sub-order selesai/dibatalkan
        $tenant2 = $this->buatTenant('Tenant Kedua');
        $ordSelesai = $this->buatOrder($this->meja, Order::STATUS_SUDAH_DIBAYAR, Order::METODE_QRIS, 40000);
        $this->buatSubOrder($ordSelesai, $tenant, SubOrder::STATUS_PEMBAYARAN_SUDAH, SubOrder::STATUS_PESANAN_SELESAI, 20000);
        $this->buatSubOrder($ordSelesai, $tenant2, SubOrder::STATUS_PEMBAYARAN_DIBATALKAN, SubOrder::STATUS_PESANAN_DIBATALKAN, 20000);

        // Riwayat: master dibatalkan
        $ordBatal = $this->buatOrder($this->meja, Order::STATUS_DIBATALKAN, Order::METODE_QRIS, 15000);
        $this->buatSubOrder($ordBatal, $tenant, SubOrder::STATUS_PEMBAYARAN_DIBATALKAN, SubOrder::STATUS_PESANAN_DIBATALKAN, 15000);

        // Riwayat: master kedaluwarsa
        $ordExpired = $this->buatOrder($this->meja, Order::STATUS_KEDALUWARSA, Order::METODE_QRIS, 15000);
        $this->buatSubOrder($ordExpired, $tenant, SubOrder::STATUS_PEMBAYARAN_MENUNGGU, SubOrder::STATUS_PESANAN_MENUNGGU, 15000);

        $sessionData = [
            PesananController::SESSION_ORDER_CODES_KEY => [
                $ordMenunggu->kode_order,
                $ordSebagian->kode_order,
                $ordSiap->kode_order,
                $ordSelesai->kode_order,
                $ordBatal->kode_order,
                $ordExpired->kode_order,
            ],
        ];

        $aktifResponse = $this->withSession($sessionData)->get(route('pembeli.pesanan'));
        $aktifResponse->assertStatus(200);
        $aktifResponse->assertSee($ordMenunggu->kode_order);
        $aktifResponse->assertSee($ordSebagian->kode_order);
        $aktifResponse->assertSee($ordSiap->kode_order);
        $aktifResponse->assertDontSee($ordSelesai->kode_order);
        $aktifResponse->assertDontSee($ordBatal->kode_order);
        $aktifResponse->assertDontSee($ordExpired->kode_order);

        $riwayatResponse = $this->withSession($sessionData)->get(route('pembeli.pesanan.riwayat'));
        $riwayatResponse->assertStatus(200);
        $riwayatResponse->assertSee($ordSelesai->kode_order);
        $riwayatResponse->assertSee($ordBatal->kode_order);
        $riwayatResponse->assertSee($ordExpired->kode_order);
        $riwayatResponse->assertSee('Selesai');
        $riwayatResponse->assertSee('Dibatalkan');
        $riwayatResponse->assertSee('Kedaluwarsa');
        $riwayatResponse->assertDontSee($ordMenunggu->kode_order);
        $riwayatResponse->assertDontSee($ordSebagian->kode_order);
        $riwayatResponse->assertDontSee($ordSiap->kode_order);
    }

    #[Test]
    public function last_kode_order_disimpan_ke_daftar_session_saat_mengakses_pesanan(): void
    {
        $tenant = $this->buatTenant('Tenant Multi Order');
        $order1 = $this->buatOrder($this->meja, Order::STATUS_SUDAH_DIBAYAR, Order::METODE_QRIS, 20000);
        $this->buatSubOrder($order1, $tenant, SubOrder::STATUS_PEMBAYARAN_SUDAH, SubOrder::STATUS_PESANAN_DIPROSES, 20000);

        $order2 = $this->buatOrder($this->meja, Order::STATUS_SUDAH_DIBAYAR, Order::METODE_QRIS, 30000);
        $this->buatSubOrder($order2, $tenant, SubOrder::STATUS_PEMBAYARAN_SUDAH, SubOrder::STATUS_PESANAN_MENUNGGU, 30000);

        $this->withSession(['last_kode_order' => $order1->kode_order])
            ->get(route('pembeli.pesanan'))
            ->assertSee($order1->kode_order);

        $response = $this->withSession(['last_kode_order' => $order2->kode_order])
            ->get(route('pembeli.pesanan'));

        $response->assertStatus(200);
        $response->assertSee($order1->kode_order);
        $response->assertSee($order2->kode_order);
    }

    #[Test]
    public function halaman_pesanan_aktif_memuat_konfigurasi_dan_selector_polling_setiap_kartu(): void
    {
        $tenantA = $this->buatTenant('Stand Alfa');
        $tenantB = $this->buatTenant('Stand Beta');

        $order1 = $this->buatOrder($this->meja, Order::STATUS_SEBAGIAN_DIBAYAR, Order::METODE_TUNAI, 45000);
        $sub1A = $this->buatSubOrder($order1, $tenantA, SubOrder::STATUS_PEMBAYARAN_SUDAH, SubOrder::STATUS_PESANAN_DIPROSES, 25000);
        $sub1B = $this->buatSubOrder($order1, $tenantB, SubOrder::STATUS_PEMBAYARAN_MENUNGGU, SubOrder::STATUS_PESANAN_MENUNGGU, 20000);

        $order2 = $this->buatOrder($this->meja, Order::STATUS_MENUNGGU_PEMBAYARAN, Order::METODE_QRIS, 30000);
        $sub2A = $this->buatSubOrder($order2, $tenantA, SubOrder::STATUS_PEMBAYARAN_MENUNGGU, SubOrder::STATUS_PESANAN_MENUNGGU, 30000);

        $sessionData = [
            PesananController::SESSION_ORDER_CODES_KEY => [$order1->kode_order, $order2->kode_order],
        ];

        $response = $this->withSession($sessionData)->get(route('pembeli.pesanan'));

        $response->assertStatus(200);
        $response->assertSee('id="pesanan-aktif-page"', false);
        $response->assertSee('data-batch-status-url="' . route('order-payment.web.order-status-batch-json') . '"', false);
        $response->assertSee('data-kode-order="' . $order1->kode_order . '"', false);
        $response->assertSee('data-order-status-url="' . route('order-payment.web.order-status-json', ['kodeOrder' => $order1->kode_order]) . '"', false);
        $response->assertSee('data-kode-order="' . $order2->kode_order . '"', false);
        $response->assertSee('data-order-status-url="' . route('order-payment.web.order-status-json', ['kodeOrder' => $order2->kode_order]) . '"', false);
        $response->assertSee('data-order-terminal="0"', false);
        $response->assertSee('data-master-status-badge', false);
        $response->assertSee('data-kode-suborder="' . $sub1A->kode_suborder . '"', false);
        $response->assertSee('data-kode-suborder="' . $sub1B->kode_suborder . '"', false);
        $response->assertSee('data-kode-suborder="' . $sub2A->kode_suborder . '"', false);
        $response->assertSee('data-sub-pay-badge', false);
        $response->assertSee('data-sub-kitchen-badge', false);

        // Batch polling endpoint mengembalikan beberapa pesanan aktif milik session dalam satu request
        // dan menolak/mengabaikan kode order milik sesi lain
        $foreignOrder = $this->buatOrder($this->meja, Order::STATUS_SUDAH_DIBAYAR, Order::METODE_QRIS, 99000, 'Orang Lain');
        $this->buatSubOrder($foreignOrder, $tenantA, SubOrder::STATUS_PEMBAYARAN_SUDAH, SubOrder::STATUS_PESANAN_DIPROSES, 99000);

        $batchResponse = $this->withSession($sessionData)
            ->getJson(route('order-payment.web.order-status-batch-json', [
                'codes' => $order1->kode_order . ',' . $order2->kode_order . ',' . $foreignOrder->kode_order,
            ]));

        $batchResponse->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('orders.' . $order1->kode_order . '.status_pembayaran', Order::STATUS_SEBAGIAN_DIBAYAR)
            ->assertJsonPath('orders.' . $order1->kode_order . '.is_terminal', false)
            ->assertJsonPath('orders.' . $order2->kode_order . '.status_pembayaran', Order::STATUS_MENUNGGU_PEMBAYARAN)
            ->assertJsonMissingPath('orders.' . $foreignOrder->kode_order);

        // Endpoint status JSON untuk masing-masing kartu tetap independen dan tanpa data sensitif
        $this->withSession($sessionData)
            ->getJson(route('order-payment.web.order-status-json', ['kodeOrder' => $order1->kode_order]))
            ->assertOk()
            ->assertJsonPath('status_pembayaran', Order::STATUS_SEBAGIAN_DIBAYAR)
            ->assertJsonPath('is_terminal', false)
            ->assertJsonMissingPath('nomor_hp_pembeli')
            ->assertJsonMissingPath('qr_string');

        $this->withSession($sessionData)
            ->getJson(route('order-payment.web.order-status-json', ['kodeOrder' => $order2->kode_order]))
            ->assertOk()
            ->assertJsonPath('status_pembayaran', Order::STATUS_MENUNGGU_PEMBAYARAN)
            ->assertJsonPath('is_terminal', false);

        // Halaman Riwayat tidak boleh mengaktifkan polling
        $this->withSession($sessionData)
            ->get(route('pembeli.pesanan.riwayat'))
            ->assertOk()
            ->assertDontSee('id="pesanan-aktif-page"', false)
            ->assertDontSee('data-order-status-url=', false);
    }
}
