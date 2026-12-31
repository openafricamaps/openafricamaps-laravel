<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel;

use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Data\AddressValidationResult;
use OpenAfricaMaps\Laravel\Data\Area;
use OpenAfricaMaps\Laravel\Data\Capabilities;
use OpenAfricaMaps\Laravel\Data\Category;
use OpenAfricaMaps\Laravel\Data\Country;
use OpenAfricaMaps\Laravel\Data\Data;
use OpenAfricaMaps\Laravel\Data\DirectionsResult;
use OpenAfricaMaps\Laravel\Data\EtaResult;
use OpenAfricaMaps\Laravel\Data\Fields;
use OpenAfricaMaps\Laravel\Data\FleetResult;
use OpenAfricaMaps\Laravel\Data\GeocodeBatchItem;
use OpenAfricaMaps\Laravel\Data\GeocodeResult;
use OpenAfricaMaps\Laravel\Data\GeofenceResult;
use OpenAfricaMaps\Laravel\Data\HealthStatus;
use OpenAfricaMaps\Laravel\Data\IsochroneResult;
use OpenAfricaMaps\Laravel\Data\Locality;
use OpenAfricaMaps\Laravel\Data\MapMatchResult;
use OpenAfricaMaps\Laravel\Data\MapMetadata;
use OpenAfricaMaps\Laravel\Data\MapStyle;
use OpenAfricaMaps\Laravel\Data\MatrixResult;
use OpenAfricaMaps\Laravel\Data\NearestResult;
use OpenAfricaMaps\Laravel\Data\OfflinePack;
use OpenAfricaMaps\Laravel\Data\OptimizeResult;
use OpenAfricaMaps\Laravel\Data\Place;
use OpenAfricaMaps\Laravel\Data\PlacesAggregate;
use OpenAfricaMaps\Laravel\Data\PlusCodeResult;
use OpenAfricaMaps\Laravel\Data\ReverseGeocodeBatchItem;
use OpenAfricaMaps\Laravel\Data\ReverseGeocodeResult;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Data\SearchResult;
use OpenAfricaMaps\Laravel\Data\TimeZoneResult;
use OpenAfricaMaps\Laravel\Enums\AvoidFeature;
use OpenAfricaMaps\Laravel\Enums\MapTheme;
use OpenAfricaMaps\Laravel\Enums\StaticMapFormat;
use OpenAfricaMaps\Laravel\Enums\TransportMode;
use OpenAfricaMaps\Laravel\Exceptions\OamApiException;
use OpenAfricaMaps\Laravel\Exceptions\OamConnectionException;
use SensitiveParameter;

/**
 * Client of the OpenAfricaMaps API, with the method names of the TypeScript SDK.
 *
 * A position is a `Coordinate`, `[latitude, longitude]` or `'lat,lng'`. GeoJSON
 * and `bbox` keep the longitude first.
 *
 * @phpstan-import-type CoordinateInput from Coordinate
 *
 * @phpstan-type Moment DateTimeInterface|string|null
 */
class OamClient
{
    /**
     * Answers that only change when the operator imports new data. Routes, places
     * (opening hours) and local times are never kept.
     */
    private const CACHEABLE = [
        'geocode', 'autocomplete', 'reverse', 'validateAddress', 'encodePlusCode', 'decodePlusCode',
        'categories', 'countries', 'country', 'areas', 'area', 'localities', 'locality', 'mapStyles', 'mapMetadata',
    ];

    private const RETRIED = [429, 503];

    private const MAX_WAIT_MS = 10_000;

    public readonly string $baseUrl;

    /** The server as the browsers reach it; `$baseUrl` unless another one is given. */
    public readonly string $publicBaseUrl;

    /** Goes to the browser: see `styleUrl()` and the Blade map. */
    public readonly ?string $publicKey;

    private readonly ?string $apiKey;

    /**
     * @param  string  $baseUrl  With or without `/v1`.
     * @param  string|null  $apiKey  Secret key, sent in a header and never written in a URL.
     * @param  string|null  $publicKey  Written in the URLs and in the pages.
     * @param  float  $timeout  Seconds.
     * @param  int  $maxRetries  New tries after an answer 429 or 503.
     * @param  Cache|null  $cache  Keeps the answers that rarely change.
     * @param  int  $cacheTtl  Seconds.
     * @param  string|null  $publicBaseUrl  Written in the URLs and in the pages instead of `$baseUrl`.
     */
    public function __construct(
        private readonly Http $http,
        string $baseUrl,
        #[SensitiveParameter] ?string $apiKey = null,
        ?string $publicKey = null,
        private readonly float $timeout = 15,
        private readonly int $maxRetries = 2,
        private readonly ?Cache $cache = null,
        private readonly int $cacheTtl = 3600,
        ?string $publicBaseUrl = null,
    ) {
        $this->baseUrl = self::normalizeBaseUrl($baseUrl);
        $this->publicBaseUrl = trim($publicBaseUrl ?? '') === ''
            ? $this->baseUrl
            : self::normalizeBaseUrl((string) $publicBaseUrl, 'OAM_PUBLIC_URL');
        $this->apiKey = trim($apiKey ?? '') ?: null;
        $this->publicKey = trim($publicKey ?? '') ?: null;
        if ($this->publicKey !== null && $this->publicKey === $this->apiKey) {
            throw new InvalidArgumentException(
                'The public key is written in your pages: it must not be the server key. Create a public key for it.',
            );
        }
    }

