<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Street of a point. */
final readonly class StreetAddress extends Data
{
    public ?string $road;

    public ?string $houseNumber;

    public ?string $postcode;

    public ?string $displayName;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->road = $fields->maybeString('road');
        $this->houseNumber = $fields->maybeString('houseNumber');
        $this->postcode = $fields->maybeString('postcode');
        $this->displayName = $fields->maybeString('displayName');
    }
}
