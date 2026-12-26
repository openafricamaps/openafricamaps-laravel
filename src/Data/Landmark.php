<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** A well-known place near a point. */
final readonly class Landmark extends Data
{
    public string $id;

    public string $name;

    public ?string $category;

    public int|float $distanceMeters;

    /** Where the point is, seen from the landmark (`N`, `NE`…); null when they coincide. */
    public ?string $direction;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->category = $fields->maybeString('category');
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->direction = $fields->maybeString('direction');
    }
}
