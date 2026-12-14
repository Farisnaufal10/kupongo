<?php

namespace App\Http\Controllers\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Services\OrderPayment\CashPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TenantOrderWebController extends Controller
{
    public function __construct(
        private readonly CashPaymentService $cashPaymentService,
    ) {}

    public function confirmCash(Request $request, SubOrder $subOrder): RedirectResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('current_tenant');

        try {
            $this->cashPaymentService->confirmSubOrderPayment(
                idSubOrder: (int) $subOrder->id_suborder,
                actorTenantId: (int) $tenant->id_tenant,
                receivedAmount: $subOrder->subtotal,
                idempotencyKey: (string) Str::uuid(),
                catatan: 'Konfirmasi tunai melalui panel Tenant.'
            );

            return redirect()
                ->route('tenant.pesanan')
                ->with('success', "Pembayaran tunai {$subOrder->kode_suborder} berhasil dikonfirmasi lunas.");
        } catch (OrderPaymentException $e) {
            return redirect()
                ->route('tenant.pesanan')
                ->with('error', $e->getMessage());
        }
    }

    public function updateKitchenStatus(Request $request, SubOrder $subOrder): RedirectResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('current_tenant');

        $validated = $request->validate([
            'status_pesanan' => ['required', Rule::in([
                SubOrder::STATUS_PESANAN_DIPROSES,
                SubOrder::STATUS_PESANAN_SIAP,
                SubOrder::STATUS_PESANAN_SELESAI,
            ])],
        ]);

        $targetStatus = $validated['status_pesanan'];

        $error = DB::transaction(function () use ($subOrder, $tenant, $targetStatus) {
            $locked = SubOrder::query()
                ->where('id_suborder', $subOrder->id_suborder)
                ->lockForUpdate()
                ->first();

            if (! $locked || (int) $locked->id_tenant !== (int) $tenant->id_tenant) {
                return 'Sub-order tidak ditemukan untuk tenant ini.';
            }

            if ($locked->status_pembayaran !== SubOrder::STATUS_PEMBAYARAN_SUDAH) {
                return 'Pembayaran sub-order belum lunas, status pengerjaan belum dapat dilanjutkan.';
            }

            $allowedNext = match ($locked->status_pesanan) {
                SubOrder::STATUS_PESANAN_MENUNGGU => [SubOrder::STATUS_PESANAN_DIPROSES],
                SubOrder::STATUS_PESANAN_DIPROSES => [SubOrder::STATUS_PESANAN_SIAP],
                SubOrder::STATUS_PESANAN_SIAP => [SubOrder::STATUS_PESANAN_SELESAI],
                default => [],
            };

            if (! in_array($targetStatus, $allowedNext, true)) {
                return 'Transisi status pengerjaan tidak valid.';
            }

            $locked->status_pesanan = $targetStatus;
            if ($targetStatus === SubOrder::STATUS_PESANAN_SELESAI) {
                $locked->waktu_selesai = now();
            }
            $locked->save();

            return null;
        });

        if ($error !== null) {
            return redirect()->route('tenant.pesanan')->with('error', $error);
        }

        return redirect()
            ->route('tenant.pesanan')
            ->with('success', "Status pesanan {$subOrder->kode_suborder} diperbarui.");
    }
}
