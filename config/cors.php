<?php

return [
    'paths' => ['api/*', 'webhooks/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => (static function (): array {
        $origins = array_values(array_filter(array_map(
            static fn (string $origin): string => rtrim(trim($origin), '/'),
            explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*'))
        )));

        return $origins !== [] ? $origins : ['*'];
    })(),

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Accept-Language',
        'Authorization',
        'Content-Type',
        'Idempotency-Key',
        'X-Idempotency-Key',
        'X-Requested-With',
    ],

    'exposed_headers' => ['X-Idempotent-Replay'],

    'max_age' => 3600,

    'supports_credentials' => false,
];
