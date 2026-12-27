<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Adapters\GoogleMapsAdapter;
use OpenAfricaMaps\Laravel\Data\Data;
use OpenAfricaMaps\Laravel\Exceptions\OamApiException;
use OpenAfricaMaps\Laravel\Facades\Oam;
use OpenAfricaMaps\Laravel\OamClient;
use OpenAfricaMaps\Laravel\OamResponse;
use OpenAfricaMaps\Laravel\Testing\FakeResponse;
use OpenAfricaMaps\Laravel\Testing\OamFake;
use OpenAfricaMaps\Laravel\Testing\RecordedCall;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;

final class FakeTest extends TestCase
{
    /** @return iterable<string, array{string, callable(OamClient): mixed}> */
    public static function calls(): iterable
    {
        foreach ([RequestsTest::queries(), RequestsTest::bodies()] as $cases) {
            foreach ($cases as $name => [$method, $call]) {
                yield $name => [$method, $call];
            }
        }
    }

    /**
     * Also checks that every type reads a real answer of the API.
     *
     * @param  callable(OamClient): mixed  $call
     */
    #[DataProvider('calls')]
    public function test_every_method_has_a_sample(string $name, callable $call): void
    {
        Http::preventStrayRequests();
        $fake = Oam::fake();
        $answer = $call($fake);

        $this->assertInstanceOf(OamResponse::class, $answer);
        $items = $answer->data instanceof Collection ? $answer->data->all() : [$answer->data];
        $this->assertNotEmpty($items);
        $this->assertContainsOnlyInstancesOf(Data::class, $items);
        $this->assertSame('OpenStreetMap', $answer->attribution[0]->source);
        $fake->assertCalledTimes($name, 1);
    }

    public function test_it_replaces_the_client_everywhere(): void
    {
        $fake = Oam::fake(['geocode' => [['name' => 'Badalabougou'], ['name' => 'Bolibana', 'location' => null]]]);

        $this->assertSame($fake, $this->client());
        $this->assertSame(['Badalabougou', 'Bolibana'], Oam::geocode('x')->data->pluck('name')->all());
        $this->assertSame('Badalabougou', $this->app->make(GoogleMapsAdapter::class)->geocode('x')['results'][0]['formatted_address']);
        $this->assertNull(Oam::geocode('x')->data[1]->location);
        $this->assertSame(2, Oam::geocode('x')->meta->count);
    }

    public function test_it_completes_the_answer_given(): void
    {
        Oam::fake([
            'place' => ['name' => 'Pharmacie du Fleuve', 'contact' => ['phone' => '+223 20 00 00 00'], 'isOpenNow' => true],
            'places' => [],
        ]);
        $place = Oam::place('n1')->data;

        $this->assertSame('Pharmacie du Fleuve', $place->name);
        $this->assertSame('+223 20 00 00 00', $place->contact->phone);
        $this->assertTrue($place->isOpenNow);
        $this->assertSame('pharmacie', $place->category?->slug);
        $this->assertTrue(Oam::places()->data->isEmpty());
        $this->assertTrue(Oam::allPlaces()->isEmpty());
    }

    public function test_it_gives_meta_errors_and_computed_answers(): void
    {
        Oam::fake([
            'navigation' => new FakeResponse(meta: ['modeFallback' => ['requested' => 'truck', 'used' => 'driving', 'message' => 'Car']]),
            'directions' => new OamApiException('NO_ROUTE_FOUND', 'No route', 422),
            'geocode' => fn (RecordedCall $call) => [['name' => strtoupper($call->parameters['q'])]],
        ]);

        $this->assertSame('Car', Oam::navigation([12, -8], [13, -8], 'truck')->meta->modeFallback?->message);
        $this->assertSame('SÉGOU', mb_strtoupper(Oam::geocode('ségou')->data[0]->name));
        $this->expectExceptionMessage('No route');
        Oam::directions([12, -8], [13, -8]);
    }

    public function test_it_checks_the_calls(): void
    {
        $fake = Oam::fake();
        $fake->assertNothingCalled();
        Oam::eta([12.6, -8], [12.7, -8], 'motorcycle');

        $fake->assertCalled('eta');
        $fake->assertCalled('eta', fn (RecordedCall $call) => $call->parameters['mode'] === 'motorcycle' && $call->parameters['from'] === '12.6,-8');
        $fake->assertNotCalled('directions');
        $this->assertSame('/routes/eta', $fake->calls()[0]->path);

        $failing = [
            fn () => $fake->assertCalled('directions'),
            fn () => $fake->assertCalled('eta', fn () => false),
            fn () => $fake->assertNotCalled('eta'),
            fn () => $fake->assertNothingCalled(),
        ];
        foreach ($failing as $assertion) {
            $failed = false;
            try {
                $assertion();
            } catch (ExpectationFailedException) {
                $failed = true;
            }
            $this->assertTrue($failed);
        }
    }

    public function test_it_refuses_an_unknown_method(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new OamFake(['geocod' => []]);
    }

    public function test_it_keeps_the_public_settings(): void
    {
        $fake = Oam::fake();

        $this->assertSame('https://maps.example.org/v1/maps/styles/light?key='.self::PUBLIC_KEY, $fake->styleUrl());

        config(['openafricamaps.public_url' => 'https://public.example.org']);
        $this->assertStringStartsWith('https://public.example.org/v1/', Oam::fake()->styleUrl());
    }
}
