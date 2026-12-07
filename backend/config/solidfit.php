<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    'default_region' => 'EG',

    'otp' => [
        'length' => 6,
        'ttl_minutes' => 5,
        'max_attempts' => 5,          // wrong guesses allowed per code
        'resend_cooldown_seconds' => 60,
        'max_per_phone' => 3,         // requests per phone ...
        'max_per_ip' => 10,           // ... and per IP ...
        'window_minutes' => 15,       // ... within this window
    ],

    // Phone numbers that always receive this code, for app-store / QA testing. Empty in production.
    'otp_test_numbers' => array_filter(explode(',', (string) env('OTP_TEST_NUMBERS', ''))),
    'otp_test_code' => env('OTP_TEST_CODE'),
];
