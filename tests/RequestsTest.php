<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use Carbon\CarbonImmutable;
use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\Route;
use OpenAfricaMaps\Laravel\Enums\AvoidFeature;
use OpenAfricaMaps\Laravel\Enums\TransportMode;
use OpenAfricaMaps\Laravel\OamClient;
use PHPUnit\Framework\Attributes\DataProvider;

/** What each method sends, with every option. */
final class RequestsTest extends TestCase
{
    private const AT = [12.6392, -8.0028];

    private const TO = '12.65,-7.98';

    private const POINT = ['latitude' => 12.6392, 'longitude' => -8.0028];

    private const POINT_TO = ['latitude' => 12.65, 'longitude' => -7.98];

    /** @return iterable<string, array{string, callable(OamClient): mixed, string, array<string, string>}> */
    public static function queries(): iterable
    {
        $text = ['q' => 'rue 14', 'country' => 'ml', 'lang' => 'fr', 'at' => '12.6392,-8.0028', 'limit' => '5', 'worldwide' => 'true'];
        $trip = ['from' => '12.6392,-8.0028', 'to' => '12.65,-7.98', 'mode' => 'motorcycle', 'avoid' => 'tolls,unpaved'];
        $avoid = [AvoidFeature::Tolls, 'unpaved'];
        $time = CarbonImmutable::parse('2026-12-24T09:00:00+01:00');
        $iso = '2026-12-24T08:00:00.000Z';

        yield 'geocode' => ['geocode', fn (OamClient $oam) => $oam->geocode('rue 14', 'ml', 'fr', self::AT, 5, true), '/places/geocode', $text];
        yield 'autocomplete' => ['autocomplete', fn (OamClient $oam) => $oam->autocomplete('rue 14', 'ml', 'fr', self::AT, 5, true), '/places/autocomplete', $text];
        yield 'reverse' => ['reverse', fn (OamClient $oam) => $oam->reverse(self::AT, detail: 'address', lang: 'fr'), '/places/geocode/reverse', ['at' => '12.6392,-8.0028', 'detail' => 'address', 'language' => 'fr']];
        yield 'validateAddress' => ['validateAddress', fn (OamClient $oam) => $oam->validateAddress('Rue 14, Bamako', 'ml', self::AT), '/places/address-validation', ['address' => 'Rue 14, Bamako', 'country' => 'ml', 'near' => '12.6392,-8.0028']];
        yield 'encodePlusCode' => ['encodePlusCode', fn (OamClient $oam) => $oam->encodePlusCode(self::AT, near: self::TO, length: 11), '/places/plus-codes', ['at' => '12.6392,-8.0028', 'near' => '12.65,-7.98', 'length' => '11']];
        yield 'decodePlusCode' => ['decodePlusCode', fn (OamClient $oam) => $oam->decodePlusCode('JXQW+MV', self::AT), '/places/plus-codes', ['code' => 'JXQW+MV', 'near' => '12.6392,-8.0028']];
        yield 'search' => ['search', fn (OamClient $oam) => $oam->search('pharmacie', 'ml', self::AT, 500, 5, false), '/places/search', ['q' => 'pharmacie', 'country' => 'ml', 'near' => '12.6392,-8.0028', 'radius' => '500', 'limit' => '5', 'worldwide' => 'false']];
        yield 'places' => ['places', fn (OamClient $oam) => $oam->places('ml', 'a1', 'l1', 'x', 'pharmacie', 'custom', self::AT, 500, [-8.1, 12.55, -7.9, 12.7], true, 5, 'c'), '/places', [
            'country' => 'ml', 'area' => 'a1', 'locality' => 'l1', 'q' => 'x', 'category' => 'pharmacie', 'source' => 'custom',
            'near' => '12.6392,-8.0028', 'radius' => '500', 'bbox' => '-8.1,12.55,-7.9,12.7', 'openNow' => 'true', 'limit' => '5', 'cursor' => 'c',
        ]];
        yield 'place' => ['place', fn (OamClient $oam) => $oam->place('n1/é'), '/places/n1%2F%C3%A9', []];
        yield 'categories' => ['categories', fn (OamClient $oam) => $oam->categories(), '/places/categories', []];
        yield 'countries' => ['countries', fn (OamClient $oam) => $oam->countries(), '/regions/countries', []];
        yield 'country' => ['country', fn (OamClient $oam) => $oam->country('ml'), '/regions/countries/ml', []];
        yield 'areas' => ['areas', fn (OamClient $oam) => $oam->areas('ml', 2, 'a1', 'x', 5), '/regions/countries/ml/areas', ['level' => '2', 'parent' => 'a1', 'q' => 'x', 'limit' => '5']];
        yield 'area' => ['area', fn (OamClient $oam) => $oam->area('bamako'), '/regions/areas/bamako', []];
        yield 'localities' => ['localities', fn (OamClient $oam) => $oam->localities('ml', 'x', 'QUARTER', 'a1', 5, true), '/regions/localities', ['country' => 'ml', 'q' => 'x', 'kind' => 'QUARTER', 'area' => 'a1', 'limit' => '5', 'geometry' => 'true']];
        yield 'locality' => ['locality', fn (OamClient $oam) => $oam->locality('l 1', true), '/regions/localities/l%201', ['geometry' => 'true']];
        yield 'timeZone' => ['timeZone', fn (OamClient $oam) => $oam->timeZone(self::AT, $time, 'fr'), '/regions/timezone', ['at' => '12.6392,-8.0028', 'time' => $iso, 'language' => 'fr']];
        yield 'directions' => ['directions', fn (OamClient $oam) => $oam->directions(self::AT, self::TO, mode: TransportMode::Motorcycle, alternatives: true, avoid: $avoid, departureTime: $time), '/routes/directions', [...$trip, 'alternatives' => 'true', 'departure_time' => $iso]];
        yield 'navigation' => ['navigation', fn (OamClient $oam) => $oam->navigation(self::AT, self::TO, 'motorcycle', 'fr', $avoid, '2026-12-24T08:00:00Z', 'Point G'), '/routes/navigation', [...$trip, 'language' => 'fr', 'departure_time' => '2026-12-24T08:00:00Z', 'destination_name' => 'Point G']];
        yield 'eta' => ['eta', fn (OamClient $oam) => $oam->eta(self::AT, self::TO, TransportMode::Motorcycle, $time, $avoid), '/routes/eta', [...$trip, 'depart_at' => $iso]];
        yield 'matrix' => ['matrix', fn (OamClient $oam) => $oam->matrix([self::AT, self::TO], [new Coordinate(12.6, -8)], 'driving'), '/routes/matrix', ['origins' => '12.6392,-8.0028;12.65,-7.98', 'destinations' => '12.6,-8', 'mode' => 'driving']];
        yield 'nearest' => ['nearest', fn (OamClient $oam) => $oam->nearest(self::AT, 'driving', 2), '/routes/nearest', ['at' => '12.6392,-8.0028', 'mode' => 'driving', 'number' => '2']];
        yield 'isochrone' => ['isochrone', fn (OamClient $oam) => $oam->isochrone(self::AT, [5, 10], TransportMode::Walking), '/routes/isochrone', ['center' => '12.6392,-8.0028', 'contours' => '5,10', 'mode' => 'walking']];
        yield 'mapStyles' => ['mapStyles', fn (OamClient $oam) => $oam->mapStyles(), '/maps/styles', []];
        yield 'mapMetadata' => ['mapMetadata', fn (OamClient $oam) => $oam->mapMetadata(), '/maps/metadata', []];
        yield 'offlinePacks' => ['offlinePacks', fn (OamClient $oam) => $oam->offlinePacks(), '/maps/offline/packs', []];
        yield 'capabilities' => ['capabilities', fn (OamClient $oam) => $oam->capabilities(), '/capabilities', []];
        yield 'health' => ['health', fn (OamClient $oam) => $oam->health(), '/health', []];
    }

