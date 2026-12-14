<?php

namespace App\Http\Controllers\OrderPayment;

use App\Exceptions\OrderPayment\OrderPaymentException;
use App\Http\Controllers\Controller;
use App\Services\OrderPayment\QrisPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrisWebhookController extends Controller
{
    public function __construct(
        private readonly QrisPaymentService $qrisPaymentService,
    ) {}

    /**
     * Menerima callback/webhook pembayaran QRIS sandbox.
     */
    public function handle(Request $request): JsonResponse
    {
        try {
            $result = $this->qrisPaymentService->handleWebhook($request->all());

            return response()->json([
                'ok' => true,
                'idempotent_replay' => $result['idempotent_replay'],
                'message' => $result['idempotent_replay']
                    ? 'Webhook QRIS duplikat diabaikan secara aman (idempoten).'
                    : 'Status pembayaran QRIS berhasil diperbarui.',
                'payment' => $result['payment'],
                'order' => $result['order'],
            ]);
        } catch (OrderPaymentException $e) {
            return response()->json([
                'ok' => false,
                'error_code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getStatusCode());
        }
    }
}
