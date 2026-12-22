<?php

use App\Models\AdminUser;
use App\Models\OperatorUser;

return [
    'defaults' => [
        'guard' => 'admin',
    ],

    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admin_users',
        ],
        'operator' => [
            'driver' => 'session',
            'provider' => 'operator_users',
        ],
    ],

    'providers' => [
        'admin_users' => [
            'driver' => 'eloquent',
            'model' => AdminUser::class,
        ],
        'operator_users' => [
            'driver' => 'eloquent',
            'model' => OperatorUser::class,
        ],
    ],
];
