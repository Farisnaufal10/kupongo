<?php

namespace Tests\Feature\Tenant;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantModuleTest extends TestCase
{
    use DatabaseTransactions {
        beginDatabaseTransaction as private beginIsolatedTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        $this->assertSame('kupongo_test', DB::connection()->getDatabaseName());
        $this->assertSame('kupongo_test', DB::selectOne('SELECT DATABASE() AS active_database')->active_database);

        $this->beginIsolatedTransaction();
    }

    public function test_tenant_can_view_dashboard_and_change_store_status(): void
    {
        $tenant = $this->createTenant();
        $this->actingAs($tenant->user)
            ->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSee($tenant->nama_tenant)
            ->assertSee('Tutup');

        $this->get(route('tenant.pesanan'))->assertOk()->assertSee('modul pemesanan');
        $this->get(route('tenant.riwayat'))->assertOk()->assertSee('modul pembayaran');

        $this->patchJson(route('tenant.status'), ['status_operasional' => 'buka'])
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertSame('buka', $tenant->refresh()->status_operasional);

        $this->patchJson(route('tenant.status'), ['status_operasional' => 'tutup'])->assertOk();
        $this->assertSame('tutup', $tenant->refresh()->status_operasional);
        $this->assertTrue($tenant->is_active);
        $this->assertTrue($tenant->user->is_active);

        $this->patchJson(route('tenant.status'), ['status_operasional' => 'aktif'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_operasional');
    }

    public function test_tenant_can_create_edit_and_remove_menu(): void
    {
        $tenant = $this->createTenant();
        $this->actingAs($tenant->user)->get(route('tenant.menu.index'))
            ->assertOk()->assertSee('Belum ada menu');

        $this->get(route('tenant.menu.create'))->assertOk()->assertSee('Tambah Menu');

        $this->post(route('tenant.menu.store'), [
            'nama_menu' => 'Es teh',
            'harga' => '10000.25',
            'kategori' => 'Minuman',
            'deskripsi' => 'Teh melati',
            'is_active' => false,
        ])->assertRedirect(route('tenant.menu.index'))->assertSessionHas('success');

        $menu = $tenant->menus()->sole();
        $this->assertTrue($menu->is_active);
        $this->assertTrue($menu->is_tersedia);
        $this->assertSame('10000.25', $menu->harga);
        $this->get(route('tenant.menu.edit', $menu))->assertOk()->assertSee('Es teh');

        $this->put(route('tenant.menu.update', $menu), ['nama_menu' => 'Teh hangat', 'harga' => '9000'])
            ->assertRedirect(route('tenant.menu.index'));
        $this->assertSame('9000.00', $menu->refresh()->harga);
        $this->get(route('tenant.menu.index'))->assertOk()->assertSee('Teh hangat');

        $this->delete(route('tenant.menu.destroy', $menu))->assertRedirect(route('tenant.menu.index'));
        $this->assertFalse($menu->refresh()->is_active);
        $this->get(route('tenant.menu.index'))->assertOk()->assertDontSee('Teh hangat');
        $this->get(route('tenant.menu.edit', $menu))->assertNotFound();
        $this->patchJson(route('tenant.menu.availability', $menu), ['is_tersedia' => true])->assertNotFound();
    }

    public function test_invalid_menu_input_is_rejected(): void
    {
        $tenant = $this->createTenant();
        $this->actingAs($tenant->user)->postJson(route('tenant.menu.store'), [
            'nama_menu' => str_repeat('a', 151),
            'harga' => '-0.999',
            'kategori' => str_repeat('a', 51),
            'deskripsi' => [],
            'foto' => UploadedFile::fake()->create('menu.pdf', 10, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['nama_menu', 'harga', 'kategori', 'deskripsi', 'foto']);

        $this->assertFalse($tenant->menus()->exists());
    }

    public function test_tenant_can_change_availability(): void
    {
        $tenant = $this->createTenant();
        $menu = $this->createMenu($tenant);

        $this->actingAs($tenant->user)
            ->patchJson(route('tenant.menu.availability', $menu), ['is_tersedia' => false])
            ->assertOk();

        $this->assertFalse($menu->refresh()->is_tersedia);
        $this->get(route('tenant.menu.index'))->assertOk()->assertSee('Tidak tersedia');

        $this->patchJson(route('tenant.menu.availability', $menu), ['is_tersedia' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('is_tersedia');
        $this->patchJson(route('tenant.menu.availability', $menu), ['is_tersedia' => true])->assertOk();
        $this->assertTrue($menu->refresh()->is_tersedia);
    }

    public function test_tenant_can_upload_replace_and_remove_a_menu_photo(): void
    {
        Storage::fake('public');
        $tenant = $this->createTenant();
        $data = ['nama_menu' => 'Nasi goreng', 'harga' => 22000];
        $this->actingAs($tenant->user)->post(route('tenant.menu.store'), $data + [
            'foto' => UploadedFile::fake()->image('nasi.png'),
        ])->assertRedirect(route('tenant.menu.index'));

        $menu = $tenant->menus()->sole();
        $original = $menu->foto;
        Storage::disk('public')->assertExists($original);
        $this->get(route('tenant.menu.index'))->assertOk()->assertSee(Storage::disk('public')->url($original));

        $this->put(route('tenant.menu.update', $menu), $data)->assertRedirect(route('tenant.menu.index'));
        $this->assertSame($original, $menu->refresh()->foto);

        $this->put(route('tenant.menu.update', $menu), $data + [
            'foto' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('tenant.menu.index'));
        $replacement = $menu->refresh()->foto;
        Storage::disk('public')->assertExists($replacement);
        Storage::disk('public')->assertMissing($original);

        $this->put(route('tenant.menu.update', $menu), $data + ['hapus_foto' => '1'])
            ->assertRedirect(route('tenant.menu.index'));
        $this->assertNull($menu->refresh()->foto);
        Storage::disk('public')->assertMissing($replacement);
    }

    public function test_menu_access_is_scoped_to_owner(): void
    {
        $tenant = $this->createTenant();
        $otherTenant = $this->createTenant();
        $otherMenu = $this->createMenu($otherTenant);
        $data = ['nama_menu' => 'Menu baru', 'harga' => 12000];

        $this->actingAs($tenant->user)->get(route('tenant.menu.index'))
            ->assertOk()->assertDontSee($otherMenu->nama_menu);
        $this->get(route('tenant.menu.edit', $otherMenu))->assertForbidden();
        $this->putJson(route('tenant.menu.update', $otherMenu), $data)->assertForbidden();
        $this->patchJson(route('tenant.menu.availability', $otherMenu), ['is_tersedia' => false])->assertForbidden();
        $this->deleteJson(route('tenant.menu.destroy', $otherMenu))->assertForbidden();
        $this->postJson(route('tenant.menu.store'), $data + ['id_tenant' => $otherTenant->getKey()])
            ->assertForbidden();

        $this->assertTrue($otherMenu->refresh()->is_active);
        $this->assertTrue($otherMenu->is_tersedia);
        $this->assertSame('Kopi susu', $otherMenu->nama_menu);
    }

    public function test_price_update_and_menu_removal_preserve_order_snapshot(): void
    {
        $tenant = $this->createTenant();
        $menu = $this->createMenu($tenant);
        $meja = Meja::create(['nomor_meja' => 'T-MENU-01']);
        $order = Order::create([
            'kode_order' => 'TENANT-TEST',
            'id_meja' => $meja->getKey(),
            'metode_pembayaran' => Order::METODE_TUNAI,
            'waktu_pesan' => now(),
        ]);
        $subOrder = SubOrder::create([
            'id_order' => $order->getKey(),
            'id_tenant' => $tenant->getKey(),
            'kode_suborder' => 'SUB-TENANT-TEST',
        ]);
        $detail = OrderDetail::create([
            'id_suborder' => $subOrder->getKey(),
            'id_menu' => $menu->getKey(),
            'nama_menu' => $menu->nama_menu,
            'harga_satuan' => $menu->harga,
            'jumlah' => 1,
            'subtotal' => $menu->harga,
        ]);

        $this->actingAs($tenant->user)->put(route('tenant.menu.update', $menu), [
            'nama_menu' => 'Kopi susu baru',
            'harga' => 17000,
        ])->assertRedirect(route('tenant.menu.index'));
        $this->delete(route('tenant.menu.destroy', $menu))->assertRedirect(route('tenant.menu.index'));

        $this->assertFalse($menu->refresh()->is_active);
        $this->assertFalse($menu->is_tersedia);
        $this->assertDatabaseHas('order_details', [
            'id_detail' => $detail->getKey(),
            'id_menu' => $menu->getKey(),
            'nama_menu' => 'Kopi susu',
            'harga_satuan' => '15000.00',
            'subtotal' => '15000.00',
        ]);
    }

    public function test_production_requires_an_active_tenant_account_and_profile(): void
    {
        $this->app->instance('env', 'production');
        $this->patchJson(route('tenant.status'), ['status_operasional' => 'buka'])->assertStatus(419);

        $this->withSession(['_token' => 'tenant-csrf-test'])
            ->withHeader('X-CSRF-TOKEN', 'tenant-csrf-test');
        $tenant = $this->createTenant();

        $this->get(route('tenant.menu.index'))->assertRedirect(route('login'));
        $this->patchJson(route('tenant.status'), ['status_operasional' => 'buka'])->assertUnauthorized();

        $pengelola = User::factory()->create(['role' => 'pengelola', 'is_active' => true]);
        $this->actingAs($pengelola)->get(route('tenant.menu.index'))->assertForbidden();

        $tenant->update(['is_active' => false]);
        $this->actingAs($tenant->user)->get(route('tenant.menu.index'))->assertForbidden();

        $tenant->user->update(['is_active' => false]);
        $this->actingAs($tenant->user)->patchJson(route('tenant.status'), ['status_operasional' => 'buka'])
            ->assertForbidden();
    }

    public function test_tenant_riwayat_paginates_while_preserving_total_summary(): void
    {
        $tenant = $this->createTenant();
        $meja = Meja::create([
            'nomor_meja' => 'M-RW-' . strtoupper(substr(uniqid(), -4)),
            'kapasitas' => 4,
            'status' => Meja::STATUS_AKTIF,
        ]);

        for ($i = 1; $i <= 16; $i++) {
            $kodeOrder = 'ORD-RW-' . strtoupper(substr(uniqid(), -6)) . '-' . $i;
            $order = Order::create([
                'kode_order' => $kodeOrder,
                'id_meja' => $meja->id_meja,
                'nama_pembeli' => 'Pembeli ' . $i,
                'metode_pembayaran' => Order::METODE_QRIS,
                'total_harga' => 10000,
                'status_pembayaran' => Order::STATUS_SUDAH_DIBAYAR,
                'waktu_pesan' => now(),
            ]);

            SubOrder::create([
                'id_order' => $order->id_order,
                'id_tenant' => $tenant->id_tenant,
                'kode_suborder' => 'SUB-' . $kodeOrder . '-T' . $tenant->id_tenant,
                'subtotal' => 10000,
                'status_pembayaran' => SubOrder::STATUS_PEMBAYARAN_SUDAH,
                'status_pesanan' => SubOrder::STATUS_PESANAN_SELESAI,
            ]);
        }

        $page1 = $this->actingAs($tenant->user)->get(route('tenant.riwayat'));
        $page1->assertOk()
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('160.000')
            ->assertSee('16');

        $page2 = $this->actingAs($tenant->user)->get(route('tenant.riwayat', ['page' => 2]));
        $page2->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('160.000');
    }

    private function createTenant(): Tenant
    {
        $user = User::factory()->create(['role' => 'tenant', 'is_active' => true]);

        return $user->tenant()->create([
            'nama_tenant' => $user->name,
            'status_operasional' => 'tutup',
            'is_active' => true,
        ]);
    }

    private function createMenu(Tenant $tenant): Menu
    {
        return $tenant->menus()->create(['nama_menu' => 'Kopi susu', 'harga' => 15000])->refresh();
    }
}
