<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;

/** A country served by the API. */
final readonly class Country extends Data
{
    /** ISO 3166-1 alpha-2, upper case. */
    public string $code;

    public ?string $iso3;

    public string $name;

    public string $status;

    /** Date of the OSM data served for this country. */
    public ?CarbonImmutable $osmDataTimestamp;

    public ?string $timezone;

    public ?string $defaultLocale;

    public CountryMap $map;

    /**
     * What this country calls each level: "Région", "Département"…
     *
     * @var list<array{level: int, singular: string, plural: string}>
     */
    public array $levelLabels;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->code = $fields->string('code');
        $this->iso3 = $fields->maybeString('iso3');
        $this->name = $fields->string('name');
        $this->status = $fields->string('status');
        $this->osmDataTimestamp = $fields->maybeDate('osmDataTimestamp');
        $this->timezone = $fields->maybeString('timezone');
        $this->defaultLocale = $fields->maybeString('defaultLocale');
        $this->map = $fields->one('map', CountryMap::class);
        /** @var list<array{level: int, singular: string, plural: string}> $levelLabels */
        $levelLabels = $fields->array('levelLabels');
        $this->levelLabels = $levelLabels;
    }
}
