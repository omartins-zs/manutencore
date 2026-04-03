<?php

return [
    'demo_access' => [
        'enabled' => filter_var(
            env('MANUTENCORE_DEMO_ACCESS_ENABLED', env('APP_ENV') !== 'production'),
            FILTER_VALIDATE_BOOL
        ),
        'label' => 'Owner demo',
        'email' => env('MANUTENCORE_DEMO_ACCESS_EMAIL', 'owner@manutencore.test'),
        'password' => env('MANUTENCORE_DEMO_ACCESS_PASSWORD', 'password'),
    ],
];
