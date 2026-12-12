<?php
declare(strict_types=1);
return [
    'testing' => ['enabled' => false], // Alleen in een aparte testomgeving expliciet true zetten.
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
        'user' => 'VUL_DB_GEBRUIKER_IN',
        'pass' => 'VUL_DB_WACHTWOORD_IN',
        'charset' => 'utf8mb4',
    ],
    'ai' => [
        'api_key' => 'VUL_OPENAI_API_SLEUTEL_IN',
        'model' => 'gpt-4.1-mini',
    ],
    'smtp' => [
        'host' => 'VUL_CLOUD86_SMTP_HOST_IN',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'info@baan8.nl',
        'password' => 'VUL_SMTP_WACHTWOORD_IN',
        'from_email' => 'info@baan8.nl',
        'from_name' => 'F1 Voorspellingen',
    ],
    'paths' => [
        'avatars' => __DIR__ . '/uploads/avatars',
        'logs' => __DIR__ . '/logs',
        'sessions' => __DIR__ . '/sessions',
    ],
];
