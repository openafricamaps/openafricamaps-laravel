<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Data\Place;
use OpenAfricaMaps\Laravel\Enums\TransportMode;
use OpenAfricaMaps\Laravel\Exceptions\OamApiException;
use OpenAfricaMaps\Laravel\Exceptions\OamConnectionException;
use OpenAfricaMaps\Laravel\Exceptions\OamException;
use OpenAfricaMaps\Laravel\OamClient;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClientTest extends TestCase
{
    private const AT = [12.6392, -8.0028];

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
    }

    // ── Answers ───────────────────────────────────────────────────────────────

    public function test_it_gives_typed_places_and_the_raw_answer(): void
    {
        $sample = self::sample('places')['data'][0];
        $this->answer([[...$sample, 'newField' => 'kept']], ['count' => 1, 'nextCursor' => 'abc']);

        $answer = $this->client()->places(category: 'pharmacie');

        $this->assertInstanceOf(Collection::class, $answer->data);
        $place = $answer->data[0];
        $this->assertInstanceOf(Place::class, $place);
        $this->assertSame('Pharmacie Da', $place->name);
        $this->assertSame('12.6388688,-8.0029031', (string) $place->location);
        $this->assertSame('pharmacie', $place->category?->slug);
        $this->assertSame('Bolibana', $place->geo->locality?->name);
        $this->assertInstanceOf(CarbonImmutable::class, $place->updatedAt);
        $this->assertSame('kept', $place->raw['newField']);
        $this->assertSame('abc', $answer->meta->nextCursor);
        $this->assertSame('req_1', $answer->requestId);
        $this->assertSame(['data', 'meta', 'attribution', 'requestId'], array_keys($answer->toArray()));
        $this->assertSame($answer->raw, json_decode((string) json_encode($answer), true));
    }

    public function test_it_says_when_a_car_route_replaces_the_mode_asked(): void
    {
        $this->answer(self::sample('navigation')['data'], [
            'modeFallback' => ['requested' => 'truck', 'used' => 'driving', 'message' => 'Computed for a car.'],
        ]);

        $answer = $this->client()->navigation(self::AT, [12.65, -7.98], mode: TransportMode::Truck);

        $this->assertSame(TransportMode::Truck, $answer->meta->modeFallback?->requested);
        $this->assertSame(TransportMode::Driving, $answer->meta->modeFallback->used);
        $this->assertSame('Computed for a car.', $answer->meta->modeFallback->message);
        $route = $answer->data->routes[0];
        $this->assertEqualsWithDelta(12.639193, $route->points()[0]->latitude, 1e-9);
        $this->assertNotNull($route->legs[0]->maneuvers[0]->instruction);
    }

    public function test_it_accepts_what_a_newer_server_may_add(): void
    {
        $this->answer(['version' => 'v2', 'features' => ['places' => true, 'metro' => true], 'modes' => ['driving', 'boat']]);

        $capabilities = $this->client()->capabilities()->data;

        $this->assertSame([TransportMode::Driving], $capabilities->modes);
        $this->assertTrue($capabilities->supports('metro'));
        $this->assertFalse($capabilities->supports('trafficFlow'));
    }

    public function test_it_refuses_an_answer_without_a_needed_field(): void
    {
        $this->answer([['name' => 'No id']]);

        $error = $this->failure(fn () => $this->client()->places());

        $this->assertSame('INVALID_RESPONSE', $error->code);
        $this->assertStringContainsString('"id"', $error->getMessage());
    }

    public function test_it_walks_all_the_pages_and_no_more_than_needed(): void
    {
        $sample = self::sample('places')['data'][0];
        Http::fake(function (Request $request) use ($sample) {
            $page = ['' => 1, 'two' => 2, 'three' => 3][$request->data()['cursor'] ?? ''];

            return Http::response([
                'data' => [[...$sample, 'id' => "n{$page}a"], [...$sample, 'id' => "n{$page}b"]],
                'meta' => ['nextCursor' => [1 => 'two', 2 => 'three', 3 => null][$page]],
            ]);
        });

        $places = $this->client()->allPlaces(category: 'pharmacie', near: self::AT, pageSize: 2);
        Http::assertNothingSent();

        $this->assertSame(['n1a', 'n1b', 'n2a'], $places->take(3)->pluck('id')->all());
        Http::assertSentCount(2);

        $this->assertSame(['n1a', 'n1b', 'n2a', 'n2b', 'n3a', 'n3b'], $places->map(fn (Place $place) => $place->id)->all());
        $this->assertStringContainsString('category=pharmacie', $this->sent()[4]->url());
        $this->assertStringContainsString('limit=2&cursor=three', $this->sent()[4]->url());
    }

    public function test_it_stops_when_the_server_repeats_a_cursor(): void
    {
        $this->answer(self::sample('places')['data'], ['nextCursor' => 'same']);

        $this->assertCount(2, $this->client()->allPlaces()->all());
    }

    // ── Errors and retries ────────────────────────────────────────────────────

    public function test_it_describes_a_refused_request(): void
    {
        Http::fake(['*' => Http::response(['error' => [
            'code' => 'INVALID_COORDINATES', 'message' => 'Bad position', 'field' => 'at',
            'docs' => 'https://docs.example.org#invalid_coordinates', 'requestId' => 'req_9',
        ]], 400)]);

        $error = $this->failure(fn () => $this->client()->reverse(self::AT));

        $this->assertSame('INVALID_COORDINATES', $error->code);
        $this->assertSame('Bad position', $error->getMessage());
        $this->assertSame(400, $error->status);
        $this->assertSame('at', $error->field);
        $this->assertSame('req_9', $error->requestId);
        $this->assertSame('https://docs.example.org#invalid_coordinates', $error->docs);
        $this->assertSame(['oam_code' => 'INVALID_COORDINATES', 'oam_status' => 400, 'oam_field' => 'at', 'oam_request_id' => 'req_9'], $error->context());
        Http::assertSentCount(1);
    }

    /** @return iterable<string, array{string|array<string, mixed>}> */
    public static function otherErrors(): iterable
    {
        yield 'page of a proxy' => ['<html>Bad gateway</html>'];
        yield 'administration' => [['statusCode' => 502, 'message' => 'x', 'error' => 'Bad Gateway']];
        yield 'empty' => [''];
    }

    /** @param  string|array<string, mixed>  $body */
    #[DataProvider('otherErrors')]
    public function test_it_names_an_error_without_a_code_after_its_status(string|array $body): void
    {
        Http::fake(['*' => Http::response($body, 502)]);

        $error = $this->failure(fn () => $this->client()->health());

        $this->assertSame('HTTP_502', $error->code);
        $this->assertSame('Request failed with HTTP 502', $error->getMessage());
    }

    public function test_it_retries_429_and_503(): void
    {
        Http::fakeSequence()
            ->push(['error' => ['code' => 'RATE_LIMIT_EXCEEDED']], 429, ['Retry-After' => '3'])
            ->push(['error' => ['code' => 'BUSY']], 503)
            ->push(['data' => self::sample('health')['data']]);

        $this->assertSame('ok', $this->client()->health()->data->status);
        Sleep::assertSequence([Sleep::for(3000)->milliseconds(), Sleep::for(400)->milliseconds()]);
    }

    public function test_it_never_waits_more_than_ten_seconds(): void
    {
        Http::fakeSequence()
            ->push('', 503, ['Retry-After' => '3600'])
            ->push('', 503, ['Retry-After' => 'Wed, 21 Oct 2026 07:28:00 GMT'])
            ->push(['data' => self::sample('health')['data']]);

        $this->client()->health();
        Sleep::assertSequence([Sleep::for(10_000)->milliseconds(), Sleep::for(400)->milliseconds()]);
    }

    public function test_it_gives_up_after_the_retries(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'ROUTING_ENGINE_UNAVAILABLE', 'message' => 'x']], 503)]);

        $this->assertSame('ROUTING_ENGINE_UNAVAILABLE', $this->failure(fn () => $this->client()->health())->code);
        Http::assertSentCount(3);

        config(['openafricamaps.max_retries' => 0]);
        $this->app->forgetInstance(OamClient::class);
        $this->failure(fn () => $this->client()->health());
        Http::assertSentCount(4);
    }

    public function test_it_says_when_the_server_cannot_be_reached(): void
    {
        // A port on which nothing listens.
        $client = new OamClient(new Factory, 'http://127.0.0.1:9', self::SERVER_KEY, timeout: 2);

        try {
            $client->health();
            $this->fail('An exception was expected.');
        } catch (OamException $e) {
            $this->assertInstanceOf(OamConnectionException::class, $e);
            $this->assertStringContainsString('http://127.0.0.1:9/v1', $e->getMessage());
            $this->assertStringNotContainsString(self::SERVER_KEY, (string) $e);
        }
    }

    public function test_it_refuses_the_answer_of_another_site(): void
    {
        Http::fake(['*' => Http::response('<html>Welcome</html>')]);

        $this->assertSame('INVALID_RESPONSE', $this->failure(fn () => $this->client()->health())->code);
    }

    // ── Settings ──────────────────────────────────────────────────────────────

    /** @return iterable<string, array{string, string}> */
    public static function urls(): iterable
    {
        yield 'without /v1' => ['https://maps.example.org', 'https://maps.example.org/v1'];
        yield 'with /v1/' => [' https://maps.example.org/v1/ ', 'https://maps.example.org/v1'];
        yield 'port' => ['http://localhost:3005', 'http://localhost:3005/v1'];
        yield 'folder' => ['https://example.org/maps', 'https://example.org/maps/v1'];
    }

    #[DataProvider('urls')]
    public function test_it_accepts_the_url_with_or_without_v1(string $given, string $expected): void
    {
        $this->assertSame($expected, (new OamClient(new Factory, $given))->baseUrl);
    }

    public function test_it_refuses_something_else_than_a_url(): void
    {
        foreach (['', 'maps.example.org', 'javascript:alert(1)', 'https://user:password@example.org'] as $url) {
            try {
                new OamClient(new Factory, $url);
                $this->fail("{$url} was accepted.");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('OAM_URL', $e->getMessage());
            }
        }
    }

    public function test_it_sends_no_key_when_there_is_none(): void
    {
        config(['openafricamaps.key' => ' ']);
        $this->answer(self::sample('health')['data']);
        $this->client()->health();

        $this->assertFalse($this->sent()[0]->hasHeader('Authorization'));
    }

    // ── Keys ──────────────────────────────────────────────────────────────────

    public function test_urls_hold_the_public_key_and_never_the_server_key(): void
    {
        $oam = $this->client();
        $urls = [
            'https://maps.example.org/v1/maps/styles/dark?lang=fr&key='.self::PUBLIC_KEY => $oam->styleUrl('dark', lang: 'fr'),
            'https://maps.example.org/v1/maps/tiles/basemap.pmtiles?key='.self::PUBLIC_KEY => $oam->pmtilesUrl(),
            'https://maps.example.org/v1/maps/offline/packs/bamako/download?key='.self::PUBLIC_KEY => $oam->offlinePackDownloadUrl('bamako'),
            'https://maps.example.org/v1/maps/offline/packs/bamako/search?key='.self::PUBLIC_KEY => $oam->offlinePackSearchUrl('bamako'),
            'https://maps.example.org/legal' => $oam->legalUrl(),
            'https://maps.example.org/v1/maps/static?center=12.6392%2C-8.0028&zoom=13&size=600x400&theme=dark&format=png&scale=2&quality=90'
                .'&markers=12.6392%2C-8.0028%2C%23E63946%2CA%7C12.65%2C-7.98&path=12.6392%2C-8.0028%3B12.65%2C-7.98&key='.self::PUBLIC_KEY => $oam->staticMapUrl(
                    self::AT, 13, '600x400', 'dark', 'png', 2, 90, ['12.6392,-8.0028,#E63946,A', [12.65, -7.98]], [self::AT, [12.65, -7.98]],
                ),
        ];
        foreach ($urls as $expected => $url) {
            $this->assertSame($expected, $url);
            $this->assertStringNotContainsString(self::SERVER_KEY, $url);
        }
    }

    public function test_urls_hold_no_key_when_there_is_no_public_one(): void
    {
        config(['openafricamaps.public_key' => null]);

        $this->assertSame('https://maps.example.org/v1/maps/styles/light', $this->client()->styleUrl());
        $this->assertStringNotContainsString('key=', $this->client()->staticMapUrl(self::AT));
    }

    public function test_it_refuses_the_server_key_as_public_key(): void
    {
        config(['openafricamaps.public_key' => ' '.self::SERVER_KEY]);

        try {
            $this->client();
            $this->fail('An exception was expected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('must not be the server key', $e->getMessage());
            $this->assertStringNotContainsString(self::SERVER_KEY, $e->getMessage());
        }
    }

    public function test_the_server_key_is_not_dumped(): void
    {
        $this->assertStringNotContainsString(self::SERVER_KEY, print_r($this->client(), true));
        $this->assertStringNotContainsString(self::SERVER_KEY, (string) json_encode($this->client()));
    }

    // ── Cache ─────────────────────────────────────────────────────────────────

    public function test_it_keeps_nothing_by_default(): void
    {
        $this->answer(self::sample('countries')['data']);
        $this->client()->countries();
        $this->client()->countries();

        Http::assertSentCount(2);
    }

    public function test_it_keeps_stable_answers_when_asked(): void
    {
        config(['openafricamaps.cache' => ['enabled' => true, 'store' => 'array', 'ttl' => 60]]);
        $this->answer(self::sample('countries')['data']);
        $first = $this->client()->countries();
        $second = $this->client()->countries();

        Http::assertSentCount(1);
        $this->assertEquals($first, $second);

        // Another key may not have the same rights.
        config(['openafricamaps.key' => 'oam_sk_other']);
        $this->app->forgetInstance(OamClient::class);
        $this->client()->countries();
        Http::assertSentCount(2);

        $this->travel(61)->seconds();
        $this->client()->countries();
        Http::assertSentCount(3);
    }

    public function test_it_never_keeps_routes_nor_opening_hours_nor_errors(): void
    {
        config(['openafricamaps.cache' => ['enabled' => true, 'store' => 'array', 'ttl' => 60]]);
        Http::fake([
            '*/routes/eta*' => Http::response(['data' => self::sample('eta')['data']]),
            '*/places?*' => Http::response(['data' => self::sample('places')['data']]),
            '*/areas/*' => Http::response(['error' => ['code' => 'RESOURCE_NOT_FOUND']], 404),
        ]);
        foreach ([1, 2] as $_) {
            $this->client()->eta(self::AT, [12.65, -7.98]);
            $this->client()->places(country: 'ml');
            $this->failure(fn () => $this->client()->area('nowhere'));
        }

        Http::assertSentCount(6);
    }

    private function failure(callable $call): OamApiException
    {
        try {
            $call();
        } catch (OamApiException $e) {
            return $e;
        }
        $this->fail('An OamApiException was expected.');
    }
}
