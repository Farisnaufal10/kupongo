<?php

namespace Tests\Feature\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderPayment\CheckoutService;
use App\Services\OrderPayment\QrisPaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QrisSandboxPaymentTest extends TestCase
{
    use DatabaseTransactions;

    private function createQrisOrder(): array
    {
        $meja = Meja::create([
            'nomor_meja' => 'Q-'.substr(uniqid(), -6),
            'kapasitas' => 4,
            'status' => Meja::STATUS_TERSEDIA,
        ]);

        $u1 = User::create([
            'username' => 'qris_t1_'.uniqid(),
            'name' => 'T1',
            'password' => Hash::make('secret123'),
            'role' => 'tenant',
            'is_active' => true,
        ]);
        $t1 = Tenant::create([
            'id_user' => $u1->id_user,
            'nama_tenant' => 'Tenant QRIS 1',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active' => true,
        ]);
        $m1 = Menu::create([
            'id_tenant' => $t1->id_tenant,
            'nama_menu' => 'Nasi Goreng',
            'harga' => '25000.00',
            'is_tersedia' => true,
            'is_active' => true,
        ]);

        $u2 = User::create([
            'username' => 'qris_t2_'.uniqid(),
            'name' => 'T2',
            'password' => Hash::make('secret123'),
            'role' => 'tenant',
            'is_active' => true,
        ]);
        $t2 = Tenant::create([
            'id_user' => $u2->id_user,
            'nama_tenant' => 'Tenant QRIS 2',
            'status_operasional' => Tenant::STATUS_OPERASIONAL_BUKA,
            'is_active' => true,
        ]);
        $m2 = Menu::create([
            'id_tenant' => $t2->id_tenant,
            'nama_menu' => 'Kopi Susu',
            'harga' => '15000.00',
            'is_tersedia' => true,
            'is_active' => true,
        ]);

        /** @var CheckoutService $checkout */
        $checkout = app(CheckoutService::class);
        $res = $checkout->checkout([
            'id_meja' => $meja->id_meja,
            'metode_bayar' => Order::METODE_QRIS,
            'items' => [
                ['id_menu' => $m1->id_menu, 'qty' => 2], // 50.000
                ['id_menu' => $m2->id_menu, 'qty' => 1], // 15.000
            ],
        ]);

        $order = Order::findOrFail($res['order']['id_order']);
        $payment = Payment::where('id_order', $order->id_order)->firstOrFail();

        return [$order, $payment];
    }

    #[Test]
    public function checkout_qris_membuat_payment_pending_dan_webhook_berhasil_melunasi_seluruh_sub_order(): void
    {
        [$order, $payment] = $this->createQrisOrder();

        $this->assertNull($payment->id_suborder);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status_pembayaran);
        $this->assertNotEmpty($payment->transaction_id);
        $this->assertSame('65000.00', (string) $payment->jumlah_bayar);

        /** @var QrisPaymentService $qrisService */
        $qrisService = app(QrisPaymentService::class);

        $res = $qrisService->handleWebhook([
            'transaction_id' => $payment->transaction_id,
            'status' => 'berhasil',
            'amount' => '65000.00',
        ]);

        $this->assertFalse($res['idempotent_replay']);
        $this->assertSame(Order::STATUS_SUDAH_DIBAYAR, $order->fresh()->status_pembayaran);
        $this->assertSame(Payment::STATUS_BERHASIL, $payment->fresh()->status_pembayaran);

        $subOrders = SubOrder::where('id_order', $order->id_order)->get();
        $this->assertCount(2, $subOrders);
        foreach ($subOrders as $sub) {
            $this->assertSame(SubOrder::STATUS_PEMBAYARAN_SUDAH, $sub->status_pembayaran);
        }

        // Webhook duplikat bersifat idempoten
        $dup = $qrisService->handleWebhook([
            'transaction_id' => $payment->transaction_id,
            'status' => 'berhasil',
            'amount' => '65000.00',
        ]);
        $this->assertTrue($dup['idempotent_replay']);
    }

    #[Test]
    public function webhook_gagal_memungkinkan_retry_sedangkan_kedaluwarsa_menutup_order(): void
    {
        [$order, $payment] = $this->createQrisOrder();

        /** @var QrisPaymentService $qrisService */
        $qrisService = app(QrisPaymentService::class);

        // Nominal salah ditolak
        try {
            $qrisService->handleWebhook([
                'transaction_id' => $payment->transaction_id,
                'status' => 'berhasil',
                'amount' => '1000.00',
            ]);
            $this->fail('Seharusnya menolak nominal webhook tidak cocok.');
        } catch (OrderPaymentException $e) {
            $this->assertSame('QRIS_AMOUNT_MISMATCH', $e->getErrorCode());
        }

        // Webhook gagal -> master order tetap menunggu_pembayaran & bisa retry
        $qrisService->handleWebhook([
            'transaction_id' => $payment->transaction_id,
            'status' => 'gagal',
            'amount' => '65000.00',
        ]);
        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $order->fresh()->status_pembayaran);

        $retry = $qrisService->retryQrisTransaction($order->kode_order);
        $this->assertFalse($retry['idempotent_replay']);
        $newTxId = $retry['payment']['transaction_id'];
        $this->assertNotSame($payment->transaction_id, $newTxId);

        // Webhook kedaluwarsa -> order kedaluwarsa & sub-order dibatalkan
        $qrisService->handleWebhook([
            'transaction_id' => $newTxId,
            'status' => 'kedaluwarsa',
            'amount' => '65000.00',
        ]);
        $this->assertSame(Order::STATUS_KEDALUWARSA, $order->fresh()->status_pembayaran);

        // Webhook berhasil setelah kedaluwarsa ditolak (409)
        try {
            $qrisService->handleWebhook([
                'transaction_id' => $newTxId,
                'status' => 'berhasil',
                'amount' => '65000.00',
            ]);
            $this->fail('Seharusnya menolak pelunasan pada transaksi kedaluwarsa.');
        } catch (OrderPaymentException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
    }
}
