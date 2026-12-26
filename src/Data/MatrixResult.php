<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Enums\TransportMode;

/** Durations and distances between every pair of points. */
final readonly class MatrixResult extends Data
{
    /** Null when this version of the SDK does not know the mode. */
    public ?TransportMode $mode;

    /** @var list<Coordinate> */
    public array $origins;

    /**
     * The origins again when no destination was given.
     *
     * @var list<Coordinate>
     */
    public array $destinations;

    /**
     * `$durations[$i][$j]`: seconds from origin i to destination j; null without a road.
     *
     * @var list<list<int|float|null>>
     */
    public array $durations;

    /**
     * Same indices, in metres.
     *
     * @var list<list<int|float|null>>
     */
    public array $distances;

    public string $engine;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->mode = TransportMode::tryFrom($fields->maybeString('mode') ?? '');
        $this->origins = $fields->coordinates('origins');
        $this->destinations = $fields->coordinates('destinations');
        /** @var list<list<int|float|null>> $durations */
        $durations = $fields->array('durations');
        $this->durations = $durations;
        /** @var list<list<int|float|null>> $distances */
        $distances = $fields->array('distances');
        $this->distances = $distances;
        $this->engine = $fields->string('engine');
    }
}
