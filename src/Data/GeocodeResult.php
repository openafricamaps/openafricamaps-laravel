<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A place, a street or an area found from a text. */
final readonly class GeocodeResult extends Data
{
    /** `local`: areas and localities; `osm`: streets and places. */
    public string $source;

    /** `country`, `admin_area`, `locality` or `plus_code`; the OSM type otherwise. */
    public string $type;

    public ?string $id;

    /** Short label. For a `plus_code` result, the full code. */
    public string $name;

    /** Label with its surroundings, e.g. "Rue 14, Hamdallaye, Bamako". */
    public ?string $displayName;

    /** ISO 3166-1 alpha-2, in either case. */
    public ?string $countryCode;

    /** Null for an area whose centre is unknown. */
    public ?Coordinate $location;

    /** 0 to 1; null for `osm` results, which have no comparable score. */
    public int|float|null $confidence;

    public ?GeocodeAddress $address;

    /**
     * `autocomplete()` only: where the query matches, in `label()`.
     *
     * @var list<array{offset: int, length: int}>
     */
    public array $matchedSubstrings;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->source = $fields->string('source');
        $this->type = $fields->string('type');
        $this->id = $fields->maybeString('id');
        $this->name = $fields->string('name');
        $this->displayName = $fields->maybeString('displayName');
        $this->countryCode = $fields->maybeString('countryCode');
        $this->location = $fields->maybeCoordinate('location');
        $this->confidence = $fields->maybeNumber('confidence');
        $this->address = $fields->maybe('address', GeocodeAddress::class);
        /** @var list<array{offset: int, length: int}> $matchedSubstrings */
        $matchedSubstrings = $fields->array('matchedSubstrings');
        $this->matchedSubstrings = $matchedSubstrings;
    }

    /** Label to show. */
    public function label(): string
    {
        return $this->displayName ?? $this->name;
    }
}
