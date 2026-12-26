<?php

declare(strict_types=1);

return [

    // Address of your OpenAfricaMaps server, with or without /v1.
    'url' => env('OAM_URL'),

    // Secret key, for the calls made by your server. It never reaches a page.
    'key' => env('OAM_API_KEY'),

    // Public key, written in the pages that show a map and in the URLs of
    // styleUrl(), staticMapUrl()… Create it with your site in its list of
    // allowed sites. Leave it empty if the server accepts calls without a key.
    'public_key' => env('OAM_PUBLIC_KEY'),

    // Seconds before a call is given up.
    'timeout' => env('OAM_TIMEOUT', 15),

    // New tries after an answer 429 (too many calls) or 503 (busy).
    'max_retries' => env('OAM_MAX_RETRIES', 2),

    // Keeps the answers that only change with the map data: geocoding, Plus
    // Codes, address checks, categories, countries, areas, localities, styles.
    'cache' => [
        'enabled' => env('OAM_CACHE', false),
        'store' => env('OAM_CACHE_STORE'), // null: the default store
        'ttl' => env('OAM_CACHE_TTL', 3600), // seconds
    ],

    // Files of MapLibre GL JS, used by <x-oam-map>. null: version 5.24.2 from
    // the unpkg CDN. To serve them yourself, give a URL or a path in public/.
    // false: write no tag, because your own bundle sets window.maplibregl.
    'maplibre' => [
        'script' => env('OAM_MAPLIBRE_SCRIPT'),
        'style' => env('OAM_MAPLIBRE_STYLE'),
    ],

];
