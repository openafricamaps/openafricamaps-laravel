<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use OpenAfricaMaps\Laravel\Adapters\GoogleMapsAdapter;
use OpenAfricaMaps\Laravel\Adapters\MapboxAdapter;
use OpenAfricaMaps\Laravel\Facades\Oam;
use OpenAfricaMaps\Laravel\OamClient;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

/** The TypeScript SDK is the reference: its methods and options all exist here. */
final class ParityTest extends TestCase
{
    private const SDK = __DIR__.'/../../sdk/src/';

    /** Named otherwise here, or written in the description of an array. */
    private const OTHER_OPTIONS = [
        'search' => ['at'], // deprecated in the reference
        'placesAlongRoute' => ['type'],
        'aggregatePlaces' => ['type', 'coordinates'],
        'geocodeBatch' => ['q', 'country', 'lang', 'at', 'limit'],
        'mapMatching' => ['location', 'timestamp', 'accuracyMeters'],
        'optimizeFleet' => [],
    ];

    /** @return iterable<string, array{string, class-string}> */
    public static function classes(): iterable
    {
        yield 'client' => ['client.ts', OamClient::class];
        yield 'Google Maps' => ['adapters/google-maps.ts', GoogleMapsAdapter::class];
        yield 'Mapbox' => ['adapters/mapbox.ts', MapboxAdapter::class];
    }

    /** @param  class-string  $class */
    #[DataProvider('classes')]
    public function test_it_has_every_method_of_the_typescript_sdk(string $file, string $class): void
    {
        $expected = array_keys(self::methods($file));
        $this->assertGreaterThan(5, count($expected));

        $public = array_map(
            static fn (ReflectionMethod $method): string => $method->name,
            (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC),
        );

        $this->assertSame([], array_values(array_diff($expected, $public)), "Missing in {$class}");
    }

    public function test_it_has_every_option_of_the_typescript_client(): void
    {
        $missing = [];
        foreach (self::methods('client.ts') as $name => $signature) {
            if (! method_exists(OamClient::class, $name)) {
                continue; // reported above
            }
            $known = array_map(
                static fn (ReflectionParameter $parameter): string => $parameter->name,
                (new ReflectionMethod(OamClient::class, $name))->getParameters(),
            );
            preg_match_all('/(\w+)\??:\s/', $signature, $options);
            foreach (array_diff($options[1], $known, ['params', 'opts'], self::OTHER_OPTIONS[$name] ?? []) as $option) {
                $missing[] = "{$name}({$option})";
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_it_has_every_option_of_a_fleet_request(): void
    {
        $types = self::source('types.ts');
        preg_match('/export interface OptimizeFleetRequest \{(.*?)\n\}/s', $types, $match);
        preg_match_all('/^  (\w+)\??:/m', $match[1] ?? '', $options);
        $known = array_map(
            static fn (ReflectionParameter $parameter): string => $parameter->name,
            (new ReflectionMethod(OamClient::class, 'optimizeFleet'))->getParameters(),
        );

        $this->assertNotEmpty($options[1]);
        $this->assertSame([], array_values(array_diff($options[1], $known)));
    }

    public function test_the_facade_describes_every_method(): void
    {
        $doc = (string) (new ReflectionClass(Oam::class))->getDocComment();
        foreach ((new ReflectionClass(OamClient::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (str_starts_with($method->name, '__')) {
                continue;
            }
            $this->assertMatchesRegularExpression("/@method static .+ {$method->name}\\(/", $doc);
            foreach ($method->getParameters() as $parameter) {
                $this->assertMatchesRegularExpression("/ {$method->name}\\(.*\\\${$parameter->name}\\b/", $doc);
            }
        }
    }

    /** @return array<string, string> Signature of each public method, by name. */
    private static function methods(string $file): array
    {
        $source = (string) preg_replace('~/\*.*?\*/|//[^\n]*~s', '', self::source($file));
        $class = substr($source, (int) strpos($source, 'export class '));
        $class = substr($class, 0, (int) strpos($class, "\n}"));
        // Members are indented by two spaces; private ones have a keyword first.
        preg_match_all('/^  (?:async )?(?!constructor)(\w+)(\((?:[^()]|(?2))*\))/m', $class, $found);

        return array_combine($found[1], $found[2]);
    }

    private static function source(string $file): string
    {
        if (! is_dir(self::SDK)) {
            self::markTestSkipped('The TypeScript SDK is not next to this package.');
        }

        return (string) file_get_contents(self::SDK.$file);
    }
}