    // ── Geocoding & Search ────────────────────────────────────────────────────

    /**
     * @param  CoordinateInput|null  $at  Closer results are preferred.
     * @param  bool|null  $worldwide  Also search outside the default country.
     * @return OamResponse<Collection<int, GeocodeResult>>
     */
    public function geocode(
        string $q,
        ?string $country = null,
        ?string $lang = null,
        Coordinate|array|string|null $at = null,
        ?int $limit = null,
        ?bool $worldwide = null,
    ): OamResponse {
        return $this->many(GeocodeResult::class, $this->get(__FUNCTION__, '/places/geocode', [
            'q' => $q,
            'country' => $country,
            'lang' => $lang,
            'at' => self::position($at),
            'limit' => $limit,
            'worldwide' => $worldwide,
        ]));
    }

    /**
     * Up to 100 texts in one call.
     *
     * @param  array<array{q: string, country?: string, lang?: string, at?: CoordinateInput, limit?: int}>  $items
     * @return OamResponse<Collection<int, GeocodeBatchItem>>
     */
    public function geocodeBatch(array $items): OamResponse
    {
        return $this->many(GeocodeBatchItem::class, $this->post(__FUNCTION__, '/places/geocode/batch', [
            'items' => self::each($items, static fn (array $item): array => self::present([
                ...$item,
                'at' => self::point($item['at'] ?? null),
            ])),
        ]));
    }

    /**
     * Suggestions while typing; empty under 3 characters.
     *
     * @param  CoordinateInput|null  $at  Closer results are preferred.
     * @return OamResponse<Collection<int, GeocodeResult>>
     */
    public function autocomplete(
        string $q,
        ?string $country = null,
        ?string $lang = null,
        Coordinate|array|string|null $at = null,
        ?int $limit = null,
        ?bool $worldwide = null,
    ): OamResponse {
        return $this->many(GeocodeResult::class, $this->get(__FUNCTION__, '/places/autocomplete', [
            'q' => $q,
            'country' => $country,
            'lang' => $lang,
            'at' => self::position($at),
            'limit' => $limit,
            'worldwide' => $worldwide,
        ]));
    }

    /**
     * @param  CoordinateInput  $at
     * @param  string|null  $detail  `'address'` adds the street, in `address`.
     * @return OamResponse<ReverseGeocodeResult>
     */
    public function reverse(Coordinate|array|string $at, ?string $detail = null, ?string $lang = null): OamResponse
    {
        return $this->one(ReverseGeocodeResult::class, $this->get(__FUNCTION__, '/places/geocode/reverse', [
            'at' => self::position($at),
            'detail' => $detail,
            'language' => $lang,
        ]));
    }

    /**
     * Up to 100 points in one call.
     *
     * @param  array<CoordinateInput>  $points
     * @param  string|null  $detail  `'address'` adds the street, in `address`.
     * @return OamResponse<Collection<int, ReverseGeocodeBatchItem>>
     */
    public function reverseBatch(array $points, ?string $detail = null): OamResponse
    {
        return $this->many(ReverseGeocodeBatchItem::class, $this->post(__FUNCTION__, '/places/geocode/reverse/batch', [
            'points' => self::each($points, static fn (Coordinate|array|string $point): array => self::present([
                ...Coordinate::from($point)->toArray(),
                'detail' => $detail,
            ])),
        ]));
    }

    /**
     * Checks a written address ("Rue 14, Badalabougou, Bamako") piece by piece
     * and proposes a clean version.
     *
     * @param  CoordinateInput|null  $near  Chooses between places of the same name.
     * @return OamResponse<AddressValidationResult>
     */
    public function validateAddress(
        string $address,
        ?string $country = null,
        Coordinate|array|string|null $near = null,
    ): OamResponse {
        return $this->one(AddressValidationResult::class, $this->get(__FUNCTION__, '/places/address-validation', [
            'address' => $address,
            'country' => $country,
            'near' => self::position($near),
        ]));
    }

    /**
     * Plus Code of a position.
     *
     * @param  CoordinateInput  $at
     * @param  CoordinateInput|null  $near  Adds the short code to write next to the name of that town.
     * @param  int|null  $length  11 marks a square of 3 m, 10 (by default) one of 14 m.
     * @return OamResponse<PlusCodeResult>
     */
    public function encodePlusCode(
        Coordinate|array|string $at,
        Coordinate|array|string|null $near = null,
        ?int $length = null,
    ): OamResponse {
        return $this->one(PlusCodeResult::class, $this->get(__FUNCTION__, '/places/plus-codes', [
            'at' => self::position($at),
            'near' => self::position($near),
            'length' => $length,
        ]));
    }

    /**
     * Position of a Plus Code.
     *
     * @param  CoordinateInput|null  $near  Needed by a short code.
     * @return OamResponse<PlusCodeResult>
     */
    public function decodePlusCode(string $code, Coordinate|array|string|null $near = null): OamResponse
    {
        return $this->one(PlusCodeResult::class, $this->get(__FUNCTION__, '/places/plus-codes', [
            'code' => $code,
            'near' => self::position($near),
        ]));
    }

