<?php

use App\Models\Product;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Search Engine
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the search engine drivers you would like
    | to be used by default when utilising the Scout library.  A typical
    | example is Meilisearch which is fast and open source.  See the
    | documentation for details: https://laravel.com/docs/scout
    |
    */

    'driver' => env('SCOUT_DRIVER', 'meilisearch'),

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    |
    | Here you may specify a prefix that will be applied to all search index
    | names used by Scout.  This prefix may be useful if you have multiple
    | "tenants" or applications sharing the same search engine instance.
    |
    */

    'prefix' => env('SCOUT_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Syncing
    |--------------------------------------------------------------------------
    |
    | This option allows you to control if the operations that sync your
    | data with your search indexes are queued.  When this is set to
    | "true" then all automatic data syncing will get queued for better
    | performance.
    |
    */

    'queue' => env('SCOUT_QUEUE', false),

    /*
    |--------------------------------------------------------------------------
    | Meilisearch Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Meilisearch service.  The host and key
    | should be defined via environment variables.  Index settings define
    | filterable and sortable attributes on a per‑model basis.
    |
    */

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://127.0.0.1:7700'),
        'key' => env('MEILISEARCH_KEY'),
        'index-settings' => [
            Product::class => [
                'filterableAttributes' => ['category', 'sub_category', 'prescription_required', 'is_active'],
                'sortableAttributes' => ['price', 'mrp'],
                'searchableAttributes' => ['full_name', 'name', 'strength', 'category', 'sub_category'],
            ],
        ],
    ],

];