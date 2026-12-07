<?php

return [
    'variant' => 3,
    'timezone' => 'Asia/Tashkent',
    'suspicious_seconds_per_question' => 2,
    'short_code' => [
        'length' => 10,
        'alphabet' => '0123456789',
        'pattern' => '/\A[0-9]{10}\z/',
        'max_attempts' => 5,
    ],
    'seed_accounts' => [
        'admin_username' => env('ADMIN_USERNAME', 'admin'),
        'admin_password' => env('ADMIN_PASSWORD'),
        'analyst_username' => env('ANALYST_USERNAME', 'analyst'),
        'analyst_password' => env('ANALYST_PASSWORD'),
    ],
    'other_option' => [
        'enabled' => true,
        'label' => 'Другое',
        'max_length' => 100,
    ],
];