    /**
     * Places and addresses in one call; `limit` applies to each.
     *
     * @param  CoordinateInput|null  $near  Nearest places first, and closer addresses preferred.
     * @param  int|null  $radiusMeters  Keeps the places within this distance; needs `near`.
     * @param  bool|null  $worldwide  Also search addresses outside the default country.
     * @return OamResponse<SearchResult>
     */
    public function search(
        string $q,
        ?string $country = null,
        Coordinate|array|string|null $near = null,
        ?int $radiusMeters = null,
        ?int $limit = null,
        ?bool $worldwide = null,
    ): OamResponse {
        return $this->one(SearchResult::class, $this->get(__FUNCTION__, '/places/search', [
            'q' => $q,
            'country' => $country,
            'near' => self::position($near),
            'radius' => $radiusMeters,
            'limit' => $limit,
            'worldwide' => $worldwide,
        ]));
    }

    // ── Places & Geography ────────────────────────────────────────────────────

    /**
     * One page of places; the next one starts at `meta->nextCursor`. See also
     * `allPlaces()`.
     *
     * @param  string|null  $area  Area id; the areas it contains are included.
     * @param  string|null  $locality  Locality id.
     * @param  string|null  $category  Category slug, see `categories()`.
     * @param  string|null  $source  `osm`, `custom` (added by the operator) or `overture`.
     * @param  CoordinateInput|null  $near
     * @param  int|null  $radiusMeters  Needs `near`.
     * @param  array<int|float>|null  $bbox  `[west, south, east, north]`
     * @return OamResponse<Collection<int, Place>>
     */
    public function places(
        ?string $country = null,
        ?string $area = null,
        ?string $locality = null,
        ?string $q = null,
        ?string $category = null,
        ?string $source = null,
        Coordinate|array|string|null $near = null,
        ?int $radiusMeters = null,
        ?array $bbox = null,
        ?bool $openNow = null,
        ?int $limit = null,
        ?string $cursor = null,
    ): OamResponse {
        return $this->many(Place::class, $this->get(__FUNCTION__, '/places', [
            'country' => $country,
            'area' => $area,
            'locality' => $locality,
            'q' => $q,
            'category' => $category,
            'source' => $source,
            'near' => self::position($near),
            'radius' => $radiusMeters,
            'bbox' => $bbox === null ? null : implode(',', $bbox),
            'openNow' => $openNow,
            'limit' => $limit,
            'cursor' => $cursor,
        ]));
    }

    /**
     * Every place, page after page. Each page is one call, made when the loop
     * reaches it: `->take(200)` stops there.
     *
     * @param  string|null  $area  Area id; the areas it contains are included.
     * @param  string|null  $locality  Locality id.
     * @param  string|null  $category  Category slug, see `categories()`.
     * @param  string|null  $source  `osm`, `custom` (added by the operator) or `overture`.
     * @param  CoordinateInput|null  $near
     * @param  int|null  $radiusMeters  Needs `near`.
     * @param  array<int|float>|null  $bbox  `[west, south, east, north]`
     * @param  int  $pageSize  Places per call, 100 at most.
     * @return LazyCollection<int, Place>
     */
    public function allPlaces(
        ?string $country = null,
        ?string $area = null,
        ?string $locality = null,
        ?string $q = null,
        ?string $category = null,
        ?string $source = null,
        Coordinate|array|string|null $near = null,
        ?int $radiusMeters = null,
        ?array $bbox = null,
        ?bool $openNow = null,
        int $pageSize = 100,
    ): LazyCollection {
        return LazyCollection::make(function () use (
            $country, $area, $locality, $q, $category, $source, $near, $radiusMeters, $bbox, $openNow, $pageSize,
        ) {
            $cursor = null;
            do {
                $previous = $cursor;
                $page = $this->places(
                    $country, $area, $locality, $q, $category, $source,
                    $near, $radiusMeters, $bbox, $openNow, $pageSize, $cursor,
                );
                foreach ($page->data as $place) {
                    yield $place;
                }
                $cursor = $page->meta->nextCursor;
                // The same cursor twice would never end.
            } while ($cursor !== null && $cursor !== $previous);
        });
    }

    /** @return OamResponse<Place> */
    public function place(string $id): OamResponse
    {
        return $this->one(Place::class, $this->get(__FUNCTION__, '/places/'.rawurlencode($id)));
    }

    /** @return OamResponse<Collection<int, Category>> */
    public function categories(): OamResponse
    {
        return $this->many(Category::class, $this->get(__FUNCTION__, '/places/categories'));
    }

    /**
     * Places close to a route, in the order they are met.
     *
     * @param  Route|array<string, mixed>|null  $route  A route of `directions()`, or a GeoJSON LineString.
     * @param  array<Coordinate|array{int|float, int|float}>|null  $coordinates  Instead of `route`: its
     *                                                                           `coordinates`, longitude first as in GeoJSON.
     * @return OamResponse<Collection<int, Place>>
     */
    public function placesAlongRoute(
        Route|array|null $route = null,
        ?array $coordinates = null,
        ?int $bufferMeters = null,
        ?string $category = null,
        ?string $q = null,
        ?bool $openNow = null,
        ?int $limit = null,
    ): OamResponse {
        if (($route === null) === ($coordinates === null)) {
            throw new InvalidArgumentException('Give either a route or its coordinates.');
        }

        return $this->many(Place::class, $this->post(__FUNCTION__, '/places/along-route', [
            'route' => match (true) {
                $route instanceof Route => $route->geometry,
                $route !== null => $route,
                default => [
                    'type' => 'LineString',
                    'coordinates' => self::each(
                        $coordinates ?? [],
                        static fn (Coordinate|array $point): array => $point instanceof Coordinate ? $point->toGeoJson() : $point,
                    ),
                ],
            },
            'bufferMeters' => $bufferMeters,
            'category' => $category,
            'q' => $q,
            'openNow' => $openNow,
            'limit' => $limit,
        ]));
    }

