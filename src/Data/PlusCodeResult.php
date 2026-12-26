<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A Plus Code and its position. */
final readonly class PlusCodeResult extends Data
{
    /** Full code, e.g. "7C4HJXQW+MV". */
    public string $code;

    /** Only with `near`: "JXQW+MV", to write next to the name of the town. */
    public ?string $shortCode;

    /** Centre of the square. */
    public Coordinate $location;

    /**
     * `[west, south, east, north]`
     *
     * @var list<float>
     */
    public array $bbox;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->code = $fields->string('code');
        $this->shortCode = $fields->maybeString('shortCode');
        $this->location = $fields->coordinate('location');
        /** @var list<float> $bbox */
        $bbox = $fields->array('bbox');
        $this->bbox = $bbox;
    }
}
