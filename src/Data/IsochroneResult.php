<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** GeoJSON FeatureCollection: `$raw` can be drawn as it is. */
final readonly class IsochroneResult extends Data
{
    /** @var list<IsochroneFeature> */
    public array $features;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->features = $fields->list('features', IsochroneFeature::class);
    }
}