    /**
     * Counts places by category around a center, or inside a polygon.
     *
     * @param  CoordinateInput|null  $center
     * @param  int|null  $radiusMeters  Goes with `center`.
     * @param  array<string, mixed>|null  $polygon  GeoJSON Polygon.
     * @param  array<string>|null  $categories  Category slugs.
     * @return OamResponse<PlacesAggregate>
     */
    public function aggregatePlaces(
        Coordinate|array|string|null $center = null,
        ?int $radiusMeters = null,
        ?array $polygon = null,
        ?array $categories = null,
    ): OamResponse {
        if (($center === null) === ($polygon === null)) {
            throw new InvalidArgumentException('Give either a center or a polygon.');
        }

        return $this->one(PlacesAggregate::class, $this->post(__FUNCTION__, '/places/aggregate', [
            'polygon' => $polygon,
            'center' => self::point($center),
            'radiusMeters' => $center === null ? null : $radiusMeters,
            'categories' => $categories === null ? null : array_values($categories),
        ]));
    }

    /** @return OamResponse<Collection<int, Country>> */
    public function countries(): OamResponse
    {
        return $this->many(Country::class, $this->get(__FUNCTION__, '/regions/countries'));
    }

    /** @return OamResponse<Country> */
    public function country(string $iso2): OamResponse
    {
        return $this->one(Country::class, $this->get(__FUNCTION__, '/regions/countries/'.rawurlencode($iso2)));
    }

    /**
     * Administrative areas of a country, widest first.
     *
     * @param  int|null  $level  1 (widest) to 4.
     * @param  string|null  $parent  Id of the area that directly contains them.
     * @return OamResponse<Collection<int, Area>>
     */
    public function areas(
        string $iso2,
        ?int $level = null,
        ?string $parent = null,
        ?string $q = null,
        ?int $limit = null,
    ): OamResponse {
        return $this->many(Area::class, $this->get(__FUNCTION__, '/regions/countries/'.rawurlencode($iso2).'/areas', [
            'level' => $level,
            'parent' => $parent,
            'q' => $q,
            'limit' => $limit,
        ]));
    }

    /**
     * One area, with the areas that contain it in `breadcrumb`.
     *
     * @return OamResponse<Area>
     */
    public function area(string $idOrSlug): OamResponse
    {
        return $this->one(Area::class, $this->get(__FUNCTION__, '/regions/areas/'.rawurlencode($idOrSlug)));
    }

    /**
     * Zones that contain each point, or the nearest one. Nothing is stored: send
     * the zones with the points, up to 100 points and 50 zones.
     *
     * A point is a position, with an `id` if you want one:
     * `['id' => 'moto-1', 'latitude' => 12.6392, 'longitude' => -8.0028]`. A zone
     * has an `id` and an `area` (id or slug), a GeoJSON `polygon`, or a `center`
     * with `radiusMeters` (5,000 when omitted, 50,000 at most).
     *
     * @param  array<CoordinateInput>  $points
     * @param  array<array{id: string, area?: string, polygon?: array<string, mixed>, center?: CoordinateInput, radiusMeters?: int}>  $zones
     * @return OamResponse<Collection<int, GeofenceResult>>
     */
    public function geofence(array $points, array $zones): OamResponse
    {
        return $this->many(GeofenceResult::class, $this->post(__FUNCTION__, '/regions/geofence', [
            'points' => self::each($points, static fn (Coordinate|array|string $point): array => self::present([
                'id' => is_array($point) ? $point['id'] ?? null : null,
                ...Coordinate::from(is_array($point) ? array_diff_key($point, ['id' => true]) : $point)->toArray(),
            ])),
            'zones' => self::each($zones, static fn (array $zone): array => self::present([
                ...$zone,
                'center' => self::point($zone['center'] ?? null),
            ])),
        ]));
    }

    /**
     * Time zone and local time of a place.
     *
     * @param  CoordinateInput  $at
     * @param  Moment  $time  Now when omitted.
     * @return OamResponse<TimeZoneResult>
     */
    public function timeZone(
        Coordinate|array|string $at,
        DateTimeInterface|string|null $time = null,
        ?string $lang = null,
    ): OamResponse {
        return $this->one(TimeZoneResult::class, $this->get(__FUNCTION__, '/regions/timezone', [
            'at' => self::position($at),
            'time' => self::moment($time),
            'language' => $lang,
        ]));
    }

    /**
     * Cities, villages and neighbourhoods.
     *
     * @param  string|null  $q  Exact names come first, then those that begin with it.
     * @param  string|null  $kind  One kind or several separated by commas, e.g. `QUARTER,SUBURB`.
     * @param  string|null  $area  Area id; the areas it contains are included.
     * @param  bool|null  $geometry  Adds `boundary`, and leaves out localities without one. Heavy.
     * @return OamResponse<Collection<int, Locality>>
     */
    public function localities(
        ?string $country = null,
        ?string $q = null,
        ?string $kind = null,
        ?string $area = null,
        ?int $limit = null,
        ?bool $geometry = null,
    ): OamResponse {
        return $this->many(Locality::class, $this->get(__FUNCTION__, '/regions/localities', [
            'country' => $country,
            'q' => $q,
            'kind' => $kind,
            'area' => $area,
            'limit' => $limit,
            'geometry' => $geometry,
        ]));
    }

