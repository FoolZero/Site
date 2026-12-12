<?php
declare(strict_types=1);
return [
    'testing' => ['enabled' => true], // Alleen in een aparte testomgeving expliciet true zetten.
    'app' => [
        'name' => 'F1 Voorspellingen 2027',
        'base_url' => 'https://f1.baan8.nl',
        'timezone' => 'Europe/Amsterdam',
        'session_name' => 'f1_2027_session',
        'session_secure' => true,
    ],
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'db_f1',
        'user' => 'db_f1user',
        'pass' => 'CjcPqZhx$360?zem',
        'charset' => 'utf8mb4',
    ],
    'smtp' => [
        'host' => 'baan8.nl',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'info@baan8.nl',
        'password' => 'pBa0616?0123',
        'from_email' => 'info@baan8.nl',
        'from_name' => 'F1 Voorspellingen',
    ],
    'paths' => [
        'avatars' => __DIR__ . '/uploads/avatars',
        'logs' => __DIR__ . '/logs',
        'sessions' => __DIR__ . '/sessions',
    ],
];
