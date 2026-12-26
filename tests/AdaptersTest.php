<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Adapters\GoogleMapsAdapter;
use OpenAfricaMaps\Laravel\Adapters\MapboxAdapter;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Same calls and same answers as the TypeScript adapters, recorded by
 * `tool/record-adapters.mjs`.
 */
final class AdaptersTest extends TestCase
{
    private const ADAPTERS = ['google' => GoogleMapsAdapter::class, 'mapbox' => MapboxAdapter::class];

    /** @return list<array<string, mixed>> */
    private static function recorded(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/fixtures/adapters.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function calls(): iterable
    {
        foreach (self::recorded() as $i => $call) {
            yield "{$call['adapter']} {$call['method']} #{$i}" => [$call];
        }
    }

    /** @param  array<string, mixed>  $call */
    #[DataProvider('calls')]
    public function test_it_answers_as_the_typescript_adapter(array $call): void
    {
        config(['openafricamaps.public_key' => null]);
        Http::fake(['*' => Http::response($call['answer'])]);
        $result = $this->app->make(self::ADAPTERS[$call['adapter']])->{$call['method']}(...$call['args']);

        $this->assertEquals($call['result'], json_decode((string) json_encode($result), true));
        if ($call['request'] === null) {
            Http::assertNothingSent();

            return;
        }
        $this->assertCount(1, $this->sent());
        $request = $this->sent()[0];
        $this->assertSame($call['request']['method'], $request->method());
        $this->assertSame(self::parts($call['request']['url']), self::parts($request->url()));
        $this->assertEquals($call['request']['body'], json_decode($request->body(), true));
    }

    public function test_every_method_is_recorded(): void
    {
        foreach (self::ADAPTERS as $name => $class) {
            $methods = array_filter(get_class_methods($class), static fn (string $method): bool => $method !== '__construct');
            $calls = array_filter(self::recorded(), static fn (array $call): bool => $call['adapter'] === $name);

            $this->assertSame([], array_values(array_diff($methods, array_column($calls, 'method'))));
        }
    }

    public function test_the_static_map_holds_the_public_key_only(): void
    {
        $url = $this->app->make(GoogleMapsAdapter::class)->staticMapUrl(['lat' => 12.6, 'lng' => -8]);

        $this->assertStringEndsWith('&key='.self::PUBLIC_KEY, $url);
        $this->assertStringNotContainsString(self::SERVER_KEY, $url);
    }

    public function test_it_refuses_calls_that_make_no_sense(): void
    {
        $calls = [
            fn () => $this->app->make(MapboxAdapter::class)->getDirections([[-8, 12]]),
            fn () => $this->app->make(MapboxAdapter::class)->getMatrix([[-8, 12]], [3]),
            fn () => $this->app->make(GoogleMapsAdapter::class)->directions([12, -8], [13, -8], 'transit'),
        ];
        $refused = 0;
        foreach ($calls as $call) {
            try {
                $call();
            } catch (InvalidArgumentException) {
                $refused++;
            }
        }

        $this->assertSame(3, $refused);
    }

    /** @return array{string, array<array-key, mixed>} */
    private static function parts(string $url): array
    {
        [$path, $query] = [...explode('?', $url, 2), ''];
        parse_str($query, $values);
        ksort($values);

        return [$path, $values];
    }
}