    /**
     * One locality, by the `id` that `localities()` or `reverse()` gave.
     *
     * @param  bool|null  $geometry  Adds `boundary`, null when none is known.
     * @return OamResponse<Locality>
     */
    public function locality(string $id, ?bool $geometry = null): OamResponse
    {
        return $this->one(Locality::class, $this->get(__FUNCTION__, '/regions/localities/'.rawurlencode($id), [
            'geometry' => $geometry,
        ]));
    }

    // ── Routing & Navigation ──────────────────────────────────────────────────

    /**
     * @param  CoordinateInput  $from
     * @param  CoordinateInput  $to
     * @param  array<CoordinateInput>  $via  Stops on the way, in order.
     * @param  array<AvoidFeature|string>|null  $avoid
     * @param  Moment  $departureTime
     * @return OamResponse<DirectionsResult>
     */
    public function directions(
        Coordinate|array|string $from,
        Coordinate|array|string $to,
        array $via = [],
        TransportMode|string|null $mode = null,
        ?bool $alternatives = null,
        ?array $avoid = null,
        DateTimeInterface|string|null $departureTime = null,
    ): OamResponse {
        $options = ['mode' => self::value($mode), 'alternatives' => $alternatives];
        $avoid = $avoid === null ? null : self::each($avoid, self::value(...));

        return $this->one(DirectionsResult::class, $via === []
            ? $this->get(__FUNCTION__, '/routes/directions', [
                'from' => self::position($from),
                'to' => self::position($to),
                ...$options,
                'avoid' => $avoid === null ? null : implode(',', $avoid),
                'departure_time' => self::moment($departureTime),
            ])
            : $this->post(__FUNCTION__, '/routes/directions', [
                'waypoints' => self::each([$from, ...$via, $to], self::point(...)),
                ...$options,
                'avoid' => $avoid,
                'departure_time' => self::moment($departureTime),
            ]));
    }

    /**
     * Route with written and spoken instructions. Check `meta->modeFallback`
     * before guiding a truck: the route may have been computed for a car.
     *
     * @param  CoordinateInput  $from
     * @param  CoordinateInput  $to
     * @param  array<AvoidFeature|string>|null  $avoid
     * @param  Moment  $departureTime
     * @param  string|null  $destinationName  Named in the arrival instruction.
     * @return OamResponse<DirectionsResult>
     */
    public function navigation(
        Coordinate|array|string $from,
        Coordinate|array|string $to,
        TransportMode|string|null $mode = null,
        ?string $lang = null,
        ?array $avoid = null,
        DateTimeInterface|string|null $departureTime = null,
        ?string $destinationName = null,
    ): OamResponse {
        return $this->one(DirectionsResult::class, $this->get(__FUNCTION__, '/routes/navigation', [
            'from' => self::position($from),
            'to' => self::position($to),
            'mode' => self::value($mode),
            'language' => $lang,
            'avoid' => $avoid === null ? null : implode(',', self::each($avoid, self::value(...))),
            'departure_time' => self::moment($departureTime),
            'destination_name' => $destinationName,
        ]));
    }

    /**
     * @param  CoordinateInput  $from
     * @param  CoordinateInput  $to
     * @param  Moment  $departAt
     * @param  array<AvoidFeature|string>|null  $avoid
     * @return OamResponse<EtaResult>
     */
    public function eta(
        Coordinate|array|string $from,
        Coordinate|array|string $to,
        TransportMode|string|null $mode = null,
        DateTimeInterface|string|null $departAt = null,
        ?array $avoid = null,
    ): OamResponse {
        return $this->one(EtaResult::class, $this->get(__FUNCTION__, '/routes/eta', [
            'from' => self::position($from),
            'to' => self::position($to),
            'mode' => self::value($mode),
            'depart_at' => self::moment($departAt),
            'avoid' => $avoid === null ? null : implode(',', self::each($avoid, self::value(...))),
        ]));
    }

    /**
     * Durations and distances between every pair of points: 25 per side, 300
     * pairs at most.
     *
     * @param  array<CoordinateInput>  $origins
     * @param  array<CoordinateInput>|null  $destinations  The origins when omitted.
     * @param  Moment  $departureTime  Now when omitted. Counts when the service has rush hours.
     * @return OamResponse<MatrixResult>
     */
    public function matrix(
        array $origins,
        ?array $destinations = null,
        TransportMode|string|null $mode = null,
        DateTimeInterface|string|null $departureTime = null,
    ): OamResponse {
        return $this->one(MatrixResult::class, $this->get(__FUNCTION__, '/routes/matrix', [
            'origins' => self::positions($origins),
            'destinations' => $destinations === null ? null : self::positions($destinations),
            'mode' => self::value($mode),
            'departure_time' => self::moment($departureTime),
        ]));
    }

