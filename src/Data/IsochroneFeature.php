<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Enums\TransportMode;

/** Area reachable in some minutes, as a GeoJSON feature. */
final readonly class IsochroneFeature extends Data
{
    /**
     * GeoJSON Polygon, longitude first; null when nothing is reachable.
     *
     * @var array<string, mixed>|null
     */
    public ?array $geometry;

    public int|float $minutes;

    public ?TransportMode $mode;

    public bool $reachable;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->geometry = isset($raw['geometry']) ? $fields->object('geometry') : null;
        $properties = new Fields($fields->object('properties'));
        $this->minutes = $properties->number('minutes');
        $this->mode = TransportMode::tryFrom($properties->maybeString('mode') ?? '');
        $this->reachable = $properties->bool('reachable');
    }
}
