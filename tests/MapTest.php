<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Data\GeocodeResult;
use OpenAfricaMaps\Laravel\Data\Place;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Facades\Oam;
use OpenAfricaMaps\Laravel\OamClient;
use PHPUnit\Framework\Attributes\DataProvider;

final class MapTest extends TestCase
{
    private const ATTACK = '"><script>alert(1)</script>\'&quot;,&quot;style&quot;:&quot;https://evil.example';

    public function test_it_shows_places_and_a_route(): void
    {
        $settings = $this->settings('<x-oam-map :markers="$markers" :line="$route" theme="dark" lang="fr" height="60vh" class="rounded" id="trip" />', [
            'markers' => collect([
                new Place(self::sample('place')['data']),
                [12.65, -7.98],
                '12.6,-8',
                ['at' => [12.61, -8.01], 'label' => 'Stop', 'color' => '#0284c7'],
                ['latitude' => '12.62', 'longitude' => '-8.02', 'label' => 'Shop'],
                new GeocodeResult([...self::sample('geocode')['data'][0], 'location' => null]),
            ]),
            'route' => new Route(self::sample('directions')['data']['routes'][0]),
        ]);

        $this->assertSame('https://maps.example.org/v1/maps/styles/dark?lang=fr', $settings['style']);
        $this->assertSame(self::PUBLIC_KEY, $settings['key']);
        $this->assertEquals([
            ['at' => [-8.0029031, 12.6388688], 'label' => 'Pharmacie Da', 'color' => '#C4502A'],
            ['at' => [-7.98, 12.65], 'label' => null, 'color' => '#C4502A'],
            ['at' => [-8, 12.6], 'label' => null, 'color' => '#C4502A'],
            ['at' => [-8.01, 12.61], 'label' => 'Stop', 'color' => '#0284c7'],
            ['at' => [-8.02, 12.62], 'label' => 'Shop', 'color' => '#C4502A'],
        ], $settings['markers']);
        $this->assertEquals(self::sample('directions')['data']['routes'][0]['geometry']['coordinates'], $settings['line']);
        $this->assertEquals([-8.02, 12.6], $settings['bounds'][0]);
        $this->assertNull($settings['center']);

        $element = $this->element('<x-oam-map height="60vh" class="rounded" id="trip" theme="dark" />');
        $this->assertSame('oam-map oam-map-dark rounded', $element->getAttribute('class'));
        $this->assertSame('trip', $element->getAttribute('id'));
        $this->assertStringStartsWith('height:60vh', $element->getAttribute('style'));
    }

    public function test_it_reads_a_center_and_other_lines(): void
    {
        $line = [[-8.0028, 12.6392], [-7.98, 12.65]];
        $settings = $this->settings('<x-oam-map center="12.6392,-8.0028" zoom="14" :line="$line" />', ['line' => ['type' => 'LineString', 'coordinates' => $line]]);
        $this->assertEquals([-8.0028, 12.6392], $settings['center']);
        $this->assertEquals(14, $settings['zoom']);
        $this->assertEquals($line, $settings['line']);

        $settings = $this->settings('<x-oam-map :line="[[12.6392, -8.0028], \'12.65,-7.98\']" />');
        $this->assertEquals($line, $settings['line']);

        $settings = $this->settings('<x-oam-map />');
        $this->assertNull($settings['bounds']);
        $this->assertSame([], $settings['markers']);
    }

    public function test_the_credits_are_in_the_page_without_any_script(): void
    {
        foreach (['light', 'dark', 'white', 'grayscale', 'black'] as $theme) {
            $credits = $this->find('<x-oam-map :theme="$theme" />', '//*[@data-oam-map]/*[@class="oam-map-credits"]', ['theme' => $theme]);
            $this->assertStringContainsString('© OpenStreetMap contributors', $credits->textContent);
            $this->assertStringContainsString('OCHA COD-AB', $credits->textContent);
            $links = $credits->getElementsByTagName('a');
            $this->assertSame('https://www.openstreetmap.org/copyright', $links->item(0)?->getAttribute('href'));
            $this->assertSame('https://maps.example.org/legal', $links->item(1)?->getAttribute('href'));
        }
    }

    public function test_the_server_key_never_reaches_the_page(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-oam-map :markers="[[12.6, -8]]" />
            <img src="{{ Oam::staticMapUrl([12.6, -8]) }}">
            <a href="{{ Oam::offlinePackDownloadUrl('bamako') }}">{{ Oam::styleUrl() }} {{ Oam::pmtilesUrl() }} {{ Oam::offlinePackSearchUrl('b') }} {{ Oam::legalUrl() }}</a>
            {{ json_encode($oam) }} @json($oam)
            BLADE, ['oam' => $this->client()]);

        $this->assertStringContainsString(self::PUBLIC_KEY, $html);
        $this->assertStringNotContainsString(self::SERVER_KEY, $html);

