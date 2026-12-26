<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Tests;

use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Coordinate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoordinateTest extends TestCase
{
    /** @return iterable<string, array{mixed}> */
    public static function forms(): iterable
    {
        yield 'object' => [new Coordinate(12.6392, -8.0028)];
        yield 'pair' => [[12.6392, -8.0028]];
        yield 'latitude and longitude' => [['latitude' => 12.6392, 'longitude' => -8.0028]];
        yield 'any order' => [['longitude' => -8.0028, 'latitude' => 12.6392]];
        yield 'lat and lng' => [['lat' => 12.6392, 'lng' => -8.0028]];
        yield 'text' => [' 12.6392, -8.0028 '];
        yield 'database decimals' => [['latitude' => '12.6392', 'longitude' => '-8.0028']];
    }

    #[DataProvider('forms')]
    public function test_it_reads_every_form(mixed $value): void
    {
        $point = Coordinate::from($value);

        $this->assertSame('12.6392,-8.0028', (string) $point);
        $this->assertSame(['latitude' => 12.6392, 'longitude' => -8.0028], $point->toArray());
        $this->assertSame([-8.0028, 12.6392], $point->toGeoJson());
    }

    /** @return iterable<string, array{mixed}> */
    public static function mistakes(): iterable
    {
        yield 'text' => ['Bamako'];
        yield 'one number' => ['12.6'];
        yield 'three numbers' => ['12.6,-8,3'];
        yield 'empty' => [[]];
        yield 'null' => [[null, null]];
        yield 'latitude too large' => [[120, 8]];
        yield 'longitude too large' => [[12, 200]];
        yield 'not a number' => [[NAN, 1.0]];
        yield 'infinite' => [[INF, 1.0]];
    }

    #[DataProvider('mistakes')]
    public function test_it_refuses_the_rest(mixed $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        Coordinate::from($value);
    }

    public function test_it_writes_plain_decimals(): void
    {
        $this->assertSame('0.00001,-0.00000012', (string) new Coordinate(0.00001, -0.00000012));
        $this->assertSame('12,0', (string) new Coordinate(12, -0.0));
        $this->assertSame('10,100', (string) new Coordinate(10, 100));
    }

    public function test_it_reads_geojson(): void
    {
        $this->assertSame('12.6392,-8.0028', (string) Coordinate::fromGeoJson([-8.0028, 12.6392]));
    }
}
