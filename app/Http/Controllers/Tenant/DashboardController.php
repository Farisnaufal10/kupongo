<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Services\OrderPayment\CashPaymentService;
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

    public function pesanan(Request $request, CashPaymentService $cashPaymentService): View
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('current_tenant');
        $subOrders = $cashPaymentService->getTenantPaymentQueue((int) $tenant->id_tenant);

        return view('tenant.pesanan', [
            'tenant' => $tenant,
            'subOrders' => $subOrders,
        ]);
    }

    public function riwayat(Request $request): View
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('current_tenant');

        $baseQuery = SubOrder::query()
            ->where('id_tenant', $tenant->id_tenant)
            ->where('status_pembayaran', SubOrder::STATUS_PEMBAYARAN_SUDAH);

        $summary = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(subtotal), 0) as total_omzet')
            ->first();

        $riwayat = $baseQuery
            ->with(['order.meja'])
            ->orderByDesc('id_suborder')
            ->paginate(15);

        return view('tenant.riwayat', [
            'tenant' => $tenant,
            'riwayat' => $riwayat,
            'totalTransaksiLunas' => (int) ($summary->total_transaksi ?? 0),
            'totalOmzet' => (float) ($summary->total_omzet ?? 0),
        ]);
    }
}
