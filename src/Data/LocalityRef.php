<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Locality of a place. */
final readonly class LocalityRef extends Data
{
    public string $id;

    public string $name;

    public string $kind;

    /** Set by `reverse()` only. */
    public int|float|null $distanceMeters;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->kind = $fields->string('kind');
        $this->distanceMeters = $fields->maybeNumber('distanceMeters');
    }
}
