<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\View;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Component;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\Fields;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Enums\MapTheme;
use OpenAfricaMaps\Laravel\OamClient;

/**
 * `<x-oam-map>`: a MapLibre map with markers, a line and the credits.
 *
 * @phpstan-import-type CoordinateInput from Coordinate
 * @phpstan-import-type MarkerInput from Marker
 */
final class Map extends Component
{
    private const CDN = 'https://unpkg.com/maplibre-gl@5.24.2/dist/';

    private const SCRIPT_INTEGRITY = 'sha384-X6kbdejl82fAIaiA17OIV7LfhWyT6rQvwuUjE6h1+vcrMM+DMjVkzy6lgHDrNksF';

    private const STYLE_INTEGRITY = 'sha384-uTttxo/aOKbdE5RlD/SPzSDoDmNvGlUYPjONi2MN/b7c9HPSvW07OIuyP7uL6jxK';

    public readonly MapTheme $theme;

    public readonly ?string $height;

    /** @var list<Marker> */
    private readonly array $points;

    /** @var list<Coordinate> */
    private readonly array $path;

    private readonly ?Coordinate $middle;

    /**
     * @param  CoordinateInput|null  $center  Around the markers and the line when omitted.
     * @param  iterable<MarkerInput>  $markers
     * @param  Route|array<array-key, mixed>|null  $line  A route, a GeoJSON LineString, or positions.
     * @param  int|string|null  $height  Pixels, or a CSS length such as `60vh`.
     * @param  string  $label  Name of the map for screen readers.
     */
    public function __construct(
        private readonly OamClient $client,
        Coordinate|array|string|null $center = null,
        private readonly int|float|string|null $zoom = null,
        iterable $markers = [],
        Route|array|null $line = null,
        public readonly string $lineColor = Marker::COLOR,
        MapTheme|string $theme = MapTheme::Light,
        private readonly ?string $lang = null,
        int|string|null $height = null,
        public readonly string $label = 'OpenAfricaMaps',
    ) {
        $this->middle = $center === null ? null : Coordinate::from($center);
        $points = [];
        foreach ($markers as $marker) {
            $points[] = Marker::from($marker);
        }
        $this->points = array_values(array_filter($points));
        $this->path = self::path($line);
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
            'style' => $this->client->baseUrl.'/maps/styles/'.$this->theme->value
                .($this->lang === null ? '' : '?'.http_build_query(['lang' => $this->lang])),
            'key' => $this->client->publicKey,
            'center' => $this->middle?->toGeoJson(),
            'zoom' => is_numeric($this->zoom) ? (float) $this->zoom : null,
            'bounds' => $this->bounds(),
            'markers' => array_map(static fn (Marker $marker): array => [
                'at' => $marker->at->toGeoJson(),
                'label' => $marker->label,
                'color' => $marker->color,
            ], $this->points),
            'line' => array_map(static fn (Coordinate $point): array => $point->toGeoJson(), $this->path),
            'lineColor' => $this->lineColor,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public function legalUrl(): string
    {
        return $this->client->legalUrl();
    }

    /** @return array{url: string, integrity: string|null}|null */
    public function script(): ?array
    {
        return self::asset('script', 'maplibre-gl.js', self::SCRIPT_INTEGRITY);
    }

    /** @return array{url: string, integrity: string|null}|null */
    public function stylesheet(): ?array
    {
        return self::asset('style', 'maplibre-gl.css', self::STYLE_INTEGRITY);
    }

    /** Nonce of the Content Security Policy, set with `Vite::useCspNonce()`. */
    public function nonce(): ?string
    {
        return Vite::cspNonce();
    }

    /** @return array{url: string, integrity: string|null}|null */
    private static function asset(string $key, string $file, string $integrity): ?array
    {
        $url = config("openafricamaps.maplibre.{$key}");

        return match (true) {
            $url === false => null,
            is_string($url) && $url !== '' => ['url' => asset($url), 'integrity' => null],
            default => ['url' => self::CDN.$file, 'integrity' => $integrity],
        };
    }

    /**
     * South-west and north-east corners of what is on the map.
     *
     * @return array{array{float, float}, array{float, float}}|null
     */
    private function bounds(): ?array
    {
        $all = [...array_map(static fn (Marker $marker): Coordinate => $marker->at, $this->points), ...$this->path];
        if ($all === []) {
            return null;
        }
        $latitudes = array_map(static fn (Coordinate $point): float => $point->latitude, $all);
        $longitudes = array_map(static fn (Coordinate $point): float => $point->longitude, $all);

        return [[min($longitudes), min($latitudes)], [max($longitudes), max($latitudes)]];
    }

    /**
     * @param  Route|array<array-key, mixed>|null  $line
     * @return list<Coordinate>
     */
    private static function path(Route|array|null $line): array
    {
        if ($line instanceof Route) {
            return $line->points();
        }
        if (isset($line['type'])) {
            return (new Fields(['line' => $line]))->line('line');
        }

        return array_map(
            static fn (mixed $point): Coordinate => Coordinate::from($point instanceof Coordinate || is_string($point) ? $point : (array) $point),
            array_values($line ?? []),
        );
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
