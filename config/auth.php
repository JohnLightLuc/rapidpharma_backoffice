<?php

return [
    'defaults' => ['guard' => 'admin', 'passwords' => 'admins'],
    'guards' => [
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],
    // Comptes lus dans l'API (App\Api\ApiUserProvider).
    'providers' => [
        'admins' => ['driver' => 'api'],
    ],
    'passwords' => [],
    'password_timeout' => 10800,
];
