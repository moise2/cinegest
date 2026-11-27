<?php

return [
    'name'           => env('APP_NAME', 'CinéGest'),
    'env'            => env('APP_ENV', 'production'),
    'debug'          => (bool) env('APP_DEBUG', false),
    'url'            => env('APP_URL', ''),
    'key'            => env('APP_KEY', ''),
    'timezone'       => env('APP_TIMEZONE', 'Africa/Abidjan'),
    'currency'       => env('APP_CURRENCY', 'FCFA'),
    'locale'         => 'fr',
    'version'        => '1.0.0',
    // Pagination
    'per_page'       => 12,
    'admin_per_page' => 10,
];
