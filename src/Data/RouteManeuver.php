<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Coordinate;

/** One turn of a route. */
final readonly class RouteManeuver extends Data
{
    /** `depart`, `turn`, `roundabout`, `fork`, `merge`, `ramp`, `continue` or `arrive`. */
    public string $type;

    /** `left`, `slight right`, `uturn`… */
    public ?string $modifier;

    /** Roundabout exit number, from 1. */
    public ?int $exit;

    public ?string $streetName;

    public int|float $distanceMeters;

    public int|float $durationSeconds;

    public Coordinate $location;

    /** Set by `navigation()` only. */
    public ?string $instruction;

    public ?string $voiceInstruction;

    /** Set by `navigation()` on turns without a street name, when one is known. */
    public ?ManeuverLandmark $landmark;

    /** `critical`, `important`, `normal` or `low`. */
    public string $importance;

    /** Headings in degrees (0 = north), null when unknown. */
    public int|float|null $bearingBefore;

    public int|float|null $bearingAfter;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->type = $fields->string('type');
        $this->modifier = $fields->maybeString('modifier');
        $this->exit = $fields->maybeInt('exit');
        $this->streetName = $fields->maybeString('streetName');
        $this->distanceMeters = $fields->number('distanceMeters');
        $this->durationSeconds = $fields->number('durationSeconds');
        $this->location = $fields->coordinate('location');
        $this->instruction = $fields->maybeString('instruction');
        $this->voiceInstruction = $fields->maybeString('voiceInstruction');
        $this->landmark = $fields->maybe('landmark', ManeuverLandmark::class);
        $this->importance = $fields->string('importance');
        $this->bearingBefore = $fields->maybeNumber('bearingBefore');
        $this->bearingAfter = $fields->maybeNumber('bearingAfter');
    }
}
