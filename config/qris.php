<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi QRIS Sandbox KuponGo (Modul 4)
    |--------------------------------------------------------------------------
    |
    | Jangan pernah menaruh credential/secret asli di repository.
    | Isi melalui environment variable (.env) saat provider sandbox ditetapkan.
    |
    */

    'driver' => env('QRIS_DRIVER', 'fake'),

    'simulation_enabled' => filter_var(env('QRIS_SIMULATION_ENABLED', false), FILTER_VALIDATE_BOOL),

    'merchant_name' => env('QRIS_MERCHANT_NAME', "Sentra Kuliner D'Kupon"),

    'expiry_minutes' => (int) env('QRIS_EXPIRY_MINUTES', 15),

    'webhook_secret' => env('QRIS_WEBHOOK_SECRET', ''),
];
