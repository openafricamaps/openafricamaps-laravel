<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Place to look for at a turn. */
final readonly class ManeuverLandmark extends Data
{
    public string $id;

    public string $name;

    public ?string $category;

    public int|float $distanceMeters;

    /** Turn `after` passing it, just `before` reaching it, or level with it (`at`). */
    public string $position;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->category = $fields->maybeString('category');
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->position = $fields->string('position');
    }
}
