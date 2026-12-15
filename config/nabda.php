<?php

return [
    'driver' => env('OTP_DRIVER', 'log'),
    'api_key' => env('NABDA_API_KEY'),
    'sender_id' => env('NABDA_SENDER_ID', 'NAZEEL'),
    'base_url' => env('NABDA_BASE_URL', 'https://api.nabdaotp.com/api/v1/messages/otp'),
    'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 10),
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
];
