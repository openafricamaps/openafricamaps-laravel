<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use Illuminate\Http\Client\Factory;
use OpenAfricaMaps\Laravel\Adapters\GoogleMapsAdapter;
use OpenAfricaMaps\Laravel\Adapters\MapboxAdapter;
use OpenAfricaMaps\Laravel\Data\Data;
use OpenAfricaMaps\Laravel\Enums\TransportMode;
use OpenAfricaMaps\Laravel\Exceptions\OamApiException;
use OpenAfricaMaps\Laravel\OamClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/** Reads a running server that holds Mali: `OAM_URL=http://localhost:3005`. */
#[Group('live')]
final class LiveTest extends TestCase
{
    private const AT = [12.6392, -8.0028];

    private const TO = [12.65, -7.98];

    private static ?OamClient $oam = null;

    protected function setUp(): void
    {
        parent::setUp();
        $url = getenv('OAM_URL');
        if (! is_string($url) || $url === '') {
            $this->markTestSkipped('Set OAM_URL to run the live tests.');
        }
        self::$oam ??= new OamClient(new Factory, $url, getenv('OAM_API_KEY') ?: null, timeout: 30);
    }

    /** @return iterable<string, array{callable(OamClient): mixed}> */
    public static function calls(): iterable
    {
        $line = ['type' => 'LineString', 'coordinates' => [[-8.0028, 12.6392], [-7.98, 12.65]]];
        yield 'geocode' => [fn (OamClient $oam) => $oam->geocode('Badalabougou', 'ml', limit: 2)];
        yield 'geocodeBatch' => [fn (OamClient $oam) => $oam->geocodeBatch([['q' => 'Kayes', 'country' => 'ml', 'at' => self::AT]])];
        yield 'autocomplete' => [fn (OamClient $oam) => $oam->autocomplete('pharma', at: self::AT)];
        yield 'reverse' => [fn (OamClient $oam) => $oam->reverse(self::AT, 'address', 'fr')];
        yield 'reverseBatch' => [fn (OamClient $oam) => $oam->reverseBatch([self::AT, [0, 0]], 'address')];
        yield 'validateAddress' => [fn (OamClient $oam) => $oam->validateAddress('Rue 14, Badalabougou, Bamako', 'ml', self::AT)];
        yield 'encodePlusCode' => [fn (OamClient $oam) => $oam->encodePlusCode(self::AT, self::TO, 11)];
        yield 'decodePlusCode' => [fn (OamClient $oam) => $oam->decodePlusCode('JXQW+MV', self::AT)];
        yield 'search' => [fn (OamClient $oam) => $oam->search('pharmacie', near: self::AT, radiusMeters: 2000)];
        yield 'places' => [fn (OamClient $oam) => $oam->places(near: self::AT, radiusMeters: 1000, bbox: null, limit: 50)];
        yield 'places, box' => [fn (OamClient $oam) => $oam->places(category: 'pharmacie', bbox: [-8.1, 12.55, -7.9, 12.7])];
        yield 'categories' => [fn (OamClient $oam) => $oam->categories()];
        yield 'placesAlongRoute' => [fn (OamClient $oam) => $oam->placesAlongRoute($line, bufferMeters: 300, limit: 5)];
        yield 'aggregatePlaces' => [fn (OamClient $oam) => $oam->aggregatePlaces(self::AT, 1000)];
        yield 'countries' => [fn (OamClient $oam) => $oam->countries()];
        yield 'country' => [fn (OamClient $oam) => $oam->country('ml')];
        yield 'areas' => [fn (OamClient $oam) => $oam->areas('ml', level: 1)];
        yield 'area' => [fn (OamClient $oam) => $oam->area('bamako')];
        yield 'localities' => [fn (OamClient $oam) => $oam->localities('ml', kind: 'QUARTER', limit: 2, geometry: true)];
        yield 'locality' => [fn (OamClient $oam) => $oam->locality($oam->localities('ml', limit: 1)->data->first()->id ?? '', geometry: true)];
        yield 'geofence' => [fn (OamClient $oam) => $oam->geofence([self::AT, ['id' => 'far', 'lat' => 12.9, 'lng' => -8]], [['id' => 'z', 'center' => self::AT, 'radiusMeters' => 500], ['id' => 'b', 'area' => 'bamako']])];
        yield 'timeZone' => [fn (OamClient $oam) => $oam->timeZone(self::AT, new \DateTimeImmutable('2026-12-24T08:00:00Z'), 'fr')];
        yield 'directions' => [fn (OamClient $oam) => $oam->directions(self::AT, self::TO, mode: 'motorcycle', alternatives: true)];
        yield 'directions, with a stop' => [fn (OamClient $oam) => $oam->directions(self::AT, self::TO, via: [[12.645, -7.99]])];
        yield 'navigation' => [fn (OamClient $oam) => $oam->navigation(self::AT, self::TO, 'motorcycle', 'fr', destinationName: 'Point G')];
        yield 'eta' => [fn (OamClient $oam) => $oam->eta(self::AT, self::TO, departAt: new \DateTimeImmutable('2030-01-01T08:00:00Z'))];
        yield 'matrix' => [fn (OamClient $oam) => $oam->matrix([self::AT, self::TO])];
        yield 'mapMatching' => [fn (OamClient $oam) => $oam->mapMatching([self::AT, ['location' => [12.6397, -8.0020], 'accuracyMeters' => 10], [12.64, -8.0010]])];
        yield 'optimize' => [fn (OamClient $oam) => $oam->optimize([self::AT, self::TO, [12.645, -7.99]])];
        yield 'optimize in an order' => [fn (OamClient $oam) => $oam->optimize([self::AT, self::TO, [12.645, -7.99]], before: [[2, 1]])];
        yield 'optimizeFleet' => [fn (OamClient $oam) => $oam->optimizeFleet([['id' => 'moto', 'start' => self::AT, 'capacity' => 2]], [['id' => 'a', 'at' => self::TO, 'demand' => 1], ['id' => 'b', 'at' => [12.645, -7.99], 'demand' => 5]])];
        yield 'nearest' => [fn (OamClient $oam) => $oam->nearest(self::AT, number: 2)];
        yield 'isochrone' => [fn (OamClient $oam) => $oam->isochrone(self::AT, [5])];
        yield 'mapStyles' => [fn (OamClient $oam) => $oam->mapStyles()];
        yield 'mapMetadata' => [fn (OamClient $oam) => $oam->mapMetadata()];
        yield 'offlinePacks' => [fn (OamClient $oam) => $oam->offlinePacks()];
        yield 'capabilities' => [fn (OamClient $oam) => $oam->capabilities()];
        yield 'health' => [fn (OamClient $oam) => $oam->health()];
    }

