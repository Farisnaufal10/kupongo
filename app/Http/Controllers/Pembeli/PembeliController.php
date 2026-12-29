<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Tenant;
use App\Services\MejaQrService;
use App\Services\Pembeli\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembeliController extends Controller
{
    public function __construct(
        private readonly MejaQrService $qrService,
        private readonly CartService $cart,
    ) {}

    /**
     * Halaman informasi untuk memindai QR Code meja sebelum memesan.
     */
    public function scanInfo(Request $request): View
    {
        $session = $request->session();
        $activeMeja = $this->qrService->resolveActiveMejaFromSession($session);

        if (! $activeMeja) {
            $session->forget('nama_pembeli');
        }

        $namaPembeli = trim((string) $session->get('nama_pembeli', ''));

        return view('pembeli.scan-info', [
            'activeMeja' => $activeMeja,
            'namaPembeli' => $namaPembeli,
        ]);
    }

    /**
     * Halaman pemberitahuan ketika QR meja yang dipindai berstatus tidak_aktif.
     */
    public function mejaTidakTersedia(Request $request): View
    {
        $session = $request->session();
        $activeMeja = $this->qrService->resolveActiveMejaFromSession($session);
        $namaPembeli = trim((string) $session->get('nama_pembeli', ''));

        return view('pembeli.meja-tidak-tersedia', [
            'activeMeja' => $activeMeja,
            'namaPembeli' => $namaPembeli,
        ]);
    }

    /**
     * Validasi token QR meja dari hasil scan dan kelola sesi meja pembeli.
     */
    public function scanMeja(string $token, Request $request): RedirectResponse
    {
        $result = $this->qrService->validateToken($token);

        if (! $result['valid'] || ! $result['model'] instanceof Meja) {
            if ($result['reason'] === MejaQrService::REASON_MEJA_TIDAK_AKTIF) {
                return redirect()->route('pembeli.meja-tidak-tersedia');
            }

            return redirect()
                ->route('pembeli.scan-info')
                ->with('error', $result['message']);
        }

        $scannedMeja = $result['model'];
        $session = $request->session();
        $existingMeja = $this->qrService->resolveActiveMejaFromSession($session);
        $normalizedToken = trim($token);

        // 1. Scan ulang meja yang sama: pertahankan nama pembeli dan keranjang
        if ($existingMeja !== null && (int) $existingMeja->id_meja === (int) $scannedMeja->id_meja) {
            $this->qrService->storeSessionContext($session, $scannedMeja, $normalizedToken);

            $namaPembeli = trim((string) $session->get('nama_pembeli', ''));
            if ($namaPembeli !== '' && mb_strlen($namaPembeli) >= 2 && mb_strlen($namaPembeli) <= 100) {
                return redirect()
                    ->route('pembeli.index')
                    ->with('success', "Meja {$scannedMeja->nomor_meja} terverifikasi kembali. Selamat melanjutkan pesanan.");
            }

            return redirect()->route('pembeli.identitas');
        }

        // 2. Tolak perpindahan ke meja berbeda selama sesi meja masih aktif, meskipun keranjang kosong
        if ($existingMeja !== null) {
            $targetRoute = ! $this->cart->isEmpty() ? 'pembeli.keranjang' : 'pembeli.index';
            $namaPembeli = trim((string) $session->get('nama_pembeli', ''));
            if ($targetRoute === 'pembeli.index' && ($namaPembeli === '' || mb_strlen($namaPembeli) < 2 || mb_strlen($namaPembeli) > 100)) {
                $targetRoute = 'pembeli.identitas';
            }

            return redirect()
                ->route($targetRoute)
                ->with('error', "Tidak dapat berpindah ke Meja {$scannedMeja->nomor_meja} selama sesi Meja {$existingMeja->nomor_meja} masih aktif.");
        }

        // 3. Scan meja baru (belum memiliki sesi meja aktif)
        if (! $this->cart->isEmpty()) {
            $this->cart->kosongkan();
        }

        $this->qrService->storeSessionContext($session, $scannedMeja, $normalizedToken);
        $session->forget('nama_pembeli');

        return redirect()
            ->route('pembeli.identitas')
            ->with('success', "Meja {$scannedMeja->nomor_meja} terverifikasi. Silakan masukkan nama Anda.");
    }

    /**
     * Tampilkan form input nama pelanggan setelah QR meja tervalidasi.
     */
    public function showIdentitas(Request $request): View|RedirectResponse
    {
        $session = $request->session();
        $meja = $this->qrService->resolveActiveMejaFromSession($session);

        if (! $meja) {
            $session->forget('nama_pembeli');

            return redirect()
                ->route('pembeli.scan-info')
                ->with('error', 'Sesi meja belum aktif atau tidak valid. Silakan pindai QR Code pada meja terlebih dahulu.');
        }

        return view('pembeli.identitas', [
            'meja' => $meja,
            'namaPembeli' => (string) $session->get('nama_pembeli', ''),
        ]);
    }

    /**
     * Validasi ulang sesi meja dan simpan nama pelanggan ke session.
     */
    public function storeIdentitas(Request $request): RedirectResponse
    {
        $session = $request->session();
        $meja = $this->qrService->resolveActiveMejaFromSession($session);

        if (! $meja) {
            $session->forget('nama_pembeli');

            return redirect()
                ->route('pembeli.scan-info')
                ->with('error', 'Sesi meja tidak valid atau meja sudah dinonaktifkan. Silakan pindai QR Code meja terlebih dahulu.');
        }

        $rawNama = $request->input('nama_pembeli');
        if (is_string($rawNama)) {
            $request->merge([
                'nama_pembeli' => preg_replace('/\s+/', ' ', trim($rawNama)),
            ]);
        }

        $validated = $request->validate([
            'nama_pembeli' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'nama_pembeli.required' => 'Nama pelanggan wajib diisi.',
            'nama_pembeli.string' => 'Format nama pelanggan tidak valid.',
            'nama_pembeli.min' => 'Nama pelanggan minimal 2 karakter.',
            'nama_pembeli.max' => 'Nama pelanggan maksimal 100 karakter.',
        ]);

        $session->put('nama_pembeli', $validated['nama_pembeli']);

        return redirect()
            ->route('pembeli.index')
            ->with('success', "Selamat datang, {$validated['nama_pembeli']}. Anda memesan dari Meja {$meja->nomor_meja}.");
    }
    /**
     * Tampilkan halaman utama pembeli (daftar tenant dan menu pilihan).
     *
     * Hanya tenant dengan is_active = true yang ditampilkan.
     * Mendukung parameter pencarian ?q= untuk mencari tenant atau menu.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $kategori = strtolower(trim((string) $request->query('kategori', 'semua')));
        if (! in_array($kategori, ['semua', 'makanan', 'minuman'], true)) {
            $kategori = 'semua';
        }

        $tenantsQuery = Tenant::where('is_active', true)
            ->with(['menus' => function ($query) {
                $query->where('is_active', true)
                    ->select('id_menu', 'id_tenant', 'nama_menu', 'kategori');
            }])
            ->withCount(['menus as menu_tersedia_count' => function ($query) {
                $query->where('is_active', true)->where('is_tersedia', true);
            }])
            ->orderBy('nama_tenant');

        if ($search !== '') {
            $tenantsQuery->where(function ($q) use ($search) {
                $q->where('nama_tenant', 'like', "%{$search}%")
                  ->orWhereHas('menus', function ($mq) use ($search) {
                      $mq->where('is_active', true)
                         ->where('nama_menu', 'like', "%{$search}%");
                  });
            });
        }

        if ($kategori !== 'semua') {
            $tenantsQuery->whereHas('menus', function ($mq) use ($kategori) {
                $mq->where('is_active', true)
                   ->whereRaw('LOWER(TRIM(kategori)) = ?', [$kategori]);
            });
        }

        $tenants = $tenantsQuery->get();

        return view('pembeli.index', compact('tenants', 'search', 'kategori'));
    }

    /**
     * Tampilkan katalog menu untuk satu tenant.
     *
     * Hanya menu dengan is_active = true yang dimuat.
     * Jika tenant tidak aktif atau tidak ditemukan, kembalikan 404.
     */
    public function showTenant(int $id_tenant, Request $request)
    {
        $tenant = Tenant::where('id_tenant', $id_tenant)
            ->where('is_active', true)
            ->firstOrFail();

        $search = trim((string) $request->query('q', ''));

        $menusQuery = $tenant->menus()
            ->where('is_active', true)
            ->orderByRaw('is_tersedia DESC')
            ->orderBy('nama_menu');

        if ($search !== '') {
            $menusQuery->where('nama_menu', 'like', "%{$search}%");
        }

        $menus = $menusQuery->get();
        $tenantBuka = $tenant->isBuka();

        return view('pembeli.tenant', compact('tenant', 'menus', 'tenantBuka', 'search'));
    }

    /**
     * Tampilkan halaman Detail Menu khusus dalam konteks Tenant pemiliknya.
     *
     * Menu dari tenant lain atau menu/tenant tidak aktif mengembalikan 404.
     */
    public function showMenu(int $id_tenant, int $id_menu, Request $request): View
    {
        $tenant = Tenant::where('id_tenant', $id_tenant)
            ->where('is_active', true)
            ->firstOrFail();

        $menu = $tenant->menus()
            ->where('id_menu', $id_menu)
            ->where('is_active', true)
            ->firstOrFail();

        $tenantBuka = $tenant->isBuka();
        $bisaDipesan = $tenantBuka && $menu->is_tersedia;

        $searchQuery = trim((string) $request->query('q', ''));
        $backUrl = $searchQuery !== ''
            ? route('pembeli.tenant', ['id_tenant' => $tenant->id_tenant, 'q' => $searchQuery])
            : route('pembeli.tenant', $tenant->id_tenant);

        return view('pembeli.menu-detail', compact('tenant', 'menu', 'tenantBuka', 'bisaDipesan', 'backUrl'));
    }
}
