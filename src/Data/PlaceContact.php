<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** How to reach a place. */
final readonly class PlaceContact extends Data
{
    public ?string $phone;

    public ?string $website;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->phone = $fields->maybeString('phone');
        $this->website = $fields->maybeString('website');
    }
}
