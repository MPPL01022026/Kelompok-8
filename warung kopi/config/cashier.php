<?php

return [
    'name' => env('MR_COFFEE_CASHIER_NAME', 'Kasir'),
    'username' => env('MR_COFFEE_CASHIER_USERNAME'),
    'password' => env('MR_COFFEE_CASHIER_PASSWORD'),

    // Akun demo untuk penilaian dan presentasi. Seeder tidak menimpa akun
    // yang sudah ada dengan username yang sama.
    'demo' => [
        'admin' => [
            'username' => env('MR_COFFEE_DEMO_ADMIN_USERNAME', 'admin'),
            'password' => env('MR_COFFEE_DEMO_ADMIN_PASSWORD', 'admin123'),
            'name' => env('MR_COFFEE_DEMO_ADMIN_NAME', 'Admin Warung'),
        ],
        'kasir' => [
            'username' => env('MR_COFFEE_DEMO_KASIR_USERNAME', 'kasir'),
            'password' => env('MR_COFFEE_DEMO_KASIR_PASSWORD', 'kasir123'),
            'name' => env('MR_COFFEE_DEMO_KASIR_NAME', 'Kasir Warung'),
        ],
    ],
];
