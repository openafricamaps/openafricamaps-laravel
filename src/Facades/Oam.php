<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Facades;

use Closure;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\LazyCollection;
use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\AddressValidationResult;
use OpenAfricaMaps\Laravel\Data\Area;
use OpenAfricaMaps\Laravel\Data\Capabilities;
use OpenAfricaMaps\Laravel\Data\Category;
use OpenAfricaMaps\Laravel\Data\Country;
use OpenAfricaMaps\Laravel\Data\DirectionsResult;
use OpenAfricaMaps\Laravel\Data\EtaResult;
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
use OpenAfricaMaps\Laravel\Enums\MapTheme;
use OpenAfricaMaps\Laravel\Enums\StaticMapFormat;
use OpenAfricaMaps\Laravel\Enums\TransportMode;
use OpenAfricaMaps\Laravel\Exceptions\OamException;
use OpenAfricaMaps\Laravel\OamClient;
use OpenAfricaMaps\Laravel\OamResponse;
use OpenAfricaMaps\Laravel\Testing\FakeResponse;
use OpenAfricaMaps\Laravel\Testing\OamFake;
use OpenAfricaMaps\Laravel\Testing\RecordedCall;

/**
 * @method static OamResponse<Collection<int, GeocodeResult>> geocode(string $q, ?string $country = null, ?string $lang = null, Coordinate|mixed[]|string|null $at = null, ?int $limit = null, ?bool $worldwide = null)
 * @method static OamResponse<Collection<int, GeocodeBatchItem>> geocodeBatch(mixed[] $items)
 * @method static OamResponse<Collection<int, GeocodeResult>> autocomplete(string $q, ?string $country = null, ?string $lang = null, Coordinate|mixed[]|string|null $at = null, ?int $limit = null, ?bool $worldwide = null)
 * @method static OamResponse<ReverseGeocodeResult> reverse(Coordinate|mixed[]|string $at, ?string $detail = null, ?string $lang = null)
 * @method static OamResponse<Collection<int, ReverseGeocodeBatchItem>> reverseBatch(mixed[] $points, ?string $detail = null)
 * @method static OamResponse<AddressValidationResult> validateAddress(string $address, ?string $country = null, Coordinate|mixed[]|string|null $near = null)
 * @method static OamResponse<PlusCodeResult> encodePlusCode(Coordinate|mixed[]|string $at, Coordinate|mixed[]|string|null $near = null, ?int $length = null)
 * @method static OamResponse<PlusCodeResult> decodePlusCode(string $code, Coordinate|mixed[]|string|null $near = null)
 * @method static OamResponse<SearchResult> search(string $q, ?string $country = null, Coordinate|mixed[]|string|null $near = null, ?int $radiusMeters = null, ?int $limit = null, ?bool $worldwide = null)
 * @method static OamResponse<Collection<int, Place>> places(?string $country = null, ?string $area = null, ?string $locality = null, ?string $q = null, ?string $category = null, ?string $source = null, Coordinate|mixed[]|string|null $near = null, ?int $radiusMeters = null, mixed[]|null $bbox = null, ?bool $openNow = null, ?int $limit = null, ?string $cursor = null)
 * @method static LazyCollection<int, Place> allPlaces(?string $country = null, ?string $area = null, ?string $locality = null, ?string $q = null, ?string $category = null, ?string $source = null, Coordinate|mixed[]|string|null $near = null, ?int $radiusMeters = null, mixed[]|null $bbox = null, ?bool $openNow = null, int $pageSize = 100)
 * @method static OamResponse<Place> place(string $id)
 * @method static OamResponse<Collection<int, Category>> categories()
 * @method static OamResponse<Collection<int, Place>> placesAlongRoute(Route|mixed[]|null $route = null, mixed[]|null $coordinates = null, ?int $bufferMeters = null, ?string $category = null, ?string $q = null, ?bool $openNow = null, ?int $limit = null)
 * @method static OamResponse<PlacesAggregate> aggregatePlaces(Coordinate|mixed[]|string|null $center = null, ?int $radiusMeters = null, mixed[]|null $polygon = null, mixed[]|null $categories = null)
 * @method static OamResponse<Collection<int, Country>> countries()
 * @method static OamResponse<Country> country(string $iso2)
 * @method static OamResponse<Collection<int, Area>> areas(string $iso2, ?int $level = null, ?string $parent = null, ?string $q = null, ?int $limit = null)
 * @method static OamResponse<Area> area(string $idOrSlug)
 * @method static OamResponse<Collection<int, GeofenceResult>> geofence(mixed[] $points, mixed[] $zones)
 * @method static OamResponse<TimeZoneResult> timeZone(Coordinate|mixed[]|string $at, DateTimeInterface|string|null $time = null, ?string $lang = null)
 * @method static OamResponse<Collection<int, Locality>> localities(?string $country = null, ?string $q = null, ?string $kind = null, ?string $area = null, ?int $limit = null, ?bool $geometry = null)
 * @method static OamResponse<Locality> locality(string $id, ?bool $geometry = null)
 * @method static OamResponse<DirectionsResult> directions(Coordinate|mixed[]|string $from, Coordinate|mixed[]|string $to, mixed[] $via = [], TransportMode|string|null $mode = null, ?bool $alternatives = null, mixed[]|null $avoid = null, DateTimeInterface|string|null $departureTime = null)
 * @method static OamResponse<DirectionsResult> navigation(Coordinate|mixed[]|string $from, Coordinate|mixed[]|string $to, TransportMode|string|null $mode = null, ?string $lang = null, mixed[]|null $avoid = null, DateTimeInterface|string|null $departureTime = null, ?string $destinationName = null)
 * @method static OamResponse<EtaResult> eta(Coordinate|mixed[]|string $from, Coordinate|mixed[]|string $to, TransportMode|string|null $mode = null, DateTimeInterface|string|null $departAt = null, mixed[]|null $avoid = null)
 * @method static OamResponse<MatrixResult> matrix(mixed[] $origins, mixed[]|null $destinations = null, TransportMode|string|null $mode = null, DateTimeInterface|string|null $departureTime = null)
 * @method static OamResponse<MapMatchResult> mapMatching(mixed[] $path, TransportMode|string|null $mode = null)
 * @method static OamResponse<OptimizeResult> optimize(mixed[] $waypoints, TransportMode|string|null $mode = null, ?bool $roundtrip = null, ?string $source = null, ?string $destination = null, ?array<array{int, int}> $before = null, DateTimeInterface|string|null $departureTime = null)
 * @method static OamResponse<FleetResult> optimizeFleet(mixed[] $vehicles, mixed[] $stops, TransportMode|string|null $mode = null, DateTimeInterface|string|null $departureTime = null, ?bool $balance = null, ?bool $geometry = null)
 * @method static OamResponse<NearestResult> nearest(Coordinate|mixed[]|string $at, TransportMode|string|null $mode = null, ?int $number = null)
 * @method static OamResponse<IsochroneResult> isochrone(Coordinate|mixed[]|string $center, mixed[] $contours, TransportMode|string|null $mode = null, DateTimeInterface|string|null $departureTime = null)
 * @method static OamResponse<Collection<int, MapStyle>> mapStyles()
 * @method static OamResponse<MapMetadata> mapMetadata()
 * @method static string styleUrl(MapTheme|string $styleId = MapTheme::Light, ?string $lang = null)
 * @method static string staticMapUrl(Coordinate|mixed[]|string $center, int|float|null $zoom = null, ?string $size = null, MapTheme|string|null $theme = null, StaticMapFormat|string|null $format = null, ?int $scale = null, ?int $quality = null, mixed[]|null $markers = null, mixed[]|null $path = null)
 * @method static string pmtilesUrl()
 * @method static string legalUrl()
 * @method static OamResponse<Collection<int, OfflinePack>> offlinePacks()
 * @method static string offlinePackDownloadUrl(string $id)
 * @method static string offlinePackSearchUrl(string $id)
 * @method static OamResponse<Capabilities> capabilities()
 * @method static OamResponse<HealthStatus> health()
 *
 * @see OamClient
 */
final class Oam extends Facade
{
    /**
     * Replaces the client everywhere in the application, for a test.
     *
     * By method name: `['geocode' => [['name' => 'Badalabougou']]]`.
     *
     * @param  array<string, array<array-key, mixed>|FakeResponse|OamException|(Closure(RecordedCall): (array<array-key, mixed>|FakeResponse|OamException))>  $answers
     */
    public static function fake(array $answers = []): OamFake
    {
        $url = config('openafricamaps.url');
        $publicKey = config('openafricamaps.public_key');
        $publicUrl = config('openafricamaps.public_url');
        $fake = new OamFake(
            $answers,
            is_string($url) && $url !== '' ? $url : 'https://maps.example.org',
            is_string($publicKey) ? $publicKey : null,
            is_string($publicUrl) ? $publicUrl : null,
        );
        self::swap($fake);

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return OamClient::class;
    }
}
