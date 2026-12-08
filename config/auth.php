<?php

return [
    'defaults' => ['guard' => 'admin', 'passwords' => 'admins'],
    'guards' => [
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],
    'providers' => [
        'admins' => ['driver' => 'eloquent', 'model' => App\Models\Admin::class],
    ],
    'passwords' => [],
    'password_timeout' => 10800,
];