    /**
     * Places a GPS track on the roads: 2 to 100 points.
     *
     * A point is a position, or `['location' => …, 'timestamp' => …,
     * 'accuracyMeters' => …]`. The timestamp is a date or a number of seconds.
     *
     * @param  array<CoordinateInput>  $path
     * @return OamResponse<MapMatchResult>
     */
    public function mapMatching(array $path, TransportMode|string|null $mode = null): OamResponse
    {
        return $this->one(MapMatchResult::class, $this->post(__FUNCTION__, '/routes/map-matching', [
            'mode' => self::value($mode),
            'path' => self::each($path, static function (Coordinate|array|string $point): array {
                if (! is_array($point) || ! isset($point['location'])) {
                    return Coordinate::from($point)->toArray();
                }
                $location = $point['location'];
                $time = $point['timestamp'] ?? null;

                return self::present([
                    ...Coordinate::from(is_string($location) || $location instanceof Coordinate ? $location : (array) $location)->toArray(),
                    'timestamp' => $time instanceof DateTimeInterface ? $time->getTimestamp() : $time,
                    'accuracyMeters' => $point['accuracyMeters'] ?? null,
                ]);
            }),
        ]));
    }

    /**
     * Best order of the stops of one driver, 50 at most.
     *
     * @param  array<CoordinateInput>  $waypoints
     * @param  string|null  $source  `any`, or `first` to start at the first stop.
     * @param  string|null  $destination  `any`, or `last` to finish at the last one.
     * @param  array<array{int, int}>|null  $before  Stops that must come before others, as indices of `$waypoints`: `[[1, 2]]` passes by waypoint 1, the pickup, before waypoint 2, its delivery.
     * @param  Moment  $departureTime  Now when omitted. Counts when the service has rush hours.
     * @return OamResponse<OptimizeResult>
     */
    public function optimize(
        array $waypoints,
        TransportMode|string|null $mode = null,
        ?bool $roundtrip = null,
        ?string $source = null,
        ?string $destination = null,
        ?array $before = null,
        DateTimeInterface|string|null $departureTime = null,
    ): OamResponse {
        return $this->one(OptimizeResult::class, $this->post(__FUNCTION__, '/routes/optimize', [
            'waypoints' => self::each($waypoints, self::point(...)),
            'mode' => self::value($mode),
            'roundtrip' => $roundtrip,
            'source' => $source,
            'destination' => $destination,
            'before' => $before,
            'departure_time' => self::moment($departureTime),
        ]));
    }

    /**
     * Shares stops between several drivers: who serves what, in which order,
     * within capacities and hours. Up to 20 vehicles and 80 stops.
     *
     * A vehicle comes back to `start` without `end`; with `openEnd`, its tour
     * ends at the last stop. `capacity` and `demand` are in the same unit.
     *
     * @param  array<array{id: string, start: CoordinateInput, end?: CoordinateInput, openEnd?: bool, capacity?: int|float, maxStops?: int, availableFrom?: Moment, availableUntil?: Moment}>  $vehicles
     * @param  array<array{id: string, at: CoordinateInput, demand?: int|float, serviceSeconds?: int, notBefore?: Moment, notAfter?: Moment}>  $stops
     * @param  Moment  $departureTime  Now when omitted.
     * @param  bool|null  $balance  Tours of similar length rather than the shortest total.
     * @param  bool|null  $geometry  `false` leaves out the line of each tour, for a faster answer.
     * @return OamResponse<FleetResult>
     */
    public function optimizeFleet(
        array $vehicles,
        array $stops,
        TransportMode|string|null $mode = null,
        DateTimeInterface|string|null $departureTime = null,
        ?bool $balance = null,
        ?bool $geometry = null,
    ): OamResponse {
        return $this->one(FleetResult::class, $this->post(__FUNCTION__, '/routes/optimize/fleet', [
            'vehicles' => self::each($vehicles, static fn (array $vehicle): array => self::present([
                ...$vehicle,
                'start' => self::point($vehicle['start']),
                'end' => self::point($vehicle['end'] ?? null),
                'availableFrom' => self::moment($vehicle['availableFrom'] ?? null),
                'availableUntil' => self::moment($vehicle['availableUntil'] ?? null),
            ])),
            'stops' => self::each($stops, static fn (array $stop): array => self::present([
                ...array_diff_key($stop, ['at' => true]),
                ...Coordinate::from($stop['at'])->toArray(),
                'notBefore' => self::moment($stop['notBefore'] ?? null),
                'notAfter' => self::moment($stop['notAfter'] ?? null),
            ])),
            'mode' => self::value($mode),
            'departureTime' => self::moment($departureTime),
            'balance' => $balance,
            'geometry' => $geometry,
        ]));
    }

    /**
     * Closest points on the roads.
     *
     * @param  CoordinateInput  $at
     * @param  int|null  $number  1 to 10.
     * @return OamResponse<NearestResult>
     */
    public function nearest(
        Coordinate|array|string $at,
        TransportMode|string|null $mode = null,
        ?int $number = null,
    ): OamResponse {
        return $this->one(NearestResult::class, $this->get(__FUNCTION__, '/routes/nearest', [
            'at' => self::position($at),
            'mode' => self::value($mode),
            'number' => $number,
        ]));
    }

