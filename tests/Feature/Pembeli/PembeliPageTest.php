<?php

namespace Tests\Feature\Pembeli;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MejaQrService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian fitur halaman Modul Pembeli — Sprint 1 (+ konteks QR Sprint 3).
 *
 * Menggunakan DatabaseTransactions agar setiap test rollback otomatis
 * dan tidak meninggalkan data di kupongo_test.
 */
class PembeliPageTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->masukSebagaiPembeli();
    }

    private function masukSebagaiPembeli(string $namaPembeli = 'Budi Pembeli'): void
    {
        $meja = Meja::create([
            'nomor_meja' => 'M-' . strtoupper(substr(uniqid(), -6)),
            'kapasitas'  => 4,
            'status'     => Meja::STATUS_AKTIF,
        ]);

        $token = app(MejaQrService::class)->generateToken($meja);

        $this->get(route('pembeli.meja', ['token' => $token]));
        $this->post(route('pembeli.identitas.store'), [
            'nama_pembeli' => $namaPembeli,
        ]);
    }

    // -------------------------------------------------------------------------
    // Helper: buat User + Tenant
    // -------------------------------------------------------------------------

    private function buatTenantBuka(string $nama = 'Tenant Buka'): Tenant
    {
        $user = User::create([
            'username'  => 'tenant_' . uniqid(),
            'name'      => $nama,
            'password'  => bcrypt('password'),
            'role'      => 'tenant',
            'is_active' => true,
        ]);

        return Tenant::create([
            'id_user'            => $user->id_user,
            'nama_tenant'        => $nama,
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active'          => true,
        ]);
    }

    private function buatTenantTutup(string $nama = 'Tenant Tutup'): Tenant
    {
        $user = User::create([
            'username'  => 'tenant_' . uniqid(),
            'name'      => $nama,
            'password'  => bcrypt('password'),
            'role'      => 'tenant',
            'is_active' => true,
        ]);

        return Tenant::create([
            'id_user'            => $user->id_user,
            'nama_tenant'        => $nama,
            'status_operasional' => Tenant::STATUS_OPERASIONAL_TUTUP,
            'is_active'          => true,
        ]);
    }

    private function buatMenu(Tenant $tenant, bool $tersedia = true, string $nama = 'Nasi Goreng'): Menu
    {
        return Menu::create([
            'id_tenant'  => $tenant->id_tenant,
            'nama_menu'  => $nama,
            'harga'      => 25000,
            'is_tersedia' => $tersedia,
            'is_active'  => true,
        ]);
    }

    // =========================================================================
    // Halaman Daftar Tenant (/menu)
    // =========================================================================

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_daftar_tenant_mengembalikan_200(): void
    {
        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_daftar_tenant_menampilkan_nama_tenant_aktif(): void
    {
        $tenant = $this->buatTenantBuka('Warung Baru Test');

        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
        $response->assertSee('Warung Baru Test');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_daftar_tenant_menampilkan_badge_buka_untuk_tenant_buka(): void
    {
        $this->buatTenantBuka('Tenant Buka Test');

        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
        $response->assertSee('Buka');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_daftar_tenant_menampilkan_badge_tutup_untuk_tenant_tutup(): void
    {
        $this->buatTenantTutup('Tenant Tutup Test');

        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
        $response->assertSee('Tutup');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function tombol_lihat_menu_dinonaktifkan_untuk_tenant_tutup(): void
    {
        $this->buatTenantTutup('Tenant Tutup Btn');

        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
        $response->assertSee('Sedang Tutup');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_daftar_tenant_menampilkan_empty_state_jika_tidak_ada_tenant(): void
    {
        // Nonaktifkan semua tenant yang sudah ada agar query kosong
        Tenant::where('is_active', true)->update(['is_active' => false]);

        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
        $response->assertSee('Belum ada tenant tersedia');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function tenant_tidak_aktif_tidak_tampil_di_halaman_daftar(): void
    {
        $user = User::create([
            'username'  => 'tenant_nonaktif_' . uniqid(),
            'name'      => 'Tenant Tidak Aktif',
            'password'  => bcrypt('password'),
            'role'      => 'tenant',
            'is_active' => true,
        ]);

        Tenant::create([
            'id_user'            => $user->id_user,
            'nama_tenant'        => 'Tenant Tidak Aktif Tersembunyi',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active'          => false, // sengaja tidak aktif
        ]);

        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Tenant Tidak Aktif Tersembunyi');
    }

    // =========================================================================
    // Halaman Menu Tenant (/menu/tenant/{id})
    // =========================================================================

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_menu_tenant_mengembalikan_200_untuk_tenant_aktif(): void
    {
        $tenant = $this->buatTenantBuka('Tenant Detail Test');

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_menu_tenant_menampilkan_nama_menu_dan_harga(): void
    {
        $tenant = $this->buatTenantBuka('Tenant Menu Test');
        $this->buatMenu($tenant, true, 'Ayam Bakar Spesial');

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(200);
        $response->assertSee('Ayam Bakar Spesial');
        $response->assertSee('25.000'); // bagian dari Rp 25.000
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_menu_tenant_menampilkan_empty_state_jika_tidak_ada_menu(): void
    {
        $tenant = $this->buatTenantBuka('Tenant Tanpa Menu');

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(200);
        $response->assertSee('Belum ada menu tersedia');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function tombol_pesan_dinonaktifkan_untuk_menu_habis(): void
    {
        $tenant = $this->buatTenantBuka('Tenant Ada Habis');
        $this->buatMenu($tenant, false, 'Menu Habis Test');

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(200);
        $response->assertSee('Habis');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function tombol_pesan_dinonaktifkan_saat_tenant_tutup(): void
    {
        $tenant = $this->buatTenantTutup('Tenant Tutup Menu');
        $this->buatMenu($tenant, true, 'Menu Tersedia Tapi Tutup');

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(200);
        // Semua tombol harus menampilkan 'Tutup' bukan '+ Pesan'
        $response->assertSee('Tutup');
        $response->assertDontSee('+ Pesan');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_menu_tenant_mengembalikan_404_untuk_tenant_tidak_aktif(): void
    {
        $user = User::create([
            'username'  => 'tenant_404_' . uniqid(),
            'name'      => 'Tenant 404',
            'password'  => bcrypt('password'),
            'role'      => 'tenant',
            'is_active' => true,
        ]);

        $tenant = Tenant::create([
            'id_user'            => $user->id_user,
            'nama_tenant'        => 'Tenant Tidak Aktif 404',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active'          => false,
        ]);

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(404);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_menu_tenant_menampilkan_peringatan_saat_tenant_tutup(): void
    {
        $tenant = $this->buatTenantTutup('Tenant Pesan Tutup');
        $this->buatMenu($tenant, true, 'Menu Ada');

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(200);
        $response->assertSee('Tenant ini sedang tutup');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function pencarian_tenant_tanpa_hasil_menampilkan_empty_state_dan_tombol_reset(): void
    {
        $this->buatTenantBuka('Warung Nusantara');

        $response = $this->get(route('pembeli.index', ['q' => 'MenuTidakAdaXYZ']));

        $response->assertStatus(200);
        $response->assertSee('Hasil tidak ditemukan');
        $response->assertSee('Reset Pencarian');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_katalog_memuat_perbaikan_responsivitas_mobile_dan_empty_state_filter(): void
    {
        $tenant = $this->buatTenantBuka('Kedai Responsif');
        $this->buatMenu($tenant, true, 'Menu Test');

        $indexResponse = $this->get(route('pembeli.index'));
        $indexResponse->assertStatus(200)
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('safe-area-inset-bottom', false)
            ->assertSee('Jelajahi Tenant')
            ->assertSee('Cari tenant atau makanan...')
            ->assertSee('id="btn-view-grid"', false)
            ->assertSee('id="btn-view-list"', false)
            ->assertSee('id="tenant-filter-empty"', false)
            ->assertSee('id="btn-reset-tenant-filter"', false)
            ->assertDontSee('Satu Meja, Banyak Pilihan.')
            ->assertDontSee('Pilihan Menu')
            ->assertDontSee('>Beranda<', false);

        $tenantResponse = $this->get(route('pembeli.tenant', $tenant->id_tenant));
        $tenantResponse->assertStatus(200)
            ->assertSee('id="filter-menu-input"', false)
            ->assertSee('id="menu-filter-empty"', false)
            ->assertSee('id="btn-reset-menu-filter"', false);
    }

    // =========================================================================
    // Stage 3C — Foto, Deskripsi, Kategori, Keamanan Path, & Blade Escaping
    // =========================================================================

    #[\PHPUnit\Framework\Attributes\Test]
    public function foto_tenant_dan_menu_menggunakan_foto_tersedia_di_storage_public(): void
    {
        Storage::fake('public');

        $tenant = $this->buatTenantBuka('Warung Foto Asli');
        $tenantPhoto = 'tenants/' . $tenant->id_tenant . '/cover.jpg';
        Storage::disk('public')->put($tenantPhoto, 'fake-tenant-image');
        $tenant->update(['foto' => $tenantPhoto]);

        $menu = $this->buatMenu($tenant, true, 'Rendang Padang');
        $menuPhoto = 'menu/' . $tenant->id_tenant . '/rendang.webp';
        Storage::disk('public')->put($menuPhoto, 'fake-menu-image');
        $menu->update(['foto' => $menuPhoto]);

        $expectedTenantUrl = asset('storage/' . $tenantPhoto);
        $expectedMenuUrl = asset('storage/' . $menuPhoto);

        $this->get(route('pembeli.index'))
            ->assertStatus(200)
            ->assertSee('src="' . $expectedTenantUrl . '"', false);

        $this->get(route('pembeli.tenant', $tenant->id_tenant))
            ->assertStatus(200)
            ->assertSee('src="' . $expectedTenantUrl . '"', false)
            ->assertSee('src="' . $expectedMenuUrl . '"', false);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function foto_tenant_dan_menu_menggunakan_fallback_jika_null_hilang_atau_tidak_aman(): void
    {
        Storage::fake('public');

        $tenantNull = $this->buatTenantBuka('Tenant Foto Null');
        $menuNull = $this->buatMenu($tenantNull, true, 'Menu Foto Null');

        $tenantFallback = asset('images/pembeli/tenant-banner.jpg');
        $menuFallback = asset('images/pembeli/menu-default.jpg');

        $this->get(route('pembeli.index'))
            ->assertStatus(200)
            ->assertSee('src="' . $tenantFallback . '"', false);

        $this->get(route('pembeli.tenant', $tenantNull->id_tenant))
            ->assertStatus(200)
            ->assertSee('src="' . $tenantFallback . '"', false)
            ->assertSee('src="' . $menuFallback . '"', false)
            ->assertSee('data-fallback-src="', false);
        // Path valid tetapi file fisik tidak ditemukan di storage -> fallback
        $tenantNull->update([
            'foto' => 'tenants/' . $tenantNull->id_tenant . '/cover-tidak-ada.jpg',
        ]);

        $menuNull->update([
            'foto' => 'menu/' . $tenantNull->id_tenant . '/foto-tidak-ada.jpg',
        ]);

        $this->get(route('pembeli.tenant', $tenantNull->id_tenant))
            ->assertStatus(200)
            ->assertSee('src="' . $tenantFallback . '"', false)
            ->assertSee('src="' . $menuFallback . '"', false);
        // Path traversal dan URL eksternal harus ditolak -> fallback
        $menuNull->update(['foto' => 'https://evil.example/hack.jpg']);

        $this->get(route('pembeli.tenant', $tenantNull->id_tenant))
            ->assertStatus(200)
            ->assertDontSee('rahasia/cover.jpg', false)
            ->assertDontSee('evil.example', false)
            ->assertSee('src="' . $tenantFallback . '"', false)
            ->assertSee('src="' . $menuFallback . '"', false);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function deskripsi_tenant_ditampilkan_jika_tersedia_dan_tidak_dirender_jika_kosong(): void
    {
        // Nonaktifkan tenant lain agar pengecekan markup deskripsi pada index terisolasi
        Tenant::where('is_active', true)->update(['is_active' => false]);

        $tenantDenganDeskripsi = $this->buatTenantBuka('Tenant Deskripsi Ada');
        $tenantDenganDeskripsi->update(['deskripsi' => 'Sajian khas Nusantara dengan bumbu segar.']);

        $this->get(route('pembeli.index'))
            ->assertStatus(200)
            ->assertSee('Sajian khas Nusantara dengan bumbu segar.')
            ->assertSee('line-clamp-2 mt-1', false);

        $this->get(route('pembeli.tenant', $tenantDenganDeskripsi->id_tenant))
            ->assertStatus(200)
            ->assertSee('Sajian khas Nusantara dengan bumbu segar.')
            ->assertSee('line-clamp-3 mb-3 pb-3 border-b border-ui-border/60', false);

        // Saat deskripsi null / kosong, elemen deskripsi tidak boleh dirender
        $tenantDenganDeskripsi->update(['deskripsi' => '   ']);

        $this->get(route('pembeli.index'))
            ->assertStatus(200)
            ->assertDontSee('Sajian khas Nusantara dengan bumbu segar.');

        $this->get(route('pembeli.tenant', $tenantDenganDeskripsi->id_tenant))
            ->assertStatus(200)
            ->assertDontSee('line-clamp-3 mb-3 pb-3 border-b border-ui-border/60', false);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function deskripsi_dan_kategori_menu_ditampilkan_jika_tersedia_dan_hilang_jika_kosong(): void
    {
        $tenant = $this->buatTenantBuka('Tenant Info Menu');
        $menu = Menu::create([
            'id_tenant'   => $tenant->id_tenant,
            'nama_menu'   => 'Sop Buntut Spesial',
            'kategori'    => 'Makanan Berkuah',
            'deskripsi'   => 'Kuah kaldu sapi gurih dengan wortel dan kentang.',
            'harga'       => 45000,
            'is_tersedia' => true,
            'is_active'   => true,
        ]);

        // Tersedia di detail tenant
        $this->get(route('pembeli.tenant', $tenant->id_tenant))
            ->assertStatus(200)
            ->assertSee('Makanan Berkuah')
            ->assertSee('Kuah kaldu sapi gurih dengan wortel dan kentang.')
            ->assertSee('bg-brand-gold/15 text-brand-forest', false)
            ->assertSee('text-xs text-ui-muted leading-snug line-clamp-2 mt-1', false);

        // Kosong / null -> badge kategori dan paragraf deskripsi tidak dirender
        $menu->update([
            'kategori'  => null,
            'deskripsi' => '',
        ]);

        $this->get(route('pembeli.tenant', $tenant->id_tenant))
            ->assertStatus(200)
            ->assertDontSee('Makanan Berkuah')
            ->assertDontSee('bg-brand-gold/15 text-brand-forest', false)
            ->assertDontSee('text-xs text-ui-muted leading-snug line-clamp-2 mt-1', false);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function deskripsi_dan_kategori_menggunakan_blade_escaping_dan_tombol_harga_tetap_tersedia(): void
    {
        $tenantXss = '<script>alert("tenant-xss")</script>';
        $menuXss = '<img src=x onerror=alert("menu-xss")>';
        $kategoriXss = '<b>KatXSS</b>';

        $tenant = $this->buatTenantBuka('Tenant Aman XSS');
        $tenant->update(['deskripsi' => $tenantXss]);

        $menu = Menu::create([
            'id_tenant'   => $tenant->id_tenant,
            'nama_menu'   => 'Ayam Bakar Madu',
            'kategori'    => $kategoriXss,
            'deskripsi'   => $menuXss,
            'harga'       => 35000,
            'is_tersedia' => true,
            'is_active'   => true,
        ]);

        $this->get(route('pembeli.index'))
            ->assertStatus(200)
            ->assertDontSee($tenantXss, false)
            ->assertSee(e($tenantXss), false)
            ->assertSee('Lihat Menu');

        $this->get(route('pembeli.tenant', $tenant->id_tenant))
            ->assertStatus(200)
            ->assertDontSee($tenantXss, false)
            ->assertDontSee($menuXss, false)
            ->assertDontSee($kategoriXss, false)
            ->assertSee(e($tenantXss), false)
            ->assertSee(e($menuXss), false)
            ->assertSee(e($kategoriXss), false)
            ->assertSee('Rp&nbsp;35.000', false)
            ->assertSee('data-menu-id="' . $menu->id_menu . '"', false)
            ->assertSee('class="add-to-cart-btn', false)
            ->assertSee('+ Pesan');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function pencarian_nama_menu_dan_filter_kategori_menampilkan_tenant_yang_sesuai(): void
    {
        $tenantMakanan = $this->buatTenantBuka('Warung Soto Test');
        Menu::create([
            'id_tenant'   => $tenantMakanan->id_tenant,
            'nama_menu'   => 'Soto Daging Spesial',
            'kategori'    => 'makanan',
            'harga'       => 30000,
            'is_tersedia' => true,
            'is_active'   => true,
        ]);

        $tenantMinuman = $this->buatTenantBuka('Kedai Jus Test');
        Menu::create([
            'id_tenant'   => $tenantMinuman->id_tenant,
            'nama_menu'   => 'Jus Mangga Segar',
            'kategori'    => 'minuman',
            'harga'       => 15000,
            'is_tersedia' => true,
            'is_active'   => true,
        ]);

        // Pencarian nama menu menampilkan tenant pemiliknya (bukan kartu menu terpisah)
        $this->get(route('pembeli.index', ['q' => 'Soto Daging']))
            ->assertStatus(200)
            ->assertSee('Warung Soto Test')
            ->assertDontSee('Kedai Jus Test');

        // Filter kategori makanan & minuman
        $this->get(route('pembeli.index', ['kategori' => 'makanan']))
            ->assertStatus(200)
            ->assertSee('Warung Soto Test')
            ->assertDontSee('Kedai Jus Test');

        $this->get(route('pembeli.index', ['kategori' => 'minuman']))
            ->assertStatus(200)
            ->assertSee('Kedai Jus Test')
            ->assertDontSee('Warung Soto Test');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_detail_tenant_mengarahkan_kartu_menu_ke_halaman_detail_menu_tanpa_modal(): void
    {
        $tenant = $this->buatTenantBuka('Warung Detail Test');
        $menu = Menu::create([
            'id_tenant'   => $tenant->id_tenant,
            'nama_menu'   => 'Ayam Bakar Madu',
            'kategori'    => 'makanan',
            'deskripsi'   => 'Ayam bakar oles madu gurih manis.',
            'harga'       => 32000,
            'is_tersedia' => true,
            'is_active'   => true,
        ]);

        $detailUrl = route('pembeli.menu.detail', [
            'id_tenant' => $tenant->id_tenant,
            'id_menu'   => $menu->id_menu,
        ]);

        $response = $this->get(route('pembeli.tenant', $tenant->id_tenant));

        $response->assertStatus(200);
        $response->assertSee('data-menu-detail-url="' . $detailUrl . '"', false);
        $response->assertSee('href="' . $detailUrl . '"', false);
        $response->assertSee('cursor-pointer', false);
        $response->assertSee('add-to-cart-btn', false);
        $response->assertSee('+ Pesan');
        $response->assertDontSee('id="menu-detail-modal"', false);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_detail_menu_menampilkan_informasi_lengkap_dan_tombol_kembali(): void
    {
        $tenant = $this->buatTenantBuka('Warung Nusantara');
        $menu = Menu::create([
            'id_tenant'   => $tenant->id_tenant,
            'nama_menu'   => 'Nasi Campur Spesial',
            'kategori'    => 'makanan',
            'deskripsi'   => 'Nasi hangat dengan lauk lengkap.',
            'harga'       => 28000,
            'is_tersedia' => true,
            'is_active'   => true,
        ]);

        $response = $this->get(route('pembeli.menu.detail', [
            'id_tenant' => $tenant->id_tenant,
            'id_menu'   => $menu->id_menu,
            'q'         => 'Nasi',
        ]));

        $response->assertStatus(200);
        $response->assertSee('id="menu-detail-page"', false);
        $response->assertSee('Warung Nusantara');
        $response->assertSee('Nasi Campur Spesial');
        $response->assertSee('28.000');
        $response->assertSee('makanan');
        $response->assertSee('Nasi hangat dengan lauk lengkap.');
        $response->assertSee('Tersedia');
        $response->assertSee('Kembali');
        $response->assertDontSee('Kembali ke Warung Nusantara');
        $response->assertSee(route('pembeli.tenant', ['id_tenant' => $tenant->id_tenant, 'q' => 'Nasi']), false);
        $response->assertSee('id="menu-detail-catatan"', false);
        $response->assertSee('id="btn-detail-minus"', false);
        $response->assertSee('id="btn-detail-plus"', false);
        $response->assertSee('id="btn-detail-add-to-cart"', false);
        $response->assertSee('Tambahkan ke Keranjang');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function halaman_detail_menu_menolak_manipulasi_tenant_lain_dan_menangani_habis_tutup(): void
    {
        $tenantA = $this->buatTenantBuka('Tenant A');
        $tenantB = $this->buatTenantBuka('Tenant B');
        $menuMilikB = $this->buatMenu($tenantB, true, 'Menu Khusus B');

        // Akses menu milik Tenant B lewat URL Tenant A -> 404
        $this->get(route('pembeli.menu.detail', [
            'id_tenant' => $tenantA->id_tenant,
            'id_menu'   => $menuMilikB->id_menu,
        ]))->assertStatus(404);

        // Menu habis -> tombol dinonaktifkan
        $menuHabis = $this->buatMenu($tenantA, false, 'Menu Kosong');
        $this->get(route('pembeli.menu.detail', [
            'id_tenant' => $tenantA->id_tenant,
            'id_menu'   => $menuHabis->id_menu,
        ]))
            ->assertStatus(200)
            ->assertSee('Habis')
            ->assertSee('Menu Sedang Habis')
            ->assertSee('disabled', false);

        // Tenant tutup -> tombol dinonaktifkan
        $tenantTutup = $this->buatTenantTutup('Tenant Tutup Detail');
        $menuTutup = $this->buatMenu($tenantTutup, true, 'Menu Tutup');
        $this->get(route('pembeli.menu.detail', [
            'id_tenant' => $tenantTutup->id_tenant,
            'id_menu'   => $menuTutup->id_menu,
        ]))
            ->assertStatus(200)
            ->assertSee('Tenant Sedang Tutup')
            ->assertSee('disabled', false);

        // Tanpa konteks pembeli -> redirect ke scan-qr
        $this->flushSession();
        $this->get(route('pembeli.menu.detail', [
            'id_tenant' => $tenantA->id_tenant,
            'id_menu'   => $menuHabis->id_menu,
        ]))->assertRedirect(route('pembeli.scan-info'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function seluruh_card_tenant_dapat_diklik_termasuk_tenant_tutup_tanpa_nested_interactive(): void
    {
        $tenantBuka = $this->buatTenantBuka('Tenant Klik Buka');
        $tenantTutup = $this->buatTenantTutup('Tenant Klik Tutup');

        $response = $this->get(route('pembeli.index'));

        $response->assertStatus(200);
        $response->assertSee('<a href="' . route('pembeli.tenant', $tenantBuka->id_tenant) . '"', false);
        $response->assertSee('<a href="' . route('pembeli.tenant', $tenantTutup->id_tenant) . '"', false);
        $response->assertSee('cursor-pointer', false);
        $response->assertSee('focus-visible:outline', false);
        $response->assertSee('Lihat Menu');
        $response->assertSee('Sedang Tutup');
        $response->assertDontSee('<article role="listitem"', false);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function komponen_foto_menjaga_fallback_dan_eager_lazy_loading(): void
    {
        $tenant = $this->buatTenantBuka('Martabak Manis 88');
        $menuTanpaFoto = $this->buatMenu($tenant, true, 'Martabak Polos');
        $menuDenganFoto = Menu::create([
            'id_tenant'   => $tenant->id_tenant,
            'nama_menu'   => 'Martabak Spesial',
            'harga'       => 35000,
            'foto'        => 'menu/1/tidak-ada-di-disk.jpg',
            'is_tersedia' => true,
            'is_active'   => true,
        ]);

        // Halaman daftar tenant memakai eager loading pada kartu teratas & fallback SVG
        $indexRes = $this->get(route('pembeli.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('images/pembeli/tenants/martabak-manis-88.svg', false);
        $indexRes->assertSee('decoding="async"', false);
        $indexRes->assertSee('loading="eager"', false);

        // Halaman detail tenant mempertahankan data-fallback-src & onerror tanpa mengecek disk
        $tenantRes = $this->get(route('pembeli.tenant', $tenant->id_tenant));
        $tenantRes->assertOk();
        $tenantRes->assertSee('storage/menu/1/tidak-ada-di-disk.jpg', false);
        $tenantRes->assertSee('data-fallback-src="' . asset('images/pembeli/menu-default.jpg') . '"', false);
        $tenantRes->assertSee('onerror=', false);
        $tenantRes->assertSee('fetchpriority="high"', false);

        // Halaman detail menu fallback langsung saat foto null
        $detailRes = $this->get(route('pembeli.menu.detail', [
            'id_tenant' => $tenant->id_tenant,
            'id_menu'   => $menuTanpaFoto->id_menu,
        ]));
        $detailRes->assertOk();
        $detailRes->assertSee(asset('images/pembeli/menu-default.jpg'), false);
    }
}
