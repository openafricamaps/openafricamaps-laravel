# OpenAfricaMaps SDK for Laravel

[Documentation](https://openafricamaps.vercel.app/docs/laravel), in English and in French.

The whole API of [OpenAfricaMaps](https://github.com/openafricamaps/openafricamaps) in PHP, a map for Blade, a fake for your tests, and adapters for code written for Google Maps or Mapbox.

Laravel 12 and 13, PHP 8.2 or later (Laravel 13 needs 8.3).

## Installation

```bash
composer require "openafricamaps/laravel:^1.0@rc"
```

The current version is a trial: without `:^1.0@rc`, Composer refuses it.

Then, in `.env`:

```dotenv
OAM_URL=https://maps.example.org
# Secret key, for your server
OAM_API_KEY=
# Public key, for your pages
OAM_PUBLIC_KEY=
```

`php artisan vendor:publish --tag=openafricamaps-config` copies the settings to `config/openafricamaps.php`.

| Setting | Default | |
| :-- | :-- | :-- |
| `OAM_URL` | none | Address of the server, with or without `/v1` |
| `OAM_PUBLIC_URL` | `OAM_URL` | Address of the same server for the browsers, see [Two addresses](#two-addresses) |
| `OAM_API_KEY` | none | Sent in a header by your server |
| `OAM_PUBLIC_KEY` | none | Written in the pages and in the URLs |
| `OAM_TIMEOUT` | `15` | Seconds |
| `OAM_MAX_RETRIES` | `2` | New tries after an answer 429 or 503 |
| `OAM_CACHE`, `OAM_CACHE_STORE`, `OAM_CACHE_TTL` | `false`, default store, `3600` | See [Cache](#cache) |
| `OAM_MAP_SCRIPT` | the one of the package | See [the script of the map](#the-script-of-the-map) |

### Two addresses

In Docker or on a private network, your application often reaches the server at an address your visitors do not have. Give both:

```dotenv
OAM_URL=http://oam:3000
OAM_PUBLIC_URL=https://maps.example.org
```

PHP calls the first. The second is written in the pages: the map, `styleUrl`, `staticMapUrl`, `pmtilesUrl`, `legalUrl`, `offlinePackDownloadUrl` and `offlinePackSearchUrl`. Set `OAM_PUBLIC_URL` on the OpenAfricaMaps server too: it uses it for the addresses in its answers, such as those of `offlinePacks()`.

## Calling the API

```php
use OpenAfricaMaps\Laravel\Enums\TransportMode;
use OpenAfricaMaps\Laravel\Facades\Oam;

$pharmacies = Oam::places(category: 'pharmacie', near: [12.6392, -8.0028], radiusMeters: 2000);

foreach ($pharmacies->data as $place) {
    echo $place->name, ' ', $place->geo->locality?->name, ' ', $place->distanceMeters, ' m';
}

$trip = Oam::directions(
    from: [12.6392, -8.0028],
    to: $pharmacies->data->first()->location,
    mode: TransportMode::Motorcycle,
);
echo $trip->data->routes[0]->durationSeconds;
```

Without the facade, ask for `OpenAfricaMaps\Laravel\OamClient` in a constructor or a controller method. Methods and options have the names of the TypeScript SDK.

**Positions** are `[latitude, longitude]`, `['lat' => …, 'lng' => …]`, `['latitude' => …, 'longitude' => …]`, `'lat,lng'` or a `Coordinate`. GeoJSON (`route`, `polygon`, `geometry`) and `bbox` keep the longitude first.

**Answers** have `data`, `meta`, `attribution` and `requestId`. A list is a Laravel collection. Dates are `CarbonImmutable`. `$raw`, on the answer and on each object, is the JSON as received; a controller can return the answer as it is. Show `attribution` next to the data: its licences require it.

| Family | Methods |
| :-- | :-- |
| Maps | `mapStyles` `mapMetadata` `styleUrl` `staticMapUrl` `pmtilesUrl` `offlinePacks` `offlinePackDownloadUrl` `offlinePackSearchUrl` |
| Routes | `directions` `eta` `navigation` `matrix` `optimize` `optimizeFleet` `isochrone` `mapMatching` `nearest` |
| Places | `places` `allPlaces` `place` `categories` `search` `autocomplete` `placesAlongRoute` `aggregatePlaces` `geocode` `geocodeBatch` `reverse` `reverseBatch` `encodePlusCode` `decodePlusCode` `validateAddress` |
| Regions | `countries` `country` `areas` `area` `localities` `locality` `geofence` `timeZone` |
| Service | `capabilities` `health` `legalUrl` |

`NavigationSession`, which follows a phone along its route, is left out: it makes no sense on a server. Use the TypeScript or Flutter SDK in the application, and `navigation()` here for the written instructions.

### All the pages

```php
Oam::allPlaces(country: 'ml', category: 'pharmacie')->take(500)->each(fn ($place) => save($place));
```

Each page is one call, made when the loop reaches it.

### Errors

```php
use OpenAfricaMaps\Laravel\Exceptions\OamApiException;
use OpenAfricaMaps\Laravel\Exceptions\OamConnectionException;

try {
    $trip = Oam::directions($from, $to);
} catch (OamApiException $e) {          // refused by the API
    report($e);                         // $e->code, status, field, requestId, docs
} catch (OamConnectionException $e) {   // no answer
    return back()->withErrors('The map service does not answer.');
}
```

`OamException` catches both. A position that cannot exist throws an `InvalidArgumentException` before any call. Answers 429 and 503 are tried again first, after the time given by `Retry-After`, 10 seconds at most: in a web page, that wait is your visitor's too.

### A car route instead of the mode asked

When the server has no engine for a truck, a motorcycle or a tricycle, it answers with a car route and says so. Check it before guiding a truck, which may not fit on that road:

```php
if ($trip->meta->modeFallback) {
    warn('This route was computed for a car.');
}
```

### Cache

Off by default. With `OAM_CACHE=true`, these answers are kept for an hour: geocoding, Plus Codes, address checks, categories, countries, areas, localities, map styles. Routes, places (because of their opening hours) and local times are never kept.

## Showing a map

```blade
<x-oam-map :markers="$pharmacies->data" :line="$trip->data->routes[0]" lang="fr" height="60vh" />
```

| Attribute | |
| :-- | :-- |
| `markers` | Places, geocoding results, positions, or `['at' => [12.6, -8.0], 'label' => 'Stop', 'color' => '#0284c7', 'id' => 'stop-1', 'icon' => 'shop']` |
| `line`, `line-color` | A route, a GeoJSON LineString, or positions |
| `lines` | Several of them, or `['points' => $route, 'color' => '#0f766e', 'width' => 4, 'id' => 'walk']` |
| `zones` | Isochrones, localities asked with `geometry: true`, GeoJSON polygons, or `['geometry' => $polygon, 'color' => '#0f766e', 'opacity' => 0.3, 'id' => 'delivery']` |
| `position` | Where the user is, drawn as a dot |
| `center`, `zoom` | Around what is on the map when omitted |
| `theme` | `light`, `dark`, `white`, `grayscale` or `black` |
| `lang` | Language of the names on the map |
| `height` | `400px` by default |
| `label` | Name of the map for screen readers |

Other attributes (`id`, `class`…) go to the element. Labels are written under their markers as text, never as HTML.

### Icons on the markers

```blade
<x-oam-map :markers="[
    ['at' => [12.65, -8.0], 'label' => 'Awa', 'color' => '#0f766e', 'icon' => 'motorcycle'],
    ['at' => [12.64, -8.01], 'icon' => asset('logo.png')],
]" />
```

The names are `motorcycle`, `bicycle`, `car`, `bus`, `truck`, `shop`, `market`, `restaurant`, `hotel`, `home`, `pharmacy`, `hospital`, `school`, `bank`, `fuel`, `garage`, `package`, `person`, `flag`, `star`. The icon is drawn inside the dot, in the `color` of the marker; it turns dark on a light colour.

They are also the cases of `MarkerIcon`. Any other text is the address of your own picture, which takes the place of the dot. Write `new MarkerImage($url, size: 48)` to choose its longest side, 40 by default. The dot stays while the picture loads, and if it cannot be read. A picture of another site must allow yours (CORS), and `img-src` must allow it if the page has a Content Security Policy.

The map is the [`OamMap` of the JavaScript SDK](https://github.com/openafricamaps/openafricamaps/blob/main/OpenAfricaMaps/sdks/sdk/README.md#map), in `element.oamMap`. Use it to react to clicks and to change the map without loading the page again:

```html
<x-oam-map id="shops" :markers="$shops" />

<script>
  document.addEventListener('oam-map:created', ({ target, detail: { map } }) => {
    if (target.id !== 'shops') return;
    map.on('markerclick', (marker) => (location.href = `/shops/${marker.id}`));
    map.on('usermove', () => console.log(map.visibleBounds()));
    document.querySelector('#night').onclick = () => map.setTheme('dark');
  });
</script>
```

After adding or removing maps with a script, call `OamMaps.refresh()`: it opens the new ones and closes those that are gone. The keyboard moves the map but does not reach the markers: show the places in a list too.

**Credits**: the map always shows the OpenAfricaMaps icon and "© OpenStreetMap". A press opens a window with the sources and their licences. The licence of the map data requires them.

### Keys

- The map and the URL methods (`styleUrl`, `staticMapUrl`…) only ever hold the public key. The server key is sent in a header, by your server.
- Giving the same key for both is refused.
- Anyone can read the public key in your pages: give it only the rights it needs (`tiles` and `styles` for a map) and list your site in it. The server must also accept your site: see its `CORS_ORIGIN`.

### The script of the map

Nothing to install: your application serves the script itself, at `/openafricamaps/map/…`, compressed and kept by the browsers until the next version. No other site is called, except your OpenAfricaMaps server.

To let your web server or a CDN send it, publish it again after each update of the package:

```bash
php artisan vendor:publish --tag=openafricamaps-assets --force
```

```dotenv
OAM_MAP_SCRIPT=vendor/openafricamaps/oam-map.js
```

With `'map_script' => false` in `config/openafricamaps.php`, no tag is written: import `vendor/openafricamaps/laravel/resources/dist/oam-map.js` in your own bundle.

With a Content Security Policy, the tags carry the nonce of `Vite::useCspNonce()`. The map also needs `worker-src blob:`, `img-src data: blob:` and your server in `connect-src`. The `height` attribute becomes a `style` attribute, which a strict policy blocks: set the height in your own CSS instead.

The map engine is MapLibre GL JS; its licence and those of its libraries are in `resources/dist/THIRD_PARTY_LICENSES.txt`.

## Testing your application

```php
$oam = Oam::fake([
    'geocode' => [['name' => 'Badalabougou']],
    'directions' => new OamApiException('NO_ROUTE_FOUND', 'No route', 422),
]);

$this->post('/orders', [...])->assertOk();

$oam->assertCalled('geocode', fn ($call) => $call->parameters['q'] === 'Badalabougou');
$oam->assertNotCalled('matrix');
```

No call leaves the test. Every method answers with a real answer recorded in Bamako; what you give replaces its fields. Use `new FakeResponse($data, $meta)` to set `meta`, or a function to compute the answer. `$call->parameters` is what the API would have received.

`Http::fake()` works too, since the client uses the HTTP client of Laravel.

## Coming from Google Maps or Mapbox

`GoogleMapsAdapter` and `MapboxAdapter` answer in the shape of their web services, as arrays:

```php
$google = app(\OpenAfricaMaps\Laravel\Adapters\GoogleMapsAdapter::class);
$json = $google->directions(['lat' => 12.6392, 'lng' => -8.0028], ['lat' => 12.65, 'lng' => -7.98], language: 'fr');
$steps = $json['routes'][0]['legs'][0]['steps'];
```

- Google: `geocode` `reverseGeocode` `placeAutocomplete` `nearbySearch` `placeDetails` `validateAddress` `directions` `distanceMatrix` `timezone` `staticMapUrl`.
- Mapbox, longitude first: `forwardGeocode` `reverseGeocode` `getDirections` `getMatrix` `getOptimization` `getIsochrone`.

They hold the common fields, not every one of the original services. The line of a Google route is GeoJSON, in `overview_polyline.geojson`, not an encoded text.

## Working on this package

```bash
composer install
composer test
composer lint
composer analyse
OAM_URL=http://localhost:3005 composer test -- --group=live   # reads a running service that holds Mali
node --experimental-transform-types tool/record-adapters.mjs  # after a change to the TypeScript adapters
```

`tests/ParityTest.php` reads the TypeScript client and fails when a method or an option is missing here. `tests/AdaptersTest.php` replays calls recorded from the TypeScript adapters and expects the same requests and answers.
