<?php

namespace App\Providers;

use App\Contracts\OrderPayment\QrisGatewayInterface;
use App\Services\OrderPayment\Gateways\FakeQrisGateway;
use Illuminate\Support\ServiceProvider;

class OrderPaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(QrisGatewayInterface::class, function () {
            return match ((string) config('qris.driver', 'fake')) {
                default => new FakeQrisGateway(),
            };
        });
    }
}
