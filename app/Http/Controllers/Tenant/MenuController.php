<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\SaveMenuRequest;
use App\Models\Menu;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $request->attributes->get('current_tenant');
        $menus = $tenant->menus()->where('is_active', true)->orderBy('nama_menu')->orderBy('id_menu')->paginate(12);

        return view('tenant.menu.index', compact('tenant', 'menus'));
    }

    public function create(Request $request): View
    {
        return view('tenant.menu.form', [
            'tenant' => $request->attributes->get('current_tenant'),
            'menu' => new Menu,
        ]);
    }

    public function store(SaveMenuRequest $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function edit(Request $request, Menu $menu): View
    {
        abort_unless($menu->is_active, 404);

        return view('tenant.menu.form', [
            'tenant' => $request->attributes->get('current_tenant'),
            'menu' => $menu,
        ]);
    }

    public function update(SaveMenuRequest $request, Menu $menu): RedirectResponse
    {
        return $this->save($request, $menu);
    }

    public function destroy(Request $request, Menu $menu): RedirectResponse
    {
        $tenant = $request->attributes->get('current_tenant');

        try {
            $tenant->menus()->whereKey($menu->getKey())->update([
                'is_active' => false,
                'is_tersedia' => false,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Menu gagal dihapus. Silakan coba lagi.');
        }

        return redirect()->route('tenant.menu.index')->with('success', 'Menu berhasil dihapus dari katalog.');
    }

    public function updateAvailability(Request $request, Menu $menu): JsonResponse
    {
        $data = $request->validate(['is_tersedia' => ['required', 'boolean']]);
        $tenant = $request->attributes->get('current_tenant');

        DB::transaction(function () use ($tenant, $menu, $data): void {
            $this->lockActiveMenu($tenant, $menu)->update($data);
        });

        return response()->json(['message' => 'Ketersediaan menu berhasil disimpan.']);
    }

    private function save(SaveMenuRequest $request, ?Menu $menu = null): RedirectResponse
    {
        $tenant = $request->attributes->get('current_tenant');
        $data = $request->safe()->only(['nama_menu', 'kategori', 'deskripsi', 'harga']);
        $directory = 'menu/'.$tenant->getKey();
        $newPhoto = null;

        try {
            if ($request->hasFile('foto')) {
                $newPhoto = $request->file('foto')->store($directory, 'public');

                if ($newPhoto === false) {
                    throw new RuntimeException('Gagal menyimpan foto menu.');
                }
            }

            $oldPhoto = DB::transaction(function () use ($tenant, $menu, $data, $newPhoto, $request): ?string {
                if ($menu === null) {
                    $tenant->menus()->create($data + ['foto' => $newPhoto]);

                    return null;
                }

                $current = $this->lockActiveMenu($tenant, $menu);
                $oldPhoto = $current->foto;

                if ($newPhoto || $request->boolean('hapus_foto')) {
                    $data['foto'] = $newPhoto;
                }

                $current->update($data);

                return array_key_exists('foto', $data) ? $oldPhoto : null;
            });
        } catch (Throwable $exception) {
            $this->deleteManagedPhoto($newPhoto ?: null, $directory);

            if ($exception instanceof ModelNotFoundException) {
                throw $exception;
            }

            report($exception);

            return back()->withInput()->with('error', 'Menu gagal disimpan. Silakan coba lagi.');
        }

        $this->deleteManagedPhoto($oldPhoto, $directory);

        return redirect()->route('tenant.menu.index')->with('success', 'Menu berhasil disimpan.');
    }

    private function lockActiveMenu(Tenant $tenant, Menu $menu): Menu
    {
        return $tenant->menus()->where('is_active', true)->lockForUpdate()->findOrFail($menu->getKey());
    }

    private function deleteManagedPhoto(?string $path, string $directory): void
    {
        if ($path === null || ! preg_match('~^'.preg_quote($directory, '~').'/[a-zA-Z0-9]{40}\.(?:jpg|jpeg|png|webp)$~D', $path)) {
            return;
        }

        try {
            if (! Storage::disk('public')->delete($path)) {
                report(new RuntimeException('Gagal membersihkan foto menu.'));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
