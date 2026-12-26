<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** A stop that no vehicle can serve. */
final readonly class UnassignedStop extends Data
{
    /** `id` of the stop. */
    public string $stop;

    /**
     * `UNREACHABLE`: no road. `CAPACITY`: heavier than any vehicle can take.
     * `TIME`: nobody can be there in time. `NO_ROOM`: the vehicles are full.
     */
    public string $reason;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->stop = $fields->string('stop');
        $this->reason = $fields->string('reason');
    }
}
