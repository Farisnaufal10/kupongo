<?php

use App\Http\Controllers\OrderPayment\OrderController;
use App\Http\Controllers\OrderPayment\OrderWebController;
use App\Http\Controllers\OrderPayment\QrisWebhookController;
use App\Http\Controllers\OrderPayment\TenantCashController;
use App\Http\Controllers\OrderPayment\TenantOrderWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Pemesanan & Pembayaran (Anggota 4 — feature/order-payment)
|--------------------------------------------------------------------------
| Menyediakan kontrak endpoint checkout atomik, pelacakan status order,
| konfirmasi pembayaran tunai per sub-order untuk tenant, serta webhook QRIS sandbox.
*/
Route::prefix('order-payment')->name('order-payment.')->group(function () {
    // Kontrak checkout & pelacakan status untuk Pembeli
    Route::post('/checkout', [OrderController::class, 'checkout'])
        ->name('checkout');
    Route::get('/orders/{kodeOrder}', [OrderController::class, 'show'])
        ->name('orders.show');
    Route::post('/orders/{kodeOrder}/qris/retry', [OrderController::class, 'retryQris'])
        ->name('qris.retry');

    // Kontrak antrean & konfirmasi pembayaran tunai untuk Tenant
    Route::prefix('tenant')
        ->name('tenant.')
        ->middleware(['auth', 'role:tenant', 'tenant.owner'])
        ->group(function () {
            Route::get('/sub-orders', [TenantCashController::class, 'index'])
                ->name('sub-orders.index');
            Route::post('/sub-orders/{subOrder}/confirm-cash', [TenantCashController::class, 'confirmCash'])
                ->whereNumber('subOrder')
                ->name('sub-orders.confirm-cash');
        });

    // Endpoint webhook QRIS sandbox (verifikasi signature/token via VerifyQrisWebhookSignature)
    Route::post('/webhooks/qris', [QrisWebhookController::class, 'handle'])
        ->middleware('qris.webhook')
        ->name('webhooks.qris');
});

/*
|--------------------------------------------------------------------------
| Antarmuka Web Integrasi Pembeli & Tenant (Modul 4)
|--------------------------------------------------------------------------
*/
Route::middleware('pembeli.context')->group(function () {
    Route::post('/pembeli/checkout', [OrderWebController::class, 'checkout'])
        ->name('order-payment.web.checkout');
    Route::get('/pembeli/pesanan/{kodeOrder}', [OrderWebController::class, 'showStatus'])
        ->name('order-payment.web.order-status');
    Route::get('/pembeli/pesanan/{kodeOrder}/status-json', [OrderWebController::class, 'statusJson'])
        ->name('order-payment.web.order-status-json');
    Route::get('/pembeli/pesanan-status-batch', [OrderWebController::class, 'statusBatchJson'])
        ->name('order-payment.web.order-status-batch-json');
    Route::post('/pembeli/pesanan/{kodeOrder}/qris/simulate-success', [OrderWebController::class, 'simulateQrisSuccess'])
        ->name('order-payment.web.qris-simulate');
    Route::post('/pembeli/pesanan/{kodeOrder}/qris/retry', [OrderWebController::class, 'retryQris'])
        ->name('order-payment.web.qris-retry');
});

Route::prefix('tenant')
    ->middleware(['auth', 'role:tenant', 'tenant.owner'])
    ->group(function () {
        Route::post('/pesanan/{subOrder}/confirm-cash', [TenantOrderWebController::class, 'confirmCash'])
            ->whereNumber('subOrder')
            ->name('order-payment.tenant.web.confirm-cash');
        Route::patch('/pesanan/{subOrder}/status-pesanan', [TenantOrderWebController::class, 'updateKitchenStatus'])
            ->whereNumber('subOrder')
            ->name('order-payment.tenant.web.update-status');
    });
