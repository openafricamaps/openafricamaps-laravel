<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** A city, a village or a neighbourhood. */
final readonly class Locality extends Data
{
    public string $id;

    public string $name;

    public string $slug;

    /** CITY, TOWN, VILLAGE, HAMLET, SUBURB, QUARTER or NEIGHBOURHOOD. */
    public string $kind;

    public ?string $countryCode;

    public ?string $areaId;

    public ?Coordinate $location;

    /**
     * GeoJSON Polygon or MultiPolygon, longitude first. Only with `geometry: true`.
     *
     * @var array<string, mixed>|null
     */
    public ?array $boundary;

    /** True when the boundary is an estimate, not an official one. */
    public ?bool $boundaryIsApproximate;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->slug = $fields->string('slug');
        $this->kind = $fields->string('kind');
        $this->countryCode = $fields->maybeString('countryCode');
        $this->areaId = $fields->maybeString('areaId');
        $this->location = $fields->maybeCoordinate('location');
        $this->boundary = isset($raw['boundary']) ? $fields->object('boundary') : null;
        $this->boundaryIsApproximate = $fields->maybeBool('boundaryIsApproximate');
    }
}
