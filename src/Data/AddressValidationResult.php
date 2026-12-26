<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A written address, checked piece by piece. */
final readonly class AddressValidationResult extends Data
{
    /** `CONFIRMED`, `TO_CONFIRM` (show `$suggestedAddress` and ask the person) or `NOT_FOUND`. */
    public string $verdict;

    /** What `$location` is the position of: a type of `AddressPart`. */
    public ?string $precision;

    public int $confirmedParts;

    public int $checkedParts;

    public ?string $suggestedAddress;

    public ?Coordinate $location;

    /** Same answer as `reverse()`; null outside the installed countries. */
    public ?ReverseGeocodeResult $place;

    /** @var list<AddressPart> */
    public array $parts;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->verdict = $fields->string('verdict');
        $this->precision = $fields->maybeString('precision');
        $this->confirmedParts = $fields->int('confirmedParts');
        $this->checkedParts = $fields->int('checkedParts');
        $this->suggestedAddress = $fields->maybeString('suggestedAddress');
        $this->location = $fields->maybeCoordinate('location');
        $this->place = $fields->maybe('place', ReverseGeocodeResult::class);
        $this->parts = $fields->list('parts', AddressPart::class);
    }
}
