<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;
use OpenAfricaMaps\Laravel\Coordinate;

/** A shop, a school, a pharmacy… */
final readonly class Place extends Data
{
    /** OSM identity: "n123", "w456" or "r789". */
    public string $id;

    public string $name;

    public Coordinate $location;

    public ?string $address;

    public ?Category $category;

    public PlaceContact $contact;

    /** Raw OSM `opening_hours` value. */
    public ?string $openingHours;

    /** Null when the opening hours are unknown. */
    public ?bool $isOpenNow;

    public PlaceGeo $geo;

    public ?OsmRef $osm;

    /**
     * Every OSM tag of the element.
     *
     * @var array<string, string>
     */
    public array $tags;

    /** Only when the search has a position or a route. */
    public int|float|null $distanceMeters;

    /** When this place was last read from OpenStreetMap. */
    public CarbonImmutable $updatedAt;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->location = $fields->coordinate('location');
        $this->address = $fields->maybeString('address');
        $this->category = $fields->maybe('category', Category::class);
        $this->contact = $fields->one('contact', PlaceContact::class);
        $this->openingHours = $fields->maybeString('openingHours');
        $this->isOpenNow = $fields->maybeBool('isOpenNow');
        $this->geo = $fields->one('geo', PlaceGeo::class);
        $this->osm = $fields->maybe('osm', OsmRef::class);
        /** @var array<string, string> $tags */
        $tags = $fields->array('tags');
        $this->tags = $tags;
        $this->distanceMeters = $fields->maybeNumber('distanceMeters');
        $this->updatedAt = $fields->date('updatedAt');
    }
}