    /**
     * @param  callable(OamClient): mixed  $call
     * @param  array<string, string>  $query
     */
    #[DataProvider('queries')]
    public function test_it_gets(string $name, callable $call, string $path, array $query): void
    {
        $this->answer(self::sample($name)['data']);
        $call($this->client());

        $request = $this->sent()[0];
        [$url, $sent] = [...explode('?', $request->url(), 2), ''];
        parse_str($sent, $read);
        $this->assertSame('GET', $request->method());
        $this->assertSame("https://maps.example.org/v1{$path}", $url);
        $this->assertEquals($query, $read);
        $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.self::SERVER_KEY));
    }

    /** @return iterable<string, array{string, callable(OamClient): mixed, string, array<string, mixed>}> */
    public static function bodies(): iterable
    {
        $line = ['type' => 'LineString', 'coordinates' => [[-8.0028, 12.6392], [-7.98, 12.65]]];
        $polygon = ['type' => 'Polygon', 'coordinates' => [[[-8, 12], [-7, 12], [-7, 13], [-8, 12]]]];
        $time = CarbonImmutable::parse('2026-12-24T08:00:00Z');
        $iso = '2026-12-24T08:00:00.000Z';

        yield 'geocodeBatch' => ['geocodeBatch', fn (OamClient $oam) => $oam->geocodeBatch([['q' => 'Kayes', 'at' => self::AT, 'limit' => 1], ['q' => 'Mopti']]), '/places/geocode/batch', [
            'items' => [['q' => 'Kayes', 'at' => self::POINT, 'limit' => 1], ['q' => 'Mopti']],
        ]];
        yield 'reverseBatch' => ['reverseBatch', fn (OamClient $oam) => $oam->reverseBatch([self::AT, self::TO], detail: 'address'), '/places/geocode/reverse/batch', [
            'points' => [[...self::POINT, 'detail' => 'address'], [...self::POINT_TO, 'detail' => 'address']],
        ]];
        yield 'placesAlongRoute' => ['placesAlongRoute', fn (OamClient $oam) => $oam->placesAlongRoute($line, null, 300, 'pharmacie', 'x', true, 5), '/places/along-route', [
            'route' => $line, 'bufferMeters' => 300, 'category' => 'pharmacie', 'q' => 'x', 'openNow' => true, 'limit' => 5,
        ]];
        yield 'placesAlongRoute, coordinates' => ['placesAlongRoute', fn (OamClient $oam) => $oam->placesAlongRoute(coordinates: [[-8.0028, 12.6392], new Coordinate(12.65, -7.98)]), '/places/along-route', ['route' => $line]];
        yield 'placesAlongRoute, route found' => ['placesAlongRoute', fn (OamClient $oam) => $oam->placesAlongRoute(new Route(['distanceMeters' => 1, 'durationSeconds' => 1, 'geometry' => $line])), '/places/along-route', ['route' => $line]];
        yield 'aggregatePlaces, center' => ['aggregatePlaces', fn (OamClient $oam) => $oam->aggregatePlaces(self::AT, 500, categories: ['pharmacie']), '/places/aggregate', [
            'center' => self::POINT, 'radiusMeters' => 500, 'categories' => ['pharmacie'],
        ]];
        yield 'aggregatePlaces, polygon' => ['aggregatePlaces', fn (OamClient $oam) => $oam->aggregatePlaces(polygon: $polygon), '/places/aggregate', ['polygon' => $polygon]];
        yield 'geofence' => ['geofence', fn (OamClient $oam) => $oam->geofence(
            [['id' => 'moto-1', ...self::POINT], self::TO],
            [['id' => 'z', 'center' => self::AT, 'radiusMeters' => 500], ['id' => 'b', 'area' => 'bamako'], ['id' => 'p', 'polygon' => $polygon]],
        ), '/regions/geofence', [
            'points' => [['id' => 'moto-1', ...self::POINT], self::POINT_TO],
            'zones' => [['id' => 'z', 'center' => self::POINT, 'radiusMeters' => 500], ['id' => 'b', 'area' => 'bamako'], ['id' => 'p', 'polygon' => $polygon]],
        ]];
        yield 'directions, with stops' => ['directions', fn (OamClient $oam) => $oam->directions(self::AT, self::TO, [[12.64, -7.99]], 'driving', false, [AvoidFeature::Ferries], $time), '/routes/directions', [
            'waypoints' => [self::POINT, ['latitude' => 12.64, 'longitude' => -7.99], self::POINT_TO],
            'mode' => 'driving', 'alternatives' => false, 'avoid' => ['ferries'], 'departure_time' => $iso,
        ]];
        yield 'mapMatching' => ['mapMatching', fn (OamClient $oam) => $oam->mapMatching([
            self::AT, ['location' => self::TO, 'timestamp' => $time, 'accuracyMeters' => 8], ['location' => self::AT, 'timestamp' => 1757000000],
        ], TransportMode::Driving), '/routes/map-matching', [
            'mode' => 'driving',
            'path' => [self::POINT, [...self::POINT_TO, 'timestamp' => $time->getTimestamp(), 'accuracyMeters' => 8], [...self::POINT, 'timestamp' => 1757000000]],
        ]];
        yield 'optimize' => ['optimize', fn (OamClient $oam) => $oam->optimize([self::AT, self::TO], 'driving', false, 'first', 'last', [[0, 1]]), '/routes/optimize', [
            'waypoints' => [self::POINT, self::POINT_TO], 'mode' => 'driving', 'roundtrip' => false, 'source' => 'first', 'destination' => 'last', 'before' => [[0, 1]],
        ]];
        yield 'optimizeFleet' => ['optimizeFleet', fn (OamClient $oam) => $oam->optimizeFleet(
            [['id' => 'moto', 'start' => self::AT, 'end' => self::TO, 'capacity' => 20, 'availableFrom' => $time], ['id' => 'car', 'start' => self::AT, 'openEnd' => true]],
            [['id' => 'a', 'at' => self::TO, 'demand' => 2, 'serviceSeconds' => 60, 'notAfter' => $time]],
            TransportMode::Motorcycle, $time, true, false,
        ), '/routes/optimize/fleet', [
            'vehicles' => [
                ['id' => 'moto', 'start' => self::POINT, 'end' => self::POINT_TO, 'capacity' => 20, 'availableFrom' => $iso],
                ['id' => 'car', 'start' => self::POINT, 'openEnd' => true],
            ],
            'stops' => [['id' => 'a', 'demand' => 2, 'serviceSeconds' => 60, 'notAfter' => $iso, ...self::POINT_TO]],
            'mode' => 'motorcycle', 'departureTime' => $iso, 'balance' => true, 'geometry' => false,
        ]];
    }

    /**
     * @param  callable(OamClient): mixed  $call
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('bodies')]
    public function test_it_posts(string $name, callable $call, string $path, array $body): void
    {
        $this->answer(self::sample($name)['data']);
        $call($this->client());

        $request = $this->sent()[0];
        $this->assertSame('POST', $request->method());
        $this->assertSame("https://maps.example.org/v1{$path}", $request->url());
        $this->assertEquals($body, json_decode($request->body(), true));
        $this->assertTrue($request->hasHeader('Content-Type', 'application/json'));
        $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.self::SERVER_KEY));
    }

    public function test_every_call_is_covered_here(): void
    {
        $samples = json_decode((string) file_get_contents(__DIR__.'/../src/Testing/samples.json'), true);
        $covered = array_column([...array_values(iterator_to_array(self::queries())), ...array_values(iterator_to_array(self::bodies()))], 0);

        $this->assertSame([], array_values(array_diff(array_keys($samples), $covered)));
    }

    public function test_it_refuses_a_zone_or_a_route_given_twice_or_not_at_all(): void
    {
        $calls = [
            fn () => $this->client()->aggregatePlaces(),
            fn () => $this->client()->aggregatePlaces(center: self::AT, polygon: ['type' => 'Polygon']),
            fn () => $this->client()->placesAlongRoute(),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('An exception was expected.');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringStartsWith('Give either', $e->getMessage());
            }
        }
    }
}
