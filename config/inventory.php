<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Inventory Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Controls how long product listings are cached in Redis.
    | TTL is in seconds. Set to 0 to disable caching.
    |
    */

    'cache' => [
        'ttl'    => (int) env('INVENTORY_CACHE_TTL', 3600),
        'prefix' => env('CACHE_PREFIX', 'inventory'),
        'tags'   => ['products'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Maximum number of API requests allowed per minute per IP address.
    |
    */

    'rate_limit' => [
        'max_attempts' => (int) env('INVENTORY_RATE_LIMIT', 100),
        'decay_minutes' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Low Stock Configuration
    |--------------------------------------------------------------------------
    |
    | Default low stock threshold used when none is specified on a product.
    |
    */

    'low_stock' => [
        'default_threshold' => (int) env('INVENTORY_LOW_STOCK_THRESHOLD', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    |
    | Default number of items per page for paginated responses.
    |
    */

    'pagination' => [
        'per_page'     => 15,
        'max_per_page' => 100,
    ],

];
