<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Adapters;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\GeocodeResult;
use OpenAfricaMaps\Laravel\Data\Place;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Data\RouteLeg;
use OpenAfricaMaps\Laravel\Data\RouteManeuver;
use OpenAfricaMaps\Laravel\Enums\TransportMode;
use OpenAfricaMaps\Laravel\OamClient;

/**
 * Answers in the shape of the Google Maps web services, with their common
 * fields. A position is `['lat' => …, 'lng' => …]` or any other `Coordinate`.
 *
 * @phpstan-import-type CoordinateInput from Coordinate
 *
 * @phpstan-type Json array<string, mixed>
 */
final readonly class GoogleMapsAdapter
{
    private const MODES = [
        'driving' => TransportMode::Driving,
        'walking' => TransportMode::Walking,
        'bicycling' => TransportMode::Cycling,
        'motorcycle' => TransportMode::Motorcycle,
    ];

    public function __construct(private OamClient $client) {}

    /** @return Json */
    public function geocode(string $address, ?string $region = null, ?string $language = null): array
    {
        $matches = Common::located(
            $this->client->geocode($address, country: $region, lang: Common::language($language))->data,
        );

        return self::results(array_map(static fn (array $match): array => Common::known([
            'formatted_address' => $match[0]->label(),
            'geometry' => ['location' => self::latLng($match[1])],
            'plus_code' => $match[0]->type === 'plus_code' ? ['global_code' => $match[0]->name] : null,
        ]), $matches));
    }

    /**
     * @param  CoordinateInput  $latlng
     * @return Json
     */
    public function reverseGeocode(Coordinate|array|string $latlng, ?string $language = null): array
    {
        $at = Coordinate::from($latlng);
        $found = $this->client->reverse($at, lang: Common::language($language))->data;

        return self::results([[
            'formatted_address' => $found->humanAddress,
            'geometry' => ['location' => self::latLng($at)],
            'plus_code' => ['global_code' => $found->plusCode->global],
        ]]);
    }

    /**
     * Suggestions while typing, as Places Autocomplete returns them.
     *
     * @param  CoordinateInput|null  $location
     * @return Json
     */
    public function placeAutocomplete(
        string $input,
        Coordinate|array|string|null $location = null,
        ?string $region = null,
        ?string $language = null,
    ): array {
        $items = $this->client->autocomplete(
            $input,
            country: $region,
            lang: Common::language($language),
            at: $location,
        )->data;

        return self::results($items->map(static function (GeocodeResult $item): array {
            $description = $item->label();
            $rest = str_starts_with($description, $item->name) ? substr($description, strlen($item->name)) : $description;

            return [
                'description' => $description,
                'place_id' => $item->id,
                'matched_substrings' => $item->matchedSubstrings,
                'structured_formatting' => [
                    'main_text' => $item->name,
                    'secondary_text' => ltrim($rest, ", \t\n\r"),
                ],
            ];
        })->all(), 'predictions');
    }

    /**
     * @param  CoordinateInput  $location
     * @param  string|null  $type  A category of `OamClient::categories()`, e.g. "pharmacie".
     * @return Json
     */
    public function nearbySearch(
        Coordinate|array|string $location,
        ?int $radius = null,
        ?string $type = null,
        ?string $keyword = null,
        ?bool $opennow = null,
    ): array {
        $places = $this->client->places(
            q: $keyword,
            category: $type,
            near: $location,
            radiusMeters: $radius,
            openNow: $opennow,
        )->data;

        return self::results($places->map(self::place(...))->all());
    }

    /** @return Json */
    public function placeDetails(string $place_id): array
    {
        $place = $this->client->place($place_id)->data;

        return [
            'status' => 'OK',
            'result' => [
                ...self::place($place),
                ...Common::known([
                    'formatted_phone_number' => $place->contact->phone,
                    'website' => $place->contact->website,
                ]),
            ],
        ];
    }

    /**
     * Shape of the Google Address Validation API, reduced to what is known.
     *
     * @param  array{addressLines: array<string>, regionCode?: string|null}  $address
     * @return Json
     */
    public function validateAddress(array $address): array
    {
        $checked = $this->client->validateAddress(
            implode(', ', $address['addressLines']),
            country: $address['regionCode'] ?? null,
        )->data;
        $statuses = array_column($checked->parts, 'status');

        return [
            'result' => [
                'verdict' => [
                    'addressComplete' => $checked->verdict === 'CONFIRMED',
                    'hasUnconfirmedComponents' => array_intersect(['NOT_FOUND', 'AMBIGUOUS'], $statuses) !== [],
                    'hasReplacedComponents' => in_array('CORRECTED', $statuses, true),
                ],
                'address' => ['formattedAddress' => $checked->suggestedAddress],
                'geocode' => $checked->location === null ? null : [
                    'location' => $checked->location->toArray(),
                    'plusCode' => Common::known(['globalCode' => $checked->place?->plusCode->global]),
                ],
            ],
        ];
    }

    /**
     * @param  CoordinateInput  $location
     * @param  int|null  $timestamp  Seconds, as Google takes it.
     * @return Json
     */
    public function timezone(
        Coordinate|array|string $location,
        ?int $timestamp = null,
        ?string $language = null,
    ): array {
        $zone = $this->client->timeZone(
            $location,
            time: $timestamp === null ? null : CarbonImmutable::createFromTimestampUTC($timestamp),
            lang: Common::language($language),
        )->data;

        return [
            'status' => 'OK',
            'timeZoneId' => $zone->timeZone,
            'timeZoneName' => $zone->name,
            // Summer time included: it is not told apart.
            'rawOffset' => $zone->utcOffsetMinutes * 60,
            'dstOffset' => 0,
        ];
    }

    /**
     * @param  CoordinateInput  $origin
     * @param  CoordinateInput  $destination
     * @param  string  $mode  `driving`, `walking`, `bicycling` or `motorcycle`.
     * @return Json
     */
    public function directions(
        Coordinate|array|string $origin,
        Coordinate|array|string $destination,
        string $mode = 'driving',
        ?string $language = null,
    ): array {
        $answer = $this->client->navigation(
            $origin,
            $destination,
            mode: self::mode($mode),
            lang: Common::language($language),
        );
        // Says when a motorcycle route was computed for a car.
        $fallback = $answer->meta->modeFallback;
        $warnings = $fallback === null ? [] : [$fallback->message];

        return self::results(array_map(static fn (Route $route): array => [
            'warnings' => $warnings,
            'legs' => array_map(static fn (RouteLeg $leg): array => [
                'distance' => self::distance($leg->distanceMeters),
                'duration' => self::duration($leg->durationSeconds),
                'steps' => array_map(static fn (RouteManeuver $step): array => [
                    'html_instructions' => $step->instruction ?? $step->type,
                    'distance' => ['value' => $step->distanceMeters],
                    'duration' => ['value' => (int) round($step->durationSeconds)],
                    'start_location' => self::latLng($step->location),
                ], $leg->maneuvers),
            ], $route->legs),
            'overview_polyline' => ['geojson' => $route->geometry],
        ], $answer->data->routes), 'routes');
    }

    /**
     * @param  array<CoordinateInput>  $origins
     * @param  array<CoordinateInput>  $destinations
     * @param  string  $mode  `driving`, `walking`, `bicycling` or `motorcycle`.
     * @return Json
     */
    public function distanceMatrix(array $origins, array $destinations, string $mode = 'driving'): array
    {
        $matrix = $this->client->matrix($origins, $destinations, mode: self::mode($mode))->data;
        $rows = [];
        foreach ($matrix->durations as $i => $row) {
            $elements = [];
            foreach ($row as $j => $duration) {
                $distance = $matrix->distances[$i][$j] ?? null;
                $elements[] = Common::known([
                    'status' => $duration === null ? 'ZERO_RESULTS' : 'OK',
                    'duration' => $duration === null ? null : self::duration($duration),
                    'distance' => $distance === null ? null : self::distance($distance),
                ]);
            }
            $rows[] = ['elements' => $elements];
        }

        return ['status' => 'OK', 'rows' => $rows];
    }

    /**
     * Address of a map image, with the public key.
     *
     * @param  CoordinateInput  $center
     * @param  array<CoordinateInput>|null  $markers
     */
    public function staticMapUrl(
        Coordinate|array|string $center,
        int|float|null $zoom = null,
        ?string $size = null,
        ?array $markers = null,
    ): string {
        return $this->client->staticMapUrl($center, zoom: $zoom, size: $size, markers: $markers);
    }

    /**
     * @param  array<Json>  $results
     * @return Json
     */
    private static function results(array $results, string $key = 'results'): array
    {
        return ['status' => $results === [] ? 'ZERO_RESULTS' : 'OK', $key => array_values($results)];
    }

    /** @return Json */
    private static function place(Place $place): array
    {
        return Common::known([
            'place_id' => $place->id,
            'name' => $place->name,
            'vicinity' => $place->address ?? $place->geo->locality?->name,
            'types' => $place->category === null ? [] : [$place->category->slug],
            'geometry' => ['location' => self::latLng($place->location)],
            'opening_hours' => $place->isOpenNow === null ? null : ['open_now' => $place->isOpenNow],
        ]);
    }

    private static function mode(string $mode): TransportMode
    {
        return self::MODES[$mode] ?? throw new InvalidArgumentException(
            "Unknown mode \"{$mode}\": use ".implode(', ', array_keys(self::MODES)).'.',
        );
    }

    /** @return array{lat: float, lng: float} */
    private static function latLng(Coordinate $point): array
    {
        return ['lat' => $point->latitude, 'lng' => $point->longitude];
    }

    /** @return array{value: int|float, text: string} */
    private static function distance(int|float $meters): array
    {
        return ['value' => $meters, 'text' => sprintf('%.1F km', $meters / 1000)];
    }

    /** @return array{value: int, text: string} */
    private static function duration(int|float $seconds): array
    {
        return ['value' => (int) round($seconds), 'text' => round($seconds / 60).' mins'];
    }
}
