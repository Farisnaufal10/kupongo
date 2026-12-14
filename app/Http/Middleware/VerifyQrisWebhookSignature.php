<?php

namespace App\Http\Middleware;

use App\Contracts\OrderPayment\QrisGatewayInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memverifikasi keaslian asal dan signature webhook QRIS dari payment gateway.
 */
class VerifyQrisWebhookSignature
{
    public function __construct(
        private readonly QrisGatewayInterface $qrisGateway,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->qrisGateway->verifyWebhookSignature($request, $request->all())) {
            return response()->json([
                'ok' => false,
                'error_code' => 'INVALID_WEBHOOK_SIGNATURE',
                'message' => 'Signature atau token webhook QRIS tidak valid.',
            ], 401);
        }

        return $next($request);
    }
}
