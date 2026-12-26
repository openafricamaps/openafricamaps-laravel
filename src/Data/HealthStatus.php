<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;

/** Whether the API answers. */
final readonly class HealthStatus extends Data
{
    public string $status;

    public CarbonImmutable $timestamp;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->status = $fields->string('status');
        $this->timestamp = $fields->date('timestamp');
    }
}
