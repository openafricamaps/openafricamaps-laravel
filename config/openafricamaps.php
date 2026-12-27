<?php

declare(strict_types=1);

return [

    // Address of your OpenAfricaMaps server, with or without /v1.
    'url' => env('OAM_URL'),

    // Address of the same server for the browsers of your visitors, when they
    // cannot reach the one above: http://oam:3000 in Docker, for instance. It is
    // the one written in the pages and in styleUrl(), staticMapUrl()…
    // Empty: the one above.
    'public_url' => env('OAM_PUBLIC_URL'),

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

    // Script of <x-oam-map>. null: the one of this package, served by your
    // application. To serve it from a CDN, give a URL or a path in public/.
    // false: write no tag, because your own bundle imports it.
    'map_script' => env('OAM_MAP_SCRIPT'),

];
