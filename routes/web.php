<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Pembeli\CartController;
use App\Http\Controllers\Pembeli\PembeliController;
use App\Http\Controllers\Pembeli\PesananController;
use App\Http\Controllers\Pengelola\DashboardController as PengelolaDashboardController;
use App\Http\Controllers\Pengelola\MejaController as PengelolaMejaController;
use App\Http\Controllers\Pengelola\TenantController as PengelolaTenantController;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboardController;
use App\Http\Controllers\Tenant\MenuController as TenantMenuController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('pembeli.scan-info');
});

/*
|--------------------------------------------------------------------------
| Autentikasi Terpadu (Pengelola & Tenant)
|--------------------------------------------------------------------------
| Pembeli tidak memerlukan login. Login berbasis username (termasuk format
| email) dengan redirect otomatis sesuai role.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Modul Pengelola (Dilindungi auth + role:pengelola)
|--------------------------------------------------------------------------
*/
Route::prefix('pengelola')
    ->name('pengelola.')
    ->middleware(['auth', 'role:pengelola'])
    ->group(function () {
        Route::get('/dashboard', [PengelolaDashboardController::class, 'index'])
            ->name('dashboard');

        // CRUD Tenant & Akun (soft-deactivation, tanpa hard delete)
        Route::prefix('tenants')->name('tenants.')->group(function () {
            Route::get('/', [PengelolaTenantController::class, 'index'])->name('index');
            Route::get('/create', [PengelolaTenantController::class, 'create'])->name('create');
            Route::post('/', [PengelolaTenantController::class, 'store'])->name('store');
            Route::get('/{tenant}/edit', [PengelolaTenantController::class, 'edit'])
                ->name('edit')
                ->whereNumber('tenant');
            Route::put('/{tenant}', [PengelolaTenantController::class, 'update'])
                ->name('update')
                ->whereNumber('tenant');
            Route::patch('/{tenant}/toggle-status', [PengelolaTenantController::class, 'toggleStatus'])
                ->name('toggle-status')
                ->whereNumber('tenant');
        });

        // CRUD Meja & QR Code
        Route::prefix('meja')->name('meja.')->group(function () {
            Route::get('/', [PengelolaMejaController::class, 'index'])->name('index');
            Route::get('/create', [PengelolaMejaController::class, 'create'])->name('create');
            Route::post('/', [PengelolaMejaController::class, 'store'])->name('store');
            Route::get('/{meja}/edit', [PengelolaMejaController::class, 'edit'])
                ->name('edit')
                ->whereNumber('meja');
            Route::put('/{meja}', [PengelolaMejaController::class, 'update'])
                ->name('update')
                ->whereNumber('meja');
            Route::post('/{meja}/qr/regenerate', [PengelolaMejaController::class, 'regenerateQr'])
                ->name('qr.regenerate')
                ->whereNumber('meja');
            Route::get('/{meja}/qr/preview', [PengelolaMejaController::class, 'previewQr'])
                ->name('qr.preview')
                ->whereNumber('meja');
            Route::get('/{meja}/qr/download', [PengelolaMejaController::class, 'downloadQr'])
                ->name('qr.download')
                ->whereNumber('meja');
        });
    });

/*
|--------------------------------------------------------------------------
| Modul Tenant (Dilindungi auth + role:tenant + tenant.owner)
|--------------------------------------------------------------------------
*/
Route::prefix('tenant')
    ->name('tenant.')
    ->middleware(['auth', 'role:tenant', 'tenant.owner'])
    ->group(function () {
        Route::get('/dashboard', [TenantDashboardController::class, 'index'])
            ->name('dashboard');
        Route::patch('/status-operasional', [TenantDashboardController::class, 'updateStatus'])->name('status');
        Route::get('/pesanan', [TenantDashboardController::class, 'pesanan'])->name('pesanan');
        Route::get('/riwayat-transaksi', [TenantDashboardController::class, 'riwayat'])->name('riwayat');

        Route::resource('menu', TenantMenuController::class)->except('show')->parameters(['menu' => 'menu']);
        Route::patch('/menu/{menu}/ketersediaan', [TenantMenuController::class, 'updateAvailability'])
            ->whereNumber('menu')
            ->name('menu.availability');

        Route::get('/profil/{tenant}', [TenantDashboardController::class, 'showProfil'])
            ->name('profil')
            ->whereNumber('tenant');
    });

/*
|--------------------------------------------------------------------------
| Modul Pembeli
|--------------------------------------------------------------------------
| Sprint 1: katalog tenant dan menu.
| Sprint 2: keranjang multi-tenant berbasis session.
| Sprint 3: validasi QR meja via MejaQrService & identitas pelanggan tanpa login.
| Checkout dan pembayaran akan ditambahkan pada Sprint 4 (Anggota 4).
*/
Route::get('/scan-qr', [PembeliController::class, 'scanInfo'])
    ->name('pembeli.scan-info');

Route::get('/meja-tidak-tersedia', [PembeliController::class, 'mejaTidakTersedia'])
    ->name('pembeli.meja-tidak-tersedia');

Route::get('/meja', function () {
    return redirect()
        ->route('pembeli.scan-info')
        ->with('error', 'Token QR meja tidak boleh kosong. Silakan pindai ulang QR Code pada meja.');
});

Route::get('/meja/{token}', [PembeliController::class, 'scanMeja'])
    ->name('pembeli.meja')
    ->where('token', '.*');

Route::get('/identitas', [PembeliController::class, 'showIdentitas'])
    ->name('pembeli.identitas');

Route::post('/identitas', [PembeliController::class, 'storeIdentitas'])
    ->name('pembeli.identitas.store');

Route::middleware('pembeli.context')->group(function () {
    Route::prefix('menu')->name('pembeli.')->group(function () {
        Route::get('/', [PembeliController::class, 'index'])->name('index');
        Route::get('/tenant/{id_tenant}', [PembeliController::class, 'showTenant'])
            ->name('tenant')
            ->whereNumber('id_tenant');
        Route::get('/tenant/{id_tenant}/menu/{id_menu}', [PembeliController::class, 'showMenu'])
            ->name('menu.detail')
            ->whereNumber(['id_tenant', 'id_menu']);
    });

    Route::prefix('keranjang')->name('pembeli.')->group(function () {
        Route::get('/', [CartController::class, 'index'])->name('keranjang');
        Route::post('/tambah', [CartController::class, 'tambah'])->name('keranjang.tambah');
        Route::patch('/jumlah', [CartController::class, 'setJumlah'])->name('keranjang.jumlah');
        Route::delete('/hapus', [CartController::class, 'hapus'])->name('keranjang.hapus');
        Route::patch('/catatan', [CartController::class, 'updateCatatan'])->name('keranjang.catatan');
        Route::delete('/', [CartController::class, 'kosongkan'])->name('keranjang.kosongkan');
    });

    Route::prefix('pesanan')->name('pembeli.')->group(function () {
        Route::get('/', [PesananController::class, 'index'])->name('pesanan');
        Route::get('/riwayat', [PesananController::class, 'riwayat'])->name('pesanan.riwayat');
    });
});

require __DIR__.'/order_payment.php';
