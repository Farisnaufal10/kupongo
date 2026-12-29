<?php

use App\Http\Middleware\EnsurePembeliContext;
use App\Http\Middleware\EnsureTenantOwnership;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\VerifyQrisWebhookSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'tenant.owner' => EnsureTenantOwnership::class,
            'pembeli.context' => EnsurePembeliContext::class,
            'qris.webhook' => VerifyQrisWebhookSignature::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'order-payment/webhooks/qris',
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));

        $middleware->redirectUsersTo(function (Request $request) {
            $user = $request->user();

            if ($user?->isPengelola()) {
                return route('pengelola.dashboard');
            }

            if ($user?->isTenant()) {
                return route('tenant.dashboard');
            }

            return route('pembeli.index');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
