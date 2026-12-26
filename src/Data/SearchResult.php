<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Places and addresses that match a text. */
final readonly class SearchResult extends Data
{
    /** @var list<Place> */
    public array $places;

    /** @var list<GeocodeResult> */
    public array $addresses;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->places = $fields->list('places', Place::class);
        $this->addresses = $fields->list('addresses', GeocodeResult::class);
    }
}