    /** @param  callable(OamClient): mixed  $call */
    #[DataProvider('calls')]
    public function test_it_reads_the_answer_of(callable $call): void
    {
        $answer = $call(self::$oam);
        $items = $answer->data instanceof Data ? [$answer->data] : $answer->data->all();

        $this->assertNotEmpty($items);
        $this->assertContainsOnlyInstancesOf(Data::class, $items);
        $this->assertNotEmpty($answer->attribution);
    }

    public function test_it_reads_one_place_and_several_pages(): void
    {
        $places = self::$oam->allPlaces(category: 'pharmacie', near: self::AT, pageSize: 5)->take(12)->all();
        $this->assertCount(12, array_unique(array_column($places, 'id')));
        $this->assertSame($places[0]->id, self::$oam->place($places[0]->id)->data->id);
    }

    public function test_it_says_when_a_truck_gets_a_car_route(): void
    {
        $modes = self::$oam->capabilities()->data->modes ?? [];
        $fallback = self::$oam->navigation(self::AT, self::TO, TransportMode::Truck)->meta->modeFallback;

        $this->assertSame(in_array(TransportMode::Truck, $modes, true), $fallback === null);
    }

    public function test_it_describes_an_error(): void
    {
        try {
            self::$oam->place('n1');
            $this->fail('An exception was expected.');
        } catch (OamApiException $e) {
            $this->assertSame('RESOURCE_NOT_FOUND', $e->code);
            $this->assertSame(404, $e->status);
            $this->assertNotNull($e->requestId);
            $this->assertNotNull($e->docs);
        }
    }

    public function test_its_urls_answer(): void
    {
        $urls = [
            'application/json' => self::$oam->styleUrl('light', 'fr'),
            'image/png' => self::$oam->staticMapUrl(self::AT, 13, '300x200', 'light', 'png', markers: ['12.6392,-8.0028,#E63946,A', self::TO], path: [self::AT, self::TO]),
            'text/html' => self::$oam->legalUrl(),
        ];
        foreach ($urls as $type => $url) {
            $response = (new Factory)->get($url);
            $this->assertSame(200, $response->status(), $url);
            $this->assertStringContainsString($type, $response->header('Content-Type'));
        }
    }

    public function test_the_adapters_answer(): void
    {
        $google = new GoogleMapsAdapter(self::$oam);
        $from = ['lat' => 12.6392, 'lng' => -8.0028];
        $this->assertSame('OK', $google->geocode('Badalabougou', 'ml')['status']);
        $this->assertSame('OK', $google->reverseGeocode($from)['status']);
        $this->assertSame('OK', $google->placeAutocomplete('pharma', $from)['status']);
        $this->assertSame('OK', $google->nearbySearch($from, 1000, 'pharmacie')['status']);
        $this->assertSame('OK', $google->directions($from, ['lat' => 12.65, 'lng' => -7.98], language: 'fr-ML')['status']);
        $this->assertSame('OK', $google->distanceMatrix([$from], [self::TO])['rows'][0]['elements'][0]['status']);
        $this->assertSame('Africa/Bamako', $google->timezone($from, 1757000000)['timeZoneId']);

        $mapbox = new MapboxAdapter(self::$oam);
        $points = [[-8.0028, 12.6392], [-7.98, 12.65], [-7.99, 12.645]];
        $this->assertNotEmpty($mapbox->forwardGeocode('Badalabougou', proximity: $points[0])['features']);
        $this->assertCount(1, $mapbox->reverseGeocode($points[0])['features']);
        $this->assertNotEmpty($mapbox->getDirections($points)['routes']);
        $this->assertNotEmpty($mapbox->getDirections(array_slice($points, 0, 2), language: 'fr')['routes'][0]['legs'][0]['steps'][0]['instruction']);
        $this->assertCount(2, $mapbox->getMatrix($points, [0], [1, 2])['durations'][0]);
        $this->assertCount(1, $mapbox->getIsochrone($points[0], [5])['features']);
        $this->assertCount(3, $mapbox->getOptimization($points)['waypoints']);
    }
}