    /**
     * Area reachable in some minutes.
     *
     * @param  CoordinateInput  $center
     * @param  array<int>  $contours  1 to 5 durations, from 1 to 60 minutes.
     * @param  Moment  $departureTime  Now when omitted. Counts when the service has rush hours.
     * @return OamResponse<IsochroneResult>
     */
    public function isochrone(
        Coordinate|array|string $center,
        array $contours,
        TransportMode|string|null $mode = null,
        DateTimeInterface|string|null $departureTime = null,
    ): OamResponse {
        return $this->one(IsochroneResult::class, $this->get(__FUNCTION__, '/routes/isochrone', [
            'center' => self::position($center),
            'contours' => implode(',', $contours),
            'mode' => self::value($mode),
            'departure_time' => self::moment($departureTime),
        ]));
    }

    // ── Maps & Offline ────────────────────────────────────────────────────────

    /** @return OamResponse<Collection<int, MapStyle>> */
    public function mapStyles(): OamResponse
    {
        return $this->many(MapStyle::class, $this->get(__FUNCTION__, '/maps/styles'));
    }

    /** @return OamResponse<MapMetadata> */
    public function mapMetadata(): OamResponse
    {
        return $this->one(MapMetadata::class, $this->get(__FUNCTION__, '/maps/metadata'));
    }

    /** Address of a map style, with the public key. */
    public function styleUrl(MapTheme|string $styleId = MapTheme::Light, ?string $lang = null): string
    {
        return $this->publicUrl('/maps/styles/'.rawurlencode(self::value($styleId)), ['lang' => $lang]);
    }

    /**
     * Address of a map image, with the public key.
     *
     * @param  CoordinateInput  $center
     * @param  string|null  $size  `600x400`
     * @param  string|null  $theme  `light` or `dark`
     * @param  int|null  $scale  1 or 2
     * @param  array<CoordinateInput>|null  $markers  Positions, or `'lat,lng,#color,label'`.
     * @param  array<CoordinateInput>|null  $path
     */
    public function staticMapUrl(
        Coordinate|array|string $center,
        int|float|null $zoom = null,
        ?string $size = null,
        MapTheme|string|null $theme = null,
        StaticMapFormat|string|null $format = null,
        ?int $scale = null,
        ?int $quality = null,
        ?array $markers = null,
        ?array $path = null,
    ): string {
        return $this->publicUrl('/maps/static', [
            'center' => self::position($center),
            'zoom' => $zoom,
            'size' => $size,
            'theme' => self::value($theme),
            'format' => self::value($format),
            'scale' => $scale,
            'quality' => $quality,
            'markers' => $markers === null ? null : implode('|', self::each(
                $markers,
                static fn (Coordinate|array|string $marker): string => is_string($marker) ? $marker : (string) Coordinate::from($marker),
            )),
            'path' => $path === null ? null : self::positions($path),
        ]);
    }

    /** Address of the whole basemap, with the public key. */
    public function pmtilesUrl(): string
    {
        return $this->publicUrl('/maps/tiles/basemap.pmtiles');
    }

    /** Page of the licences and credits, on the server of the API. */
    public function legalUrl(): string
    {
        return self::origin($this->publicBaseUrl).'/legal';
    }

    /** @return OamResponse<Collection<int, OfflinePack>> */
    public function offlinePacks(): OamResponse
    {
        return $this->many(OfflinePack::class, $this->get(__FUNCTION__, '/maps/offline/packs'));
    }

    /** Address of the map of a pack, with the public key. */
    public function offlinePackDownloadUrl(string $id): string
    {
        return $this->publicUrl('/maps/offline/packs/'.rawurlencode($id).'/download');
    }

    /** Address of the SQLite search database of a pack, with the public key. */
    public function offlinePackSearchUrl(string $id): string
    {
        return $this->publicUrl('/maps/offline/packs/'.rawurlencode($id).'/search');
    }

    // ── Service ───────────────────────────────────────────────────────────────

    /**
     * What this server can do; needs no key.
     *
     * @return OamResponse<Capabilities>
     */
    public function capabilities(): OamResponse
    {
        return $this->one(Capabilities::class, $this->get(__FUNCTION__, '/capabilities'));
    }

    /**
     * Whether the API answers; needs no key.
     *
     * @return OamResponse<HealthStatus>
     */
    public function health(): OamResponse
    {
        return $this->one(HealthStatus::class, $this->get(__FUNCTION__, '/health'));
    }

    // ── Transport ─────────────────────────────────────────────────────────────

    /**
     * Makes the call and returns the answer as received.
     *
     * @param  string  $call  Name of the method of this class.
     * @param  'GET'|'POST'  $method
     * @param  array<string, mixed>  $parameters  Query of a GET, body of a POST.
     * @return array<string, mixed>
     */
    protected function send(string $call, string $method, string $path, array $parameters): array
    {
        if ($method === 'POST') {
            return $this->request($method, self::address($this->baseUrl, $path), $parameters);
        }
        $url = self::address($this->baseUrl, $path, $parameters);
        if ($this->cache === null || ! in_array($call, self::CACHEABLE, true)) {
            return $this->request($method, $url);
        }

        // Two keys may not have the same rights.
        $key = 'openafricamaps:'.hash('sha256', $this->apiKey.' '.$url);
        $kept = $this->cache->get($key);
        if (is_array($kept)) {
            /** @var array<string, mixed> $kept */
            return $kept;
        }
        $answer = $this->request($method, $url);
        $this->cache->put($key, $answer, $this->cacheTtl);

        return $answer;
    }

