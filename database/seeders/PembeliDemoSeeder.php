<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder demo tambahan untuk Modul Pembeli KuponGo.
 *
 * Menambahkan 6 tenant aktif beserta menu masing-masing sehingga total
 * terdapat 8 tenant aktif di katalog Pembeli (melengkapi 2 tenant aktif
 * dari PengelolaDemoSeeder).
 *
 * Jalankan secara eksplisit dengan:
 *   php artisan db:seed --class=PembeliDemoSeeder
 */
class PembeliDemoSeeder extends Seeder
{
    public function run(): void
    {
        $tenantSpecs = [
            [
                'username' => 'ayam_geprek',
                'name' => 'Pemilik Ayam Geprek Nusantara',
                'nama_tenant' => 'Ayam Geprek Nusantara',
                'nomor_kontak' => '081234567811',
                'deskripsi' => 'Ayam geprek renyah dengan sambal bawang ulek segar.',
                'menus' => [
                    [
                        'nama_menu' => 'Ayam Geprek Original',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Ayam goreng tepung renyah digeprek dengan sambal bawang pedas.',
                        'harga' => 22000,
                    ],
                    [
                        'nama_menu' => 'Ayam Geprek Keju',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Ayam geprek pedas dengan taburan keju parut gurih.',
                        'harga' => 27000,
                    ],
                ],
            ],
            [
                'username' => 'mie_pak_jaya',
                'name' => 'Pak Jaya',
                'nama_tenant' => 'Mie Ayam Pak Jaya',
                'nomor_kontak' => '081234567812',
                'deskripsi' => 'Mie ayam kenyal racikan tradisional dengan kaldu gurih.',
                'menus' => [
                    [
                        'nama_menu' => 'Mie Ayam Bakso',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Mie ayam dengan topping ayam kecap dan bakso sapi kenyal.',
                        'harga' => 20000,
                    ],
                    [
                        'nama_menu' => 'Mie Ayam Pangsit Goreng',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Mie ayam lengkap dengan pangsit goreng renyah.',
                        'harga' => 19000,
                    ],
                ],
            ],
            [
                'username' => 'rice_bowl',
                'name' => 'Pengelola Rice Bowl Corner',
                'nama_tenant' => 'Rice Bowl Corner',
                'nomor_kontak' => '081234567813',
                'deskripsi' => 'Sajian nasi mangkuk praktis dengan saus pilihan.',
                'menus' => [
                    [
                        'nama_menu' => 'Chicken Teriyaki Bowl',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Nasi hangat dengan potongan ayam panggang saus teriyaki.',
                        'harga' => 28000,
                    ],
                    [
                        'nama_menu' => 'Beef Blackpepper Bowl',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Irisan daging sapi tumis saus lada hitam di atas nasi hangat.',
                        'harga' => 35000,
                    ],
                ],
            ],
            [
                'username' => 'martabak_88',
                'name' => 'Pengelola Martabak Manis 88',
                'nama_tenant' => 'Martabak Manis 88',
                'nomor_kontak' => '081234567814',
                'deskripsi' => 'Martabak manis lembut berongga dengan topping melimpah.',
                'menus' => [
                    [
                        'nama_menu' => 'Martabak Cokelat Kacang',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Martabak manis klasik dengan meses cokelat dan kacang sangrai.',
                        'harga' => 32000,
                    ],
                    [
                        'nama_menu' => 'Martabak Keju Susu',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Martabak manis gurih dengan parutan keju dan susu kental manis.',
                        'harga' => 36000,
                    ],
                ],
            ],
            [
                'username' => 'fresh_juice',
                'name' => 'Pengelola Fresh Juice Bar',
                'nama_tenant' => 'Fresh Juice Bar',
                'nomor_kontak' => '081234567815',
                'deskripsi' => 'Aneka jus buah segar dan smoothie tanpa pengawet.',
                'menus' => [
                    [
                        'nama_menu' => 'Jus Mangga Segar',
                        'kategori' => 'minuman',
                        'deskripsi' => 'Jus mangga harum manis dingin yang menyegarkan.',
                        'harga' => 16000,
                    ],
                    [
                        'nama_menu' => 'Jus Alpukat Cokelat',
                        'kategori' => 'minuman',
                        'deskripsi' => 'Jus alpukat kental dengan siraman susu cokelat.',
                        'harga' => 18000,
                    ],
                    [
                        'nama_menu' => 'Smoothie Stroberi',
                        'kategori' => 'minuman',
                        'deskripsi' => 'Smoothie stroberi lembut dengan perpaduan yogurt segar.',
                        'harga' => 22000,
                    ],
                ],
            ],
            [
                'username' => 'dimsum_house',
                'name' => 'Pengelola Dimsum House',
                'nama_tenant' => 'Dimsum House',
                'nomor_kontak' => '081234567816',
                'deskripsi' => 'Dimsum kukus hangat dengan saus sambal khas.',
                'menus' => [
                    [
                        'nama_menu' => 'Dimsum Ayam Udang (4 pcs)',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Empat potong siomay kukus isi daging ayam dan udang.',
                        'harga' => 20000,
                    ],
                    [
                        'nama_menu' => 'Hakau Udang (4 pcs)',
                        'kategori' => 'makanan',
                        'deskripsi' => 'Empat potong hakau kulit transparan dengan isian udang utuh.',
                        'harga' => 24000,
                    ],
                ],
            ],
        ];

        DB::transaction(function () use ($tenantSpecs): void {
            foreach ($tenantSpecs as $spec) {
                $user = User::firstOrCreate(
                    ['username' => $spec['username']],
                    [
                        'name' => $spec['name'],
                        'password' => Hash::make('password123'),
                        'role' => 'tenant',
                        'is_active' => true,
                    ]
                );

                $tenant = Tenant::firstOrCreate(
                    ['id_user' => $user->id_user],
                    [
                        'nama_tenant' => $spec['nama_tenant'],
                        'nomor_kontak' => $spec['nomor_kontak'],
                        'deskripsi' => $spec['deskripsi'],
                        'foto' => null,
                        'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
                        'is_active' => true,
                    ]
                );

                foreach ($spec['menus'] as $menuSpec) {
                    Menu::firstOrCreate(
                        [
                            'id_tenant' => $tenant->id_tenant,
                            'nama_menu' => $menuSpec['nama_menu'],
                        ],
                        [
                            'kategori' => $menuSpec['kategori'],
                            'deskripsi' => $menuSpec['deskripsi'],
                            'harga' => $menuSpec['harga'],
                            'foto' => null,
                            'is_tersedia' => true,
                            'is_active' => true,
                        ]
                    );
                }
            }
        });
    }
}
