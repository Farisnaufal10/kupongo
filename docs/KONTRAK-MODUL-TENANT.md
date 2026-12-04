# Kontrak Modul Tenant

## Identitas dan data bersama

| Data | Kontrak |
| --- | --- |
| Tenant | `tenants.id_tenant` adalah identitas tenant. `tenants.id_user` mengaitkannya dengan akun. `nama_tenant` digunakan untuk tampilan. |
| Operasional | `tenants.status_operasional` berisi `buka` atau `tutup`. Gunakan bersama `tenants.is_active` saat memeriksa apakah tenant menerima pesanan. Status aktif profil dan akun dikelola oleh Pengelola. |
| Menu | `menu.id_menu` adalah identitas menu. `menu.id_tenant` menunjukkan pemiliknya. `nama_menu`, `kategori`, dan `deskripsi` menyediakan informasi katalog. |
| Harga | `menu.harga` menggunakan DECIMAL(12,2) dalam rupiah. Order membaca harga terbaru di server saat checkout dan menyimpan snapshot `nama_menu` serta `harga_satuan` pada `order_details`. |
| Ketersediaan | `menu.is_tersedia` adalah boolean ketersediaan. Pembeli dan Order memeriksa juga `menu.is_active` serta status tenant. |
| Penghapusan | Menu dinonaktifkan dengan `is_active = false` dan `is_tersedia = false`. Baris menu, foreign key, dan snapshot pesanan tetap tersimpan. |
| Foto | `menu.foto` dapat bernilai null. Unggahan baru berupa path relatif disk Laravel `public` dengan format `menu/{id_tenant}/{nama-acak}.{ekstensi}`. Gunakan URL dari disk `public`. Jalankan `php artisan storage:link` untuk penyajian file lokal. |
| Stok | Skema belum memiliki kolom jumlah stok. Ketersediaan diatur secara manual. |

## Autentikasi dan otorisasi

Route web memakai sesi autentikasi yang sudah tersedia, middleware `auth`, `role:tenant`, dan `tenant.owner`. Akun dan profil tenant harus aktif. Middleware menyediakan model tenant pada atribut request `current_tenant`. Gunakan relasi `$tenant->menus()` untuk membatasi query. Parameter `{menu}` mengikat model berdasarkan `id_menu` dan diperiksa kepemilikannya. Sertakan token CSRF untuk operasi tulis. Akun uji dibuat lewat factory atau melalui fixture lokal pengelola.

## Route

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | /tenant/dashboard | tenant.dashboard |
| GET | /tenant/profil/{tenant} | tenant.profil |
| PATCH | /tenant/status-operasional | tenant.status |
| GET | /tenant/menu | tenant.menu.index |
| GET | /tenant/menu/create | tenant.menu.create |
| POST | /tenant/menu | tenant.menu.store |
| GET | /tenant/menu/{menu}/edit | tenant.menu.edit |
| PUT/PATCH | /tenant/menu/{menu} | tenant.menu.update |
| DELETE | /tenant/menu/{menu} | tenant.menu.destroy |
| PATCH | /tenant/menu/{menu}/ketersediaan | tenant.menu.availability |
| GET | /tenant/pesanan | tenant.pesanan |
| GET | /tenant/riwayat-transaksi | tenant.riwayat |

Kirim JSON `{"status_operasional":"buka"}` atau `{"status_operasional":"tutup"}` ke route status toko, dan `{"is_tersedia":true}` atau `{"is_tersedia":false}` ke route ketersediaan. Respons sukses berisi `message`. Gunakan header `Accept: application/json` agar kesalahan validasi dikembalikan sebagai JSON. Akses lintas tenant ditolak dengan 403.

Form menu mengirim `nama_menu` dan `harga`, dengan `kategori`, `deskripsi`, dan `foto` opsional. Foto menerima JPG, PNG, atau WebP maksimal 2 MB. Form edit dapat mengirim `hapus_foto=1` untuk menghapus foto tanpa pengganti. Gunakan multipart POST dengan `_method=PUT` untuk update yang menyertakan file.

## Integrasi berikutnya

Pesanan dan Riwayat Transaksi sementara menampilkan halaman informasi. Pesanan nyata membutuhkan integrasi sub-order dan status pembayaran dengan modul Order & Payment. Pada checkout, modul Order perlu memvalidasi ulang identitas menu, harga, ketersediaan dan status operasional di server karena data tersebut dapat berubah setelah pembeli membuka katalog.
