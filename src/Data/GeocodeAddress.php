<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Address of a geocoding result. */
final readonly class GeocodeAddress extends Data
{
    public ?string $houseNumber;

    public ?string $road;

    public ?string $neighbourhood;

    public ?string $suburb;

    public ?string $city;

    public ?string $municipality;

    public ?string $county;

    public ?string $state;

    public ?string $country;

    public ?string $countryCode;

    public ?string $postcode;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->houseNumber = $fields->maybeString('houseNumber');
        $this->road = $fields->maybeString('road');
        $this->neighbourhood = $fields->maybeString('neighbourhood');
        $this->suburb = $fields->maybeString('suburb');
        $this->city = $fields->maybeString('city');
        $this->municipality = $fields->maybeString('municipality');
        $this->county = $fields->maybeString('county');
        $this->state = $fields->maybeString('state');
        $this->country = $fields->maybeString('country');
        $this->countryCode = $fields->maybeString('countryCode');
        $this->postcode = $fields->maybeString('postcode');
    }
}
