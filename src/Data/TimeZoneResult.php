<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;

/** Time zone and local time of a place. */
final readonly class TimeZoneResult extends Data
{
    /** IANA name, e.g. "Africa/Bamako". */
    public string $timeZone;

    public string $name;

    public int $utcOffsetMinutes;

    public CarbonImmutable $localTime;

    public CountryRef $country;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->timeZone = $fields->string('timeZone');
        $this->name = $fields->string('name');
        $this->utcOffsetMinutes = $fields->int('utcOffsetMinutes');
        $this->localTime = $fields->date('localTime');
        $this->country = $fields->one('country', CountryRef::class);
    }
}
