<?php

namespace App\Http\Middleware;

use App\Services\MejaQrService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pembeli telah memindai QR meja yang valid dan mengisi nama pelanggan
 * sebelum mengakses katalog menu dan keranjang belanja.
 */
class EnsurePembeliContext
{
    public function __construct(
        private readonly MejaQrService $qrService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        $meja = $this->qrService->resolveActiveMejaFromSession($session);

        if (! $meja) {
            $session->forget('nama_pembeli');

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Sesi meja tidak valid atau belum memindai QR Code. Silakan pindai QR pada meja terlebih dahulu.',
                    'redirect_url' => route('pembeli.scan-info'),
                ], 403);
            }

            return redirect()
                ->route('pembeli.scan-info')
                ->with('error', 'Silakan pindai QR Code resmi pada meja terlebih dahulu sebelum memesan.');
        }

        $namaPembeli = trim((string) $session->get('nama_pembeli', ''));

        if ($namaPembeli === '' || mb_strlen($namaPembeli) < 2 || mb_strlen($namaPembeli) > 100) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Silakan masukkan nama pelanggan terlebih dahulu.',
                    'redirect_url' => route('pembeli.identitas'),
                ], 403);
            }

            return redirect()
                ->route('pembeli.identitas')
                ->with('error', 'Silakan masukkan nama Anda terlebih dahulu sebelum memesan.');
        }

        $request->attributes->set('current_meja', $meja);

        return $next($request);
    }
}
