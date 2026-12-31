<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\View;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Component;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\FleetTour;
use OpenAfricaMaps\Laravel\Data\MatchedSegment;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Enums\MapTheme;
use OpenAfricaMaps\Laravel\OamClient;

/**
 * `<x-oam-map>`: the `OamMap` of the JavaScript SDK, in a Blade page.
 *
 * @phpstan-import-type CoordinateInput from Coordinate
 * @phpstan-import-type MarkerInput from Marker
 * @phpstan-import-type LineInput from Line
 * @phpstan-import-type ZoneInput from Zone
 */
final class Map extends Component
{
    public readonly MapTheme $theme;

    public readonly ?string $height;

    /** @var list<Marker> */
    private readonly array $points;

    /** @var list<Line> */
    private readonly array $paths;

    /** @var list<Zone> */
    private readonly array $areas;

    private readonly ?Coordinate $middle;

    private readonly ?Coordinate $user;

    /**
     * @param  CoordinateInput|null  $center  Around what is on the map when omitted.
     * @param  int|float|string|null  $zoom  13 by default; without a center, the closest zoom allowed.
     * @param  iterable<MarkerInput>  $markers
     * @param  LineInput|null  $line  One line; `lines` takes several.
     * @param  iterable<LineInput>  $lines
     * @param  iterable<ZoneInput>  $zones
     * @param  CoordinateInput|null  $position  Where the user is, drawn as a dot.
     * @param  int|string|null  $height  Pixels, or a CSS length such as `60vh`.
     * @param  string|null  $label  Name of the map for screen readers: "Carte" in French, else "Map".
     */
    public function __construct(
        private readonly OamClient $client,
        Coordinate|array|string|null $center = null,
        private readonly int|float|string|null $zoom = null,
        iterable $markers = [],
        Line|Route|FleetTour|MatchedSegment|array|null $line = null,
        string $lineColor = Marker::COLOR,
        iterable $lines = [],
        iterable $zones = [],
        Coordinate|array|string|null $position = null,
        MapTheme|string $theme = MapTheme::Light,
        private readonly ?string $lang = null,
        int|string|null $height = null,
        private readonly ?string $label = null,
    ) {
        $this->middle = $center === null ? null : Coordinate::from($center);
        $this->user = $position === null ? null : Coordinate::from($position);
        $points = [];
        foreach ($markers as $marker) {
            $points[] = Marker::from($marker);
        }
        $this->points = array_values(array_filter($points));
        $paths = $line === null ? [] : [Line::from($line, $lineColor)];
        foreach ($lines as $one) {
            $paths[] = Line::from($one, $lineColor);
        }
        $this->paths = $paths;
        $areas = [];
        foreach ($zones as $zone) {
            $areas[] = Zone::from($zone);
        }
        $this->areas = array_values(array_filter($areas));
        $this->theme = $theme instanceof MapTheme ? $theme : MapTheme::from($theme);
        $this->height = self::length($height);
    }

    public function render(): View
    {
        return view('openafricamaps::map');
    }

    /** What the script of the page reads. It holds the public key only. */
    public function settings(): string
    {
        return json_encode([
            'url' => $this->client->publicBaseUrl,
            'key' => $this->client->publicKey,
            'theme' => $this->theme->value,
            'lang' => $this->lang,
            'label' => $this->label,
            'center' => self::pair($this->middle),
            'zoom' => is_numeric($this->zoom) ? (float) $this->zoom : null,
            'markers' => array_map(static fn (Marker $marker, int $index): array => [
                'id' => $marker->id ?? "marker-{$index}",
                'point' => self::pair($marker->at),
                'label' => $marker->label ?? '',
                'color' => $marker->color,
                ...($marker->icon === null ? [] : ['icon' => $marker->icon]),
            ], $this->points, array_keys($this->points)),
            'lines' => array_map(static fn (Line $line, int $index): array => [
                'id' => $line->id ?? "line-{$index}",
                'points' => [
                    'type' => 'LineString',
                    'coordinates' => array_map(static fn (Coordinate $point): array => $point->toGeoJson(), $line->points),
                ],
                'color' => $line->color,
                'width' => $line->width,
            ], $this->paths, array_keys($this->paths)),
            'zones' => array_map(static fn (Zone $zone, int $index): array => [
                'id' => $zone->id ?? "zone-{$index}",
                'rings' => $zone->geometry,
                'color' => $zone->color,
                'opacity' => $zone->opacity,
            ], $this->areas, array_keys($this->areas)),
            'position' => self::pair($this->user),
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /** Address of the script; null when the application loads it itself. */
    public function script(): ?string
    {
        $url = config('openafricamaps.map_script');

        return match (true) {
            $url === false => null,
            is_string($url) && $url !== '' => asset($url),
            default => route('openafricamaps.map-script', ['version' => MapScript::version()]),
        };
    }

    /** Nonce of the Content Security Policy, set with `Vite::useCspNonce()`. */
    public function nonce(): ?string
    {
        return Vite::cspNonce();
    }

    /** @return array{float, float}|null */
    private static function pair(?Coordinate $point): ?array
    {
        return $point === null ? null : [$point->latitude, $point->longitude];
    }

    /** Written in a style attribute: nothing but a length may pass. */
    private static function length(int|string|null $height): ?string
    {
        if ($height === null || $height === '') {
            return null;
        }
        if (preg_match('/^(\d+(?:\.\d+)?)(px|rem|em|vh|svh|dvh|%)?$/D', (string) $height, $match) !== 1) {
            throw new InvalidArgumentException('The height of a map is a number of pixels or a length such as 60vh.');
        }

        return $match[1].($match[2] ?? 'px');
    }
}
