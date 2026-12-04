<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('tenant.dashboard', ['tenant' => $request->attributes->get('current_tenant')]);
    }

    public function showProfil(Request $request, Tenant $tenant): View
    {
        return $this->index($request);
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status_operasional' => ['required', Rule::in([
                Tenant::STATUS_OPERASIONAL_BUKA,
                Tenant::STATUS_OPERASIONAL_TUTUP,
            ])],
        ]);

        $tenant = $request->attributes->get('current_tenant');
        Tenant::whereKey($tenant->getKey())->update($data);

        return response()->json(['message' => 'Status operasional toko berhasil disimpan.']);
    }

    public function pesanan(Request $request): View
    {
        return view('tenant.placeholder', [
            'tenant' => $request->attributes->get('current_tenant'),
            'title' => 'Pesanan',
            'description' => 'Pesanan akan muncul setelah modul pemesanan terhubung.',
        ]);
    }

    public function riwayat(Request $request): View
    {
        return view('tenant.placeholder', [
            'tenant' => $request->attributes->get('current_tenant'),
            'title' => 'Riwayat Transaksi',
            'description' => 'Riwayat akan tersedia setelah modul pembayaran terhubung.',
        ]);
    }
}
