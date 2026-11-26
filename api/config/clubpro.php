<?php

return [
    'base_domain' => env('CLUBPRO_BASE_DOMAIN', 'localhost'),

    'default_features' => [
        'bookings' => true,
        'services' => true,
        'menu_bar' => true,
        'pro_shop' => true,
        'pos' => true,
        'finance' => true,
    ],
];
