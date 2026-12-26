<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Zones that contain a point. */
final readonly class GeofenceResult extends Data
{
    /** `id` of the point, or its position in the list. */
    public string $point;

    /**
     * Ids of the zones that contain it.
     *
     * @var list<string>
     */
    public array $inside;

    /** Closest zone when it is in none. */
    public ?NearestZone $nearest;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->point = $fields->string('point');
        $this->inside = $fields->strings('inside');
        $this->nearest = $fields->maybe('nearest', NearestZone::class);
    }
}
