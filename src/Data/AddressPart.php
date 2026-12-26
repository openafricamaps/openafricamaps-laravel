<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** One piece of a written address. */
final readonly class AddressPart extends Data
{
    /** As it was written. */
    public string $text;

    /**
     * `plus_code`, `street`, `landmark`, `locality`, `area`, `country`, `detail`
     * (door or flat number, kept as written) or `unknown`.
     */
    public string $type;

    /**
     * `CONFIRMED`, `CORRECTED` (found under another spelling, in `$name`),
     * `AMBIGUOUS` (several places bear this name), `NOT_FOUND` or `NOT_CHECKED`
     * (door numbers are on no map).
     */
    public string $status;

    /** Name on the map. */
    public ?string $name;

    public ?Coordinate $location;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->text = $fields->string('text');
        $this->type = $fields->string('type');
        $this->status = $fields->string('status');
        $this->name = $fields->maybeString('name');
        $this->location = $fields->maybeCoordinate('location');
    }
}
