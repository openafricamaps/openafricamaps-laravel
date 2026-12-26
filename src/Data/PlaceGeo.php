<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Where a place is. */
final readonly class PlaceGeo extends Data
{
    public ?CountryRef $country;

    public ?AreaRef $area;

    public ?LocalityRef $locality;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->country = $fields->maybe('country', CountryRef::class);
        $this->area = $fields->maybe('area', AreaRef::class);
        $this->locality = $fields->maybe('locality', LocalityRef::class);
    }
}
