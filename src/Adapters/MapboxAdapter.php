<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Adapters;

use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\IsochroneFeature;
use OpenAfricaMaps\Laravel\Data\OptimizedWaypoint;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Data\RouteLeg;
use OpenAfricaMaps\Laravel\Data\RouteManeuver;
use OpenAfricaMaps\Laravel\OamClient;

/**
 * Answers in the shape of the Mapbox web services, with their common fields. As
 * at Mapbox, positions are `[longitude, latitude]`.
 *
 * @phpstan-type LngLat array{int|float, int|float}
 * @phpstan-type Json array<string, mixed>
 */
final readonly class MapboxAdapter
{
    public function __construct(private OamClient $client) {}

    /**
     * @param  LngLat|null  $proximity
     * @return Json
     */
    public function forwardGeocode(
        string $query,
        ?string $country = null,
        ?array $proximity = null,
        ?string $language = null,
        ?int $limit = null,
    ): array {
        $matches = Common::located($this->client->geocode(
            $query,
            country: $country,
            lang: Common::language($language),
            at: $proximity === null ? null : Coordinate::fromGeoJson($proximity),
            limit: $limit,
        )->data);

        return self::collection(array_map(static fn (array $match): array => [
            'type' => 'Feature',
            'place_name' => $match[0]->label(),
            'text' => $match[0]->name,
            'center' => $match[1]->toGeoJson(),
            'geometry' => ['type' => 'Point', 'coordinates' => $match[1]->toGeoJson()],
            'properties' => Common::known([
                'source' => $match[0]->source,
                'plus_code' => $match[0]->type === 'plus_code' ? $match[0]->name : null,
            ]),
        ], $matches));
    }

    /**
     * @param  LngLat  $lngLat
     * @return Json
     */
    public function reverseGeocode(array $lngLat, ?string $language = null): array
    {
        $found = $this->client->reverse(Coordinate::fromGeoJson($lngLat), lang: Common::language($language))->data;

        return self::collection([[
            'type' => 'Feature',
            'place_name' => $found->humanAddress,
            'center' => $lngLat,
            'geometry' => ['type' => 'Point', 'coordinates' => $lngLat],
            'properties' => ['resolution' => $found->resolution],
        ]]);
    }

    /**
     * @param  array<LngLat>  $waypoints
     * @param  string  $profile  `driving`, `driving-traffic`, `walking` or `cycling`.
     * @param  string|null  $language  Adds `instruction` and `voiceInstruction` to the steps. Only between
     *                                 two points and without `alternatives`: the API writes no text otherwise.
     * @return Json
     */
    public function getDirections(
        array $waypoints,
        string $profile = 'driving',
        ?bool $alternatives = null,
        ?string $language = null,
    ): array {
        $points = self::points($waypoints);
        $from = array_shift($points);
        $to = array_pop($points);
        if ($from === null || $to === null) {
            throw new InvalidArgumentException('A route needs at least two points.');
        }
        $mode = self::mode($profile);
        $lang = Common::language($language);
        $answer = $lang !== null && $points === [] && ! $alternatives
            ? $this->client->navigation($from, $to, mode: $mode, lang: $lang)
            : $this->client->directions($from, $to, via: $points, mode: $mode, alternatives: $alternatives);

        return [
            'code' => 'Ok',
            'routes' => array_map(static fn (Route $route): array => [
                ...self::trip($route),
                'legs' => array_map(static fn (RouteLeg $leg): array => [
                    'distance' => $leg->distanceMeters,
                    'duration' => $leg->durationSeconds,
                    'steps' => array_map(static fn (RouteManeuver $step): array => $step->raw, $leg->maneuvers),
                ], $route->legs),
            ], $answer->data->routes),
        ];
    }

    /**
     * @param  LngLat  $coordinates
     * @param  array<int>  $contoursMinutes
     * @param  string  $profile  `driving`, `walking` or `cycling`.
     * @return Json
     */
    public function getIsochrone(array $coordinates, array $contoursMinutes, string $profile = 'driving'): array
    {
        $areas = $this->client->isochrone(
            Coordinate::fromGeoJson($coordinates),
            $contoursMinutes,
            mode: self::mode($profile),
        )->data->features;

        return self::collection(array_map(static fn (IsochroneFeature $area): array => [
            'type' => 'Feature',
            'properties' => ['contour' => $area->minutes],
            'geometry' => $area->geometry,
        ], array_filter($areas, static fn (IsochroneFeature $area): bool => $area->geometry !== null)));
    }

    /**
     * Seconds and metres between every pair, as the Matrix API returns them.
     *
     * @param  array<LngLat>  $coordinates
     * @param  array<int>|null  $sources  Positions in `$coordinates`; all of them when omitted.
     * @param  array<int>|null  $destinations
     * @param  string  $profile  `driving`, `driving-traffic`, `walking` or `cycling`.
     * @return Json
     */
    public function getMatrix(
        array $coordinates,
        ?array $sources = null,
        ?array $destinations = null,
        string $profile = 'driving',
    ): array {
        $points = self::points($coordinates);
        $matrix = $this->client->matrix(
            self::pick($points, $sources),
            self::pick($points, $destinations),
            mode: self::mode($profile),
        )->data;

        return ['code' => 'Ok', 'durations' => $matrix->durations, 'distances' => $matrix->distances];
    }

    /**
     * Best order of the stops, back to the first one.
     *
     * @param  array<LngLat>  $waypoints
     * @param  string  $profile  `driving`, `driving-traffic`, `walking` or `cycling`.
     * @return Json
     */
    public function getOptimization(array $waypoints, string $profile = 'driving', ?bool $roundtrip = null): array
    {
        $tour = $this->client->optimize(
            self::points($waypoints),
            mode: self::mode($profile),
            roundtrip: $roundtrip,
        )->data;

        return [
            'code' => 'Ok',
            'waypoints' => array_map(static fn (OptimizedWaypoint $stop): array => [
                'waypoint_index' => $stop->tripIndex,
                'name' => $stop->name ?? '',
                'location' => $stop->location->toGeoJson(),
            ], $tour->waypoints),
            'trips' => [self::trip($tour->route)],
        ];
    }

    /** @return Json */
    private static function trip(Route $route): array
    {
        return [
            'distance' => $route->distanceMeters,
            'duration' => $route->durationSeconds,
            'geometry' => $route->geometry,
        ];
    }

    /**
     * @param  array<Json>  $features
     * @return Json
     */
    private static function collection(array $features): array
    {
        return ['type' => 'FeatureCollection', 'features' => array_values($features)];
    }

    /**
     * @param  array<LngLat>  $positions
     * @return list<Coordinate>
     */
    private static function points(array $positions): array
    {
        return array_map(Coordinate::fromGeoJson(...), array_values($positions));
    }

    /**
     * @param  list<Coordinate>  $points
     * @param  array<int>|null  $indexes  Every point when omitted.
     * @return array<Coordinate>
     */
    private static function pick(array $points, ?array $indexes): array
    {
        return $indexes === null ? $points : array_map(
            static fn (int $index): Coordinate => $points[$index]
                ?? throw new InvalidArgumentException("There is no point {$index} in the coordinates."),
            $indexes,
        );
    }

    private static function mode(string $profile): string
    {
        return $profile === 'driving-traffic' ? 'driving' : $profile;
    }
}
