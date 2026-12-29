<?php

namespace Tests\Feature\Pembeli;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MejaQrService;
use App\Services\Pembeli\CartService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengujian Sprint 3 Modul Pembeli:
 * Integrasi QR Meja (MejaQrService), Identitas Pelanggan, Proteksi Alur,
 * Perlindungan Perpindahan Meja, dan Konsistensi Session.
 */
class QrMejaAndIdentitasTest extends TestCase
{
    use DatabaseTransactions;

    private MejaQrService $qrService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->qrService = app(MejaQrService::class);
    }

    private function buatMeja(string $status = Meja::STATUS_AKTIF, ?string $nomor = null): Meja
    {
        return Meja::create([
            'nomor_meja' => $nomor ?? 'M-' . strtoupper(substr(uniqid(), -6)),
            'kapasitas'  => 4,
            'status'     => $status,
        ]);
    }

    private function buatMenuAktif(string $namaMenu = 'Sate Ayam'): Menu
    {
        $user = User::create([
            'username'  => 'tenant_' . uniqid(),
            'name'      => 'Kedai Test',
            'password'  => bcrypt('password'),
            'role'      => 'tenant',
            'is_active' => true,
        ]);

        $tenant = Tenant::create([
            'id_user'            => $user->id_user,
            'nama_tenant'        => 'Kedai ' . uniqid(),
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active'          => true,
        ]);

        return Menu::create([
            'id_tenant'   => $tenant->id_tenant,
            'nama_menu'   => $namaMenu,
            'harga'       => 22000,
            'is_tersedia' => true,
            'is_active'   => true,
        ]);
    }

    // =========================================================================
    // 1 & 2. Scan QR Valid (tersedia dan terisi)
    // =========================================================================

    #[Test]
    public function qr_valid_status_aktif_menyimpan_konteks_meja_dan_mengarahkan_ke_identitas(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-A01');
        $token = $this->qrService->generateToken($meja);

        $response = $this->get(route('pembeli.meja', ['token' => $token]));

        $response->assertRedirect(route('pembeli.identitas'));
        $response->assertSessionHas(MejaQrService::SESSION_KEY);

        $ctx = session(MejaQrService::SESSION_KEY);
        $this->assertSame((int) $meja->id_meja, $ctx['id_meja']);
        $this->assertSame('M-A01', $ctx['nomor_meja']);
        $this->assertSame(Meja::STATUS_AKTIF, $ctx['status']);
    }

    // =========================================================================
    // 3, 4 & 5. Token Kosong, Format Salah, Signature Salah, Meja Hilang/Nonaktif, Nomor Berubah
    // =========================================================================

    #[Test]
    public function qr_kosong_format_salah_dan_signature_palsu_ditolak(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-A03');

        // Route /meja tanpa token
        $this->get('/meja')
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');
        $this->assertNull(session(MejaQrService::SESSION_KEY));

        // Token spasi
        $this->get('/meja/%20%20')
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');
        $this->assertNull(session(MejaQrService::SESSION_KEY));

        // Format salah
        $this->get(route('pembeli.meja', ['token' => 'BUKAN-TOKEN-QR']))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');
        $this->assertNull(session(MejaQrService::SESSION_KEY));

        // Signature palsu
        $this->get(route('pembeli.meja', ['token' => "M{$meja->id_meja}.0000000000000000"]))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');
        $this->assertNull(session(MejaQrService::SESSION_KEY));
    }

    #[Test]
    public function qr_meja_tidak_ditemukan_dan_tidak_aktif_ditolak(): void
    {
        // Meja tidak ada di DB
        $this->get(route('pembeli.meja', ['token' => 'M999999999.abcdef0123456789']))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');
        $this->assertNull(session(MejaQrService::SESSION_KEY));

        // Meja berstatus tidak_aktif diarahkan ke halaman khusus "Meja Tidak Tersedia"
        $mejaNonaktif = $this->buatMeja(Meja::STATUS_TIDAK_AKTIF, 'M-A04');
        $tokenNonaktif = $this->qrService->generateToken($mejaNonaktif);

        $this->get(route('pembeli.meja', ['token' => $tokenNonaktif]))
            ->assertRedirect(route('pembeli.meja-tidak-tersedia'));
        $this->assertNull(session(MejaQrService::SESSION_KEY));

        $this->get(route('pembeli.meja-tidak-tersedia'))
            ->assertOk()
            ->assertSee('Meja Tidak Tersedia')
            ->assertSee('Silakan menuju meja lain atau hubungi petugas.');
    }

    #[Test]
    public function scan_qr_meja_tidak_aktif_tidak_menghapus_sesi_meja_aktif(): void
    {
        $mejaAktif = $this->buatMeja(Meja::STATUS_AKTIF, 'M-AKTIF1');
        $mejaNonaktif = $this->buatMeja(Meja::STATUS_TIDAK_AKTIF, 'M-OFF99');

        $this->get(route('pembeli.meja', ['token' => $this->qrService->generateToken($mejaAktif)]))
            ->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Budi'])
            ->assertRedirect(route('pembeli.index'));

        $this->get(route('pembeli.meja', ['token' => $this->qrService->generateToken($mejaNonaktif)]))
            ->assertRedirect(route('pembeli.meja-tidak-tersedia'));

        $this->assertSame((int) $mejaAktif->id_meja, session(MejaQrService::SESSION_KEY)['id_meja']);
        $this->assertSame('M-AKTIF1', session(MejaQrService::SESSION_KEY)['nomor_meja']);
        $this->assertSame('Budi', session('nama_pembeli'));
    }

    #[Test]
    public function perubahan_nomor_meja_membatalkan_token_lama_dan_membersihkan_sesi_aktif(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-OLD');
        $oldToken = $this->qrService->generateToken($meja);

        // Scan & isi identitas saat nomor masih M-OLD
        $this->get(route('pembeli.meja', ['token' => $oldToken]))
            ->assertRedirect(route('pembeli.identitas'));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Andi'])
            ->assertRedirect(route('pembeli.index'));

        // Pengelola mengubah nomor meja -> token lama otomatis usang
        $meja->update(['nomor_meja' => 'M-NEW']);

        // Scan ulang token lama ditolak
        $this->get(route('pembeli.meja', ['token' => $oldToken]))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');

        // Akses katalog dengan sesi token lama otomatis ditolak dan sesi dibersihkan
        $this->get(route('pembeli.index'))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');
        $this->assertNull(session(MejaQrService::SESSION_KEY));
        $this->assertNull(session('nama_pembeli'));
    }

    // =========================================================================
    // 6 & 7. Input Identitas Pembeli (Valid, Tidak Valid, XSS, Tanpa Meja Valid)
    // =========================================================================

    #[Test]
    public function input_nama_valid_disimpan_di_session_dan_mengarahkan_ke_katalog(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-ID01');
        $token = $this->qrService->generateToken($meja);

        $this->get(route('pembeli.meja', ['token' => $token]))
            ->assertRedirect(route('pembeli.identitas'));

        $this->get(route('pembeli.identitas'))
            ->assertStatus(200)
            ->assertSee('Meja M-ID01');

        $response = $this->post(route('pembeli.identitas.store'), [
            'nama_pembeli' => '  Rina   Wijaya  ',
            // Coba kirim nomor meja palsu dari browser: harus diabaikan!
            'id_meja'      => 9999,
            'nomor_meja'   => 'PALSU-99',
        ]);

        $response->assertRedirect(route('pembeli.index'));
        $this->assertSame('Rina Wijaya', session('nama_pembeli'));
        $this->assertSame((int) $meja->id_meja, session(MejaQrService::SESSION_KEY)['id_meja']);
        $this->assertSame('M-ID01', session(MejaQrService::SESSION_KEY)['nomor_meja']);
    }

    #[Test]
    public function input_nama_tidak_valid_ditolak_oleh_validasi(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-ID02');
        $token = $this->qrService->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]));

        // Kosong / hanya spasi
        $this->from(route('pembeli.identitas'))
            ->post(route('pembeli.identitas.store'), ['nama_pembeli' => '   '])
            ->assertRedirect(route('pembeli.identitas'))
            ->assertSessionHasErrors('nama_pembeli');

        // Kurang dari 2 karakter
        $this->from(route('pembeli.identitas'))
            ->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'A'])
            ->assertRedirect(route('pembeli.identitas'))
            ->assertSessionHasErrors('nama_pembeli');

        // Lebih dari 100 karakter
        $this->from(route('pembeli.identitas'))
            ->post(route('pembeli.identitas.store'), ['nama_pembeli' => str_repeat('x', 101)])
            ->assertRedirect(route('pembeli.identitas'))
            ->assertSessionHasErrors('nama_pembeli');

        $this->assertNull(session('nama_pembeli'));
    }

    #[Test]
    public function nama_pembeli_di_escape_saat_ditampilkan_di_halaman(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-XSS1');
        $token = $this->qrService->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]));

        $payload = '<script>alert("xss")</script>';
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => $payload])
            ->assertRedirect(route('pembeli.index'));

        $this->get(route('pembeli.index'))
            ->assertStatus(200)
            ->assertDontSee($payload, false)
            ->assertSee(e($payload), false);
    }

    #[Test]
    public function get_dan_post_identitas_tanpa_konteks_meja_valid_ditolak(): void
    {
        // Belum scan QR sama sekali
        $this->get(route('pembeli.identitas'))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');

        $this->post(route('pembeli.identitas.store'), [
            'nama_pembeli' => 'Budi Tanpa QR',
            'id_meja'      => 1,
            'nomor_meja'   => 'M-01',
        ])
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');

        $this->assertNull(session('nama_pembeli'));

        // Pernah scan, namun meja dinonaktifkan sebelum submit nama
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-OFF1');
        $token = $this->qrService->generateToken($meja);
        $this->get(route('pembeli.meja', ['token' => $token]));

        $meja->update(['status' => Meja::STATUS_TIDAK_AKTIF]);

        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Budi Terlambat'])
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');

        $this->assertNull(session(MejaQrService::SESSION_KEY));
        $this->assertNull(session('nama_pembeli'));
    }

    // =========================================================================
    // 8 & 9. Proteksi Katalog & Keranjang + Konsistensi Session di Layout
    // =========================================================================

    #[Test]
    public function akses_katalog_dan_keranjang_tanpa_konteks_pembeli_diarahkan_ke_scan_qr(): void
    {
        $menu = $this->buatMenuAktif('Soto Ayam');

        // Halaman web tanpa QR
        $this->get(route('pembeli.index'))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');

        $this->get(route('pembeli.tenant', ['id_tenant' => $menu->id_tenant]))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');

        $this->get(route('pembeli.keranjang'))
            ->assertRedirect(route('pembeli.scan-info'))
            ->assertSessionHas('error');

        $this->delete(route('pembeli.keranjang.kosongkan'))
            ->assertRedirect(route('pembeli.scan-info'));

        // Endpoint JSON keranjang tanpa konteks QR
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $menu->id_menu])
            ->assertStatus(403)
            ->assertJson(['ok' => false]);

        $this->patchJson(route('pembeli.keranjang.jumlah'), ['id_menu' => $menu->id_menu, 'jumlah' => 2])
            ->assertStatus(403)
            ->assertJson(['ok' => false]);

        $this->deleteJson(route('pembeli.keranjang.hapus'), ['id_menu' => $menu->id_menu])
            ->assertStatus(403)
            ->assertJson(['ok' => false]);

        $this->patchJson(route('pembeli.keranjang.catatan'), ['id_menu' => $menu->id_menu, 'catatan' => 'pedas'])
            ->assertStatus(403)
            ->assertJson(['ok' => false]);
    }

    #[Test]
    public function akses_katalog_dan_keranjang_setelah_scan_qr_tapi_belum_isi_nama_diarahkan_ke_identitas(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-NO-NAME');
        $token = $this->qrService->generateToken($meja);
        $menu = $this->buatMenuAktif('Bakso Urat');

        $this->get(route('pembeli.meja', ['token' => $token]))
            ->assertRedirect(route('pembeli.identitas'));

        // Belum isi nama: akses /menu dan /keranjang harus diarahkan ke /identitas
        $this->get(route('pembeli.index'))
            ->assertRedirect(route('pembeli.identitas'))
            ->assertSessionHas('error');

        $this->get(route('pembeli.keranjang'))
            ->assertRedirect(route('pembeli.identitas'))
            ->assertSessionHas('error');

        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $menu->id_menu])
            ->assertStatus(403)
            ->assertJson(['ok' => false]);
    }

    #[Test]
    public function header_dan_keranjang_menampilkan_nomor_meja_dan_nama_pembeli_dari_konteks_tervalidasi(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-KONSISTEN');
        $token = $this->qrService->generateToken($meja);
        $menu = $this->buatMenuAktif('Nasi Uduk');

        // Suntikkan key mentah lama 'nomor_meja' yang harus diabaikan oleh layout
        $this->withSession(['nomor_meja' => 'PALSU-999']);

        $this->get(route('pembeli.meja', ['token' => $token]));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Dewi Lestari']);

        $this->get(route('pembeli.index'))
            ->assertStatus(200)
            ->assertSee('Meja M-KONSISTEN')
            ->assertSee('Dewi Lestari')
            ->assertDontSee('PALSU-999');

        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $menu->id_menu])
            ->assertStatus(200);

        $this->get(route('pembeli.keranjang'))
            ->assertStatus(200)
            ->assertSee('Meja M-KONSISTEN')
            ->assertSee('Dewi Lestari');
    }

    // =========================================================================
    // 10. Perlindungan Perpindahan Meja
    // =========================================================================

    #[Test]
    public function scan_ulang_token_meja_yang_sama_mempertahankan_nama_dan_keranjang(): void
    {
        $meja = $this->buatMeja(Meja::STATUS_AKTIF, 'M-SAMA');
        $token = $this->qrService->generateToken($meja);
        $menu = $this->buatMenuAktif('Mie Goreng');

        $this->get(route('pembeli.meja', ['token' => $token]));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Fajar']);
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $menu->id_menu])
            ->assertStatus(200);

        // Scan ulang meja yang sama
        $this->get(route('pembeli.meja', ['token' => $token]))
            ->assertRedirect(route('pembeli.index'))
            ->assertSessionHas('success');

        $this->assertSame('Fajar', session('nama_pembeli'));
        $this->assertSame((int) $meja->id_meja, session(MejaQrService::SESSION_KEY)['id_meja']);
        $this->assertSame(1, app(CartService::class)->totalUnit());
    }

    #[Test]
    public function scan_token_meja_berbeda_saat_keranjang_kosong_tetap_ditolak_selama_sesi_aktif(): void
    {
        $meja1 = $this->buatMeja(Meja::STATUS_AKTIF, 'M-01');
        $meja2 = $this->buatMeja(Meja::STATUS_AKTIF, 'M-02');
        $token1 = $this->qrService->generateToken($meja1);
        $token2 = $this->qrService->generateToken($meja2);

        $this->get(route('pembeli.meja', ['token' => $token1]));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Pembeli Awal']);

        // Scan meja 2 dalam keadaan keranjang kosong tetap harus ditolak selama sesi meja aktif
        $this->get(route('pembeli.meja', ['token' => $token2]))
            ->assertRedirect(route('pembeli.index'))
            ->assertSessionHas('error');

        $this->assertSame((int) $meja1->id_meja, session(MejaQrService::SESSION_KEY)['id_meja']);
        $this->assertSame('M-01', session(MejaQrService::SESSION_KEY)['nomor_meja']);
        $this->assertSame('Pembeli Awal', session('nama_pembeli'));
    }

    #[Test]
    public function scan_token_meja_berbeda_saat_keranjang_berisi_ditolak_dan_keranjang_tetap_di_meja_lama(): void
    {
        $meja1 = $this->buatMeja(Meja::STATUS_AKTIF, 'M-11');
        $meja2 = $this->buatMeja(Meja::STATUS_AKTIF, 'M-22');
        $token1 = $this->qrService->generateToken($meja1);
        $token2 = $this->qrService->generateToken($meja2);
        $menu = $this->buatMenuAktif('Ayam Geprek');

        $this->get(route('pembeli.meja', ['token' => $token1]));
        $this->post(route('pembeli.identitas.store'), ['nama_pembeli' => 'Sari']);
        $this->postJson(route('pembeli.keranjang.tambah'), ['id_menu' => $menu->id_menu])
            ->assertStatus(200);

        // Scan meja 2 saat keranjang berisi -> harus ditolak!
        $this->get(route('pembeli.meja', ['token' => $token2]))
            ->assertRedirect(route('pembeli.keranjang'))
            ->assertSessionHas('error');

        // Konteks meja, nama, dan keranjang tetap bertahan di Meja 1
        $this->assertSame((int) $meja1->id_meja, session(MejaQrService::SESSION_KEY)['id_meja']);
        $this->assertSame('M-11', session(MejaQrService::SESSION_KEY)['nomor_meja']);
        $this->assertSame('Sari', session('nama_pembeli'));
        $this->assertSame(1, app(CartService::class)->totalUnit());
    }
}
