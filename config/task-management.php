<?php

return [
    'seed_user_password' => env('SEED_USER_PASSWORD', 'password'),

    'seed_users' => [
        'admin' => [
            'name' => env('SEED_ADMIN_NAME', 'Admin User'),
            'email' => env('SEED_ADMIN_EMAIL', 'admin@example.com'),
        ],
        'manager' => [
            'name' => env('SEED_MANAGER_NAME', 'Manager User'),
            'email' => env('SEED_MANAGER_EMAIL', 'manager@example.com'),
        ],
        'employee' => [
            'name' => env('SEED_EMPLOYEE_NAME', 'Employee User'),
            'email' => env('SEED_EMPLOYEE_EMAIL', 'employee@example.com'),
        ],
    ],
];
