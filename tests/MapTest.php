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
use OpenAfricaMaps\Laravel\Data\IsochroneFeature;
use OpenAfricaMaps\Laravel\Data\Place;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Enums\MarkerIcon;
use OpenAfricaMaps\Laravel\Facades\Oam;
use OpenAfricaMaps\Laravel\OamClient;
use OpenAfricaMaps\Laravel\View\MapScript;
use OpenAfricaMaps\Laravel\View\MarkerImage;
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
                ['at' => [12.61, -8.01], 'label' => 'Stop', 'color' => '#0284c7', 'id' => 'stop'],
                ['latitude' => '12.62', 'longitude' => '-8.02', 'label' => 'Shop'],
                new GeocodeResult([...self::sample('geocode')['data'][0], 'location' => null]),
            ]),
            'route' => new Route(self::sample('directions')['data']['routes'][0]),
        ]);

        $this->assertSame('https://maps.example.org/v1', $settings['url']);
        $this->assertSame('dark', $settings['theme']);
        $this->assertSame('fr', $settings['lang']);
        $this->assertSame(self::PUBLIC_KEY, $settings['key']);
        $place = self::sample('place')['data'];
        $this->assertEquals([
            ['id' => $place['id'], 'point' => [12.6388688, -8.0029031], 'label' => 'Pharmacie Da', 'color' => '#C4502A'],
            ['id' => 'marker-1', 'point' => [12.65, -7.98], 'label' => '', 'color' => '#C4502A'],
            ['id' => 'marker-2', 'point' => [12.6, -8], 'label' => '', 'color' => '#C4502A'],
            ['id' => 'stop', 'point' => [12.61, -8.01], 'label' => 'Stop', 'color' => '#0284c7'],
            ['id' => 'marker-4', 'point' => [12.62, -8.02], 'label' => 'Shop', 'color' => '#C4502A'],
        ], $settings['markers']);
        $this->assertEquals([[
            'id' => 'line-0',
            'points' => ['type' => 'LineString', 'coordinates' => self::sample('directions')['data']['routes'][0]['geometry']['coordinates']],
            'color' => '#C4502A',
            'width' => 6,
        ]], $settings['lines']);
        $this->assertNull($settings['center']);

        $element = $this->element('<x-oam-map height="60vh" class="rounded" id="trip" theme="dark" />');
        $this->assertSame('oam-map oam-map-dark rounded', $element->getAttribute('class'));
        $this->assertSame('trip', $element->getAttribute('id'));
        $this->assertStringStartsWith('height:60vh', $element->getAttribute('style'));
    }

    public function test_it_shows_icons_and_pictures(): void
    {
        $settings = $this->settings('<x-oam-map :markers="$markers" />', ['markers' => [
            ['at' => [12.6, -8], 'icon' => 'shop'],
            ['at' => [12.6, -8], 'icon' => MarkerIcon::Motorcycle],
            ['at' => [12.6, -8], 'icon' => '/logo.png'],
            ['at' => [12.6, -8], 'icon' => new MarkerImage('/logo.png', 60)],
            ['latitude' => 12.6, 'longitude' => -8, 'icon' => ''],
        ]]);
        $this->assertEquals(
            ['shop', 'motorcycle', ['url' => '/logo.png', 'size' => 40], ['url' => '/logo.png', 'size' => 60], null],
            array_map(static fn (array $marker): mixed => $marker['icon'] ?? null, $settings['markers']),
        );
    }

    public function test_it_reads_a_center_and_other_lines(): void
    {
        $line = [[-8.0028, 12.6392], [-7.98, 12.65]];
        $geometry = ['type' => 'LineString', 'coordinates' => $line];
        $settings = $this->settings('<x-oam-map center="12.6392,-8.0028" zoom="14" :line="$line" position="12.64,-8" label="Trip" />', ['line' => $geometry]);
        $this->assertEquals([12.6392, -8.0028], $settings['center']);
        $this->assertEquals([12.64, -8], $settings['position']);
        $this->assertEquals(14, $settings['zoom']);
        $this->assertSame('Trip', $settings['label']);
        $this->assertEquals($geometry, $settings['lines'][0]['points']);

        $settings = $this->settings('<x-oam-map :line="[[12.6392, -8.0028], \'12.65,-7.98\']" line-color="#0284c7" :lines="$lines" />', ['lines' => [
            $geometry,
            ['id' => 'walk', 'points' => [[12.6392, -8.0028], [12.65, -7.98]], 'color' => '#0f766e', 'width' => 3],
            new Route(self::sample('directions')['data']['routes'][0]),
        ]]);
        $this->assertEquals($geometry, $settings['lines'][0]['points']);
        $this->assertSame('#0284c7', $settings['lines'][0]['color']);
        $this->assertSame('line-1', $settings['lines'][1]['id']);
        $this->assertEquals(['id' => 'walk', 'points' => $geometry, 'color' => '#0f766e', 'width' => 3], $settings['lines'][2]);
        $this->assertCount(4, $settings['lines']);

        $settings = $this->settings('<x-oam-map />');
        foreach (['center', 'zoom', 'position', 'lang', 'label'] as $absent) {
            $this->assertNull($settings[$absent]);
        }
        foreach (['markers', 'lines', 'zones'] as $empty) {
            $this->assertSame([], $settings[$empty]);
        }
    }

    public function test_it_shows_zones(): void
    {
        $polygon = ['type' => 'Polygon', 'coordinates' => [[[-8.0, 12.6], [-7.9, 12.6], [-7.9, 12.7], [-8.0, 12.6]]]];
        $isochrone = static fn (?array $geometry): IsochroneFeature => new IsochroneFeature([
            'type' => 'Feature', 'geometry' => $geometry, 'properties' => ['minutes' => 10, 'mode' => 'car', 'reachable' => $geometry !== null],
        ]);
        $settings = $this->settings('<x-oam-map :zones="$zones" />', ['zones' => [
            $isochrone($polygon),
            $isochrone(null),
            $polygon,
            ['geometry' => $polygon, 'color' => '#0f766e', 'opacity' => 0.4, 'id' => 'delivery'],
        ]]);
        $this->assertEquals([
            ['id' => 'zone-0', 'rings' => $polygon, 'color' => '#C4502A', 'opacity' => 0.2],
            ['id' => 'zone-1', 'rings' => $polygon, 'color' => '#C4502A', 'opacity' => 0.2],
            ['id' => 'delivery', 'rings' => $polygon, 'color' => '#0f766e', 'opacity' => 0.4],
        ], $settings['zones']);

        $this->expectExceptionMessage('A zone is a GeoJSON Polygon or MultiPolygon.');
        Blade::render('<x-oam-map :zones="[[\'type\' => \'Point\', \'coordinates\' => [-8, 12]]]" />');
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

    public function test_the_page_has_its_own_address_of_the_server(): void
    {
        config(['openafricamaps.url' => 'http://oam:3000', 'openafricamaps.public_url' => 'https://maps.example.org/']);
        $this->app->forgetInstance(OamClient::class);
        Oam::clearResolvedInstances();
        $this->answer([]);
        Oam::countries();

        $this->assertSame('http://oam:3000/v1/regions/countries', $this->sent()[0]->url());
        $this->assertSame('https://maps.example.org/v1', $this->settings('<x-oam-map />')['url']);
        $html = Blade::render('<x-oam-map />{{ Oam::styleUrl() }} {{ Oam::staticMapUrl([12.6, -8]) }} {{ Oam::pmtilesUrl() }} {{ Oam::offlinePackDownloadUrl("b") }} {{ Oam::offlinePackSearchUrl("b") }} {{ Oam::legalUrl() }}');
        $this->assertStringNotContainsString('oam:3000', $html);
        $this->assertStringContainsString('https://maps.example.org/legal', $html);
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
        $template = '<x-oam-map :markers="$markers" :line="[[12.6, -8], [12.7, -8]]" :lang="$x" :line-color="$x" :label="$x" :id="$x" />';
        $data = ['x' => self::ATTACK, 'markers' => [['at' => [12.6, -8], 'label' => self::ATTACK, 'color' => self::ATTACK]]];
        $settings = $this->settings($template, $data);
        $html = Blade::render($template, $data);

        $this->assertSame(self::ATTACK, $settings['markers'][0]['label']);
        $this->assertSame(self::ATTACK, $settings['markers'][0]['color']);
        $this->assertSame(self::ATTACK, $settings['lines'][0]['color']);
        $this->assertSame(self::ATTACK, $settings['lang']);
        $this->assertSame(self::ATTACK, $settings['label']);
        $this->assertSame('https://maps.example.org/v1', $settings['url']);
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

    public function test_the_script_is_written_once_and_comes_from_the_application(): void
    {
        $html = Blade::render('<x-oam-map /><x-oam-map />');

        $this->assertSame(2, substr_count($html, 'data-oam-map="'));
        $this->assertSame(1, substr_count($html, '<script type="module" src="http://localhost/openafricamaps/map/'.MapScript::version().'"'));
        $this->assertSame(1, substr_count($html, '<script'));
        $this->assertStringNotContainsString('unpkg', $html);
        $this->assertStringNotContainsString('nonce', $html);
    }

    public function test_the_application_serves_the_script(): void
    {
        $script = (string) file_get_contents(MapScript::PATH);
        $address = '/openafricamaps/map/'.MapScript::version();

        $answer = $this->get($address, ['Accept-Encoding' => 'gzip, br'])->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=utf-8')
            ->assertHeader('Content-Encoding', 'gzip')
            ->assertHeader('Vary', 'Accept-Encoding');
        $this->assertStringContainsString('immutable', (string) $answer->headers->get('Cache-Control'));
        $this->assertTrue($script === gzdecode((string) $answer->getContent()));

        $answer = $this->get($address, ['Accept-Encoding' => ''])->assertOk()->assertHeaderMissing('Content-Encoding');
        $this->assertTrue($script === $answer->getContent());

        // A page written before an update: its browser must not keep this one.
        $answer = $this->get('/openafricamaps/map/old')->assertOk();
        $this->assertStringContainsString('no-cache', (string) $answer->headers->get('Cache-Control'));
    }

    public function test_the_package_holds_the_map_and_the_licences(): void
    {
        $this->assertStringContainsString('MapLibre GL JS', (string) file_get_contents(MapScript::PATH, length: 200));
        $this->assertStringContainsString('MapLibre contributors', (string) file_get_contents(dirname(MapScript::PATH).'/THIRD_PARTY_LICENSES.txt'));
    }

    public function test_the_script_can_come_from_elsewhere(): void
    {
        config(['openafricamaps.map_script' => 'vendor/openafricamaps/oam-map.js']);
        $this->assertStringContainsString('src="http://localhost/vendor/openafricamaps/oam-map.js"', Blade::render('<x-oam-map />'));

        config(['openafricamaps.map_script' => false]);
        $this->assertStringNotContainsString('<script', Blade::render('<x-oam-map />'));
    }

    public function test_it_carries_the_nonce_of_the_page(): void
    {
        Vite::useCspNonce('abc123');

        $this->assertSame(2, substr_count(Blade::render('<x-oam-map />'), 'nonce="abc123"'));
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
