<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;

/** A stop of a tour. */
final readonly class FleetTourStop extends Data
{
    /** `id` of the stop. */
    public string $stop;

    public CarbonImmutable $arrival;

    /** Later than the arrival when the vehicle waits for `notBefore`. */
    public CarbonImmutable $serviceStart;

    public CarbonImmutable $departure;

    public int|float $waitingSeconds;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->stop = $fields->string('stop');
        $this->arrival = $fields->date('arrival');
        $this->serviceStart = $fields->date('serviceStart');
        $this->departure = $fields->date('departure');
        $this->waitingSeconds = $fields->number('waitingSeconds');
    }
}