        config(['openafricamaps.public_key' => null]);
        $this->app->forgetInstance(OamClient::class);
        $this->app->forgetInstance('blade.compiler');
        Oam::clearResolvedInstances();
        $this->assertNull($this->settings('<x-oam-map />')['key']);
        $this->assertStringNotContainsString(self::SERVER_KEY, Blade::render('<x-oam-map />{{ Oam::styleUrl() }}'));
    }

    /** @return iterable<string, array{bool}> */
    public static function encodings(): iterable
    {
        yield 'as usual' => [false];
        yield 'without double encoding' => [true];
    }

    #[DataProvider('encodings')]
    public function test_everything_written_is_escaped(bool $withoutDoubleEncoding): void
    {
        if ($withoutDoubleEncoding) {
            Blade::withoutDoubleEncoding();
        }
        $template = '<x-oam-map :markers="$markers" :lang="$x" :line-color="$x" :label="$x" :id="$x" />';
        $data = ['x' => self::ATTACK, 'markers' => [['at' => [12.6, -8], 'label' => self::ATTACK, 'color' => self::ATTACK]]];
        $settings = $this->settings($template, $data);
        $html = Blade::render($template, $data);

        $this->assertSame(self::ATTACK, $settings['markers'][0]['label']);
        $this->assertSame(self::ATTACK, $settings['markers'][0]['color']);
        $this->assertSame(self::ATTACK, $settings['lineColor']);
        $this->assertStringStartsWith('https://maps.example.org/v1/maps/styles/light?lang=%22%3E%3Cscript', $settings['style']);
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('alert(1)</script>', $html);
    }

    public function test_it_accepts_a_label_that_is_not_utf8(): void
    {
        $settings = $this->settings('<x-oam-map :markers="$markers" />', ['markers' => [['at' => [12.6, -8], 'label' => "caf\xE9"]]]);

        $this->assertSame("caf\u{FFFD}", $settings['markers'][0]['label']);
    }

    public function test_it_refuses_a_height_that_is_not_a_length(): void
    {
        $this->assertStringStartsWith('height:300px', $this->element('<x-oam-map :height="300" />')->getAttribute('style'));

        try {
            Blade::render('<x-oam-map height="1px;background:url(https://evil.example)" />');
            $this->fail('An exception was expected.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious() ?? $e);
        }
    }

    public function test_the_scripts_are_written_once_and_pinned(): void
    {
        $html = Blade::render('<x-oam-map /><x-oam-map />');

        $this->assertSame(2, substr_count($html, 'data-oam-map="'));
        $this->assertSame(1, substr_count($html, 'https://unpkg.com/maplibre-gl@5.24.2/dist/maplibre-gl.js"'));
        $this->assertSame(1, substr_count($html, 'https://unpkg.com/maplibre-gl@5.24.2/dist/maplibre-gl.css"'));
        $this->assertSame(1, substr_count($html, 'window.OamMaps = {'));
        $this->assertSame(2, substr_count($html, 'integrity="sha384-'));
        $this->assertStringNotContainsString('nonce', $html);
    }

    public function test_maplibre_can_be_self_hosted_or_bundled(): void
    {
        config(['openafricamaps.maplibre' => ['script' => 'vendor/maplibre/maplibre-gl.js', 'style' => 'https://cdn.example.org/m.css']]);
        $html = Blade::render('<x-oam-map />');
        $this->assertStringContainsString('src="http://localhost/vendor/maplibre/maplibre-gl.js"', $html);
        $this->assertStringContainsString('href="https://cdn.example.org/m.css"', $html);
        $this->assertStringNotContainsString('unpkg.com', $html);
        $this->assertStringNotContainsString('integrity', $html);

        config(['openafricamaps.maplibre' => ['script' => false, 'style' => false]]);
        $html = Blade::render('<x-oam-map />');
        $this->assertStringNotContainsString('<link', $html);
        $this->assertStringNotContainsString(' src=', $html);
    }

    public function test_it_carries_the_nonce_of_the_page(): void
    {
        Vite::useCspNonce('abc123');

        $this->assertSame(3, substr_count(Blade::render('<x-oam-map />'), 'nonce="abc123"'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function settings(string $template, array $data = []): array
    {
        return json_decode($this->element($template, $data)->getAttribute('data-oam-map'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @param  array<string, mixed>  $data */
    private function element(string $template, array $data = []): DOMElement
    {
        return $this->find($template, '//*[@data-oam-map]', $data);
    }

    /** @param  array<string, mixed>  $data */
    private function find(string $template, string $path, array $data = []): DOMElement
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8"?>'.Blade::render($template, $data));
        $found = (new DOMXPath($document))->query($path)->item(0);
        $this->assertInstanceOf(DOMElement::class, $found);

        return $found;
    }
}
