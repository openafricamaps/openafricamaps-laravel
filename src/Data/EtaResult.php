<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;
use OpenAfricaMaps\Laravel\Enums\TransportMode;

/** Arrival time. */
final readonly class EtaResult extends Data
{
    /** Null when this version of the SDK does not know the mode. */
    public ?TransportMode $mode;

    public int|float $distanceMeters;

    public int|float $durationSeconds;

    public CarbonImmutable $departAt;

    public CarbonImmutable $arriveAt;

    public bool $trafficAware;

    public string $engine;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->mode = TransportMode::tryFrom($fields->maybeString('mode') ?? '');
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->durationSeconds = $fields->number('durationSeconds');
        $this->departAt = $fields->date('departAt');
        $this->arriveAt = $fields->date('arriveAt');
        $this->trafficAware = $fields->bool('trafficAware');
        $this->engine = $fields->string('engine');
    }
}
