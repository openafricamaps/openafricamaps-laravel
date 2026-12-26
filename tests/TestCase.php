<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use OpenAfricaMaps\Laravel\Facades\Oam;
use OpenAfricaMaps\Laravel\OamClient;
use OpenAfricaMaps\Laravel\OamServiceProvider;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    protected const SERVER_KEY = 'oam_sk_server_only';

    protected const PUBLIC_KEY = 'oam_pk_for_pages';

    protected function getPackageProviders($app): array
    {
        return [OamServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Oam' => Oam::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('openafricamaps.url', 'https://maps.example.org');
        $app['config']->set('openafricamaps.key', self::SERVER_KEY);
        $app['config']->set('openafricamaps.public_key', self::PUBLIC_KEY);
    }

    protected function client(): OamClient
    {
        return $this->app->make(OamClient::class);
    }

    /** Answers every call with this data. */
    protected function answer(mixed $data, array $meta = []): void
    {
        Http::fake(['*' => Http::response(['data' => $data, 'meta' => $meta, 'attribution' => [], 'requestId' => 'req_1'])]);
    }

    /** @return list<Request> */
    protected function sent(): array
    {
        return Http::recorded()->map(fn (array $pair): Request => $pair[0])->values()->all();
    }

    /** @return array{data: mixed, meta?: array<string, mixed>} */
    protected static function sample(string $call): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/../src/Testing/samples.json'), true)[$call];
    }
}
