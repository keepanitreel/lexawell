<?php

return [
    'free' => [
        'name' => 'Free',
        'stripe_price_id' => null,
        'limits' => [
            'members' => 1,
            'messages_per_month' => 50,
            'file_uploads' => 5,
            'storage_mb' => 50,
            'data_sources' => 2,
            'task_groups' => 3,
            'tools' => 'built_in',
        ],
    ],

    'pro' => [
        'name' => 'Pro',
        'stripe_price_id' => env('STRIPE_PRO_PRICE_ID'),
        'limits' => [
            'members' => 5,
            'messages_per_month' => 1000,
            'file_uploads' => null,
            'storage_mb' => 5120,
            'data_sources' => 10,
            'task_groups' => null,
            'tools' => 'built_in',
        ],
    ],

    'business' => [
        'name' => 'Business',
        'stripe_price_id' => env('STRIPE_BUSINESS_PRICE_ID'),
        'limits' => [
            'members' => null,
            'messages_per_month' => null,
            'file_uploads' => null,
            'storage_mb' => null,
            'data_sources' => null,
            'task_groups' => null,
            'tools' => 'all',
        ],
    ],
];
