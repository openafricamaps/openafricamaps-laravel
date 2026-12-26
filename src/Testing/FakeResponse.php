<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Testing;

/**
 * Answer of `Oam::fake()`, when its `meta` matters: a next page, or a route
 * computed for another vehicle.
 */
final readonly class FakeResponse
{
    /**
     * @param  array<array-key, mixed>  $data
     * @param  array<string, mixed>  $meta
     */
    public function __construct(public array $data = [], public array $meta = []) {}
}