    /**
     * @param  'GET'|'POST'  $method
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $url, array $body = []): array
    {
        for ($attempt = 0; ; $attempt++) {
            $request = $this->http->acceptJson()
                ->timeout($this->timeout)
                ->connectTimeout(min($this->timeout, 10));
            if ($this->apiKey !== null) {
                $request->withToken($this->apiKey);
            }
            try {
                /** @var Response $response */
                $response = $method === 'GET' ? $request->get($url) : $request->post($url, $body);
            } catch (ConnectionException $e) {
                throw new OamConnectionException(
                    "OpenAfricaMaps did not answer at {$this->baseUrl}: {$e->getMessage()}",
                    previous: $e,
                );
            }
            if ($response->successful()) {
                return self::answer($response);
            }
            if (! in_array($response->status(), self::RETRIED, true) || $attempt >= $this->maxRetries) {
                throw OamApiException::fromResponse($response);
            }
            $seconds = (int) $response->header('Retry-After');
            Sleep::for($seconds > 0 ? min($seconds * 1000, self::MAX_WAIT_MS) : 200 * 2 ** $attempt)->milliseconds();
        }
    }

    /** @return array<string, mixed> */
    private static function answer(Response $response): array
    {
        $answer = $response->json();
        if (! is_array($answer) || ! isset($answer['data'])) {
            throw new OamApiException(
                'INVALID_RESPONSE',
                'The answer is not one of the OpenAfricaMaps API. Check the URL.',
                $response->status(),
            );
        }

        /** @var array<string, mixed> $answer */
        return $answer;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $call, string $path, array $query = []): array
    {
        return $this->send($call, 'GET', $path, self::present($query));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function post(string $call, string $path, array $body): array
    {
        return $this->send($call, 'POST', $path, self::present($body));
    }

    /**
     * @template T of Data
     *
     * @param  class-string<T>  $class
     * @param  array<string, mixed>  $answer
     * @return OamResponse<T>
     */
    private function one(string $class, array $answer): OamResponse
    {
        return new OamResponse((new Fields($answer))->one('data', $class), $answer);
    }

    /**
     * @template T of Data
     *
     * @param  class-string<T>  $class
     * @param  array<string, mixed>  $answer
     * @return OamResponse<Collection<int, T>>
     */
    private function many(string $class, array $answer): OamResponse
    {
        return new OamResponse(new Collection((new Fields($answer))->list('data', $class)), $answer);
    }

    // ── URLs and values ───────────────────────────────────────────────────────

    /**
     * For a page or an application: only ever holds the public key.
     *
     * @param  array<string, mixed>  $query
     */
    private function publicUrl(string $path, array $query = []): string
    {
        return self::address($this->publicBaseUrl, $path, self::present([...$query, 'key' => $this->publicKey]));
    }

    /** @param  array<string, mixed>  $query */
    private static function address(string $base, string $path, array $query = []): string
    {
        $query = array_map(static fn (mixed $value): mixed => is_bool($value) ? ($value ? 'true' : 'false') : $value, $query);

        return $base.$path.($query === [] ? '' : '?'.http_build_query($query));
    }

    private static function normalizeBaseUrl(string $url, string $setting = 'OAM_URL'): string
    {
        $url = rtrim(trim($url), '/');
        if (preg_match('~^https?://[^/?#\s@]+(/[^?#\s]*)?$~i', $url) !== 1) {
            throw new InvalidArgumentException(
                "Give the URL of an OpenAfricaMaps server, such as https://maps.example.org: set {$setting} in .env.",
            );
        }

        return str_ends_with($url, '/v1') ? $url : "{$url}/v1";
    }

    private static function origin(string $url): string
    {
        return preg_replace('~^(https?://[^/]+).*$~i', '$1', $url) ?? $url;
    }

    /**
     * Without the options left out, nor empty texts.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function present(array $values): array
    {
        return array_filter($values, static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @template TItem
     * @template TResult
     *
     * @param  array<TItem>  $items
     * @param  callable(TItem): TResult  $read
     * @return list<TResult>
     */
    private static function each(array $items, callable $read): array
    {
        return array_map($read, array_values($items));
    }

    /** @param  CoordinateInput|null  $value */
    private static function position(Coordinate|array|string|null $value): ?string
    {
        return $value === null ? null : (string) Coordinate::from($value);
    }

    /**
     * @param  CoordinateInput|null  $value
     * @return array{latitude: float, longitude: float}|null
     */
    private static function point(Coordinate|array|string|null $value): ?array
    {
        return $value === null ? null : Coordinate::from($value)->toArray();
    }

    /** @param  array<CoordinateInput>  $values */
    private static function positions(array $values): string
    {
        return implode(';', self::each($values, self::position(...)));
    }

    /** @return ($value is null ? null : string) */
    private static function value(BackedEnum|string|null $value): ?string
    {
        return $value instanceof BackedEnum ? (string) $value->value : $value;
    }

    /** @param  Moment  $value */
    private static function moment(DateTimeInterface|string|null $value): ?string
    {
        return $value instanceof DateTimeInterface
            ? CarbonImmutable::instance($value)->utc()->format('Y-m-d\TH:i:s.v\Z')
            : $value;
    }

    /**
     * Keeps the server key out of `dd()` and of error pages.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'baseUrl' => $this->baseUrl,
            'publicBaseUrl' => $this->publicBaseUrl,
            'publicKey' => $this->publicKey,
            'apiKey' => $this->apiKey === null ? null : '********',
        ];
    }
}
