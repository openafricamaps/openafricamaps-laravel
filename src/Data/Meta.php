<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/**
 * What an endpoint says about its answer; each one sets the fields that apply.
 * The others are in `$raw`.
 */
final readonly class Meta extends Data
{
    /** Lists: number of items returned. */
    public ?int $count;

    /** Lists: limit applied by the server. */
    public ?int $limit;

    /** `places()`: pass it as `cursor` to get the next page; null on the last one. */
    public ?string $nextCursor;

    /** `autocomplete()`: shorter queries always return an empty list. */
    public ?int $minLength;

    /** `placesAlongRoute()`: distance to the route applied. */
    public int|float|null $bufferMeters;

    /** Batch calls. */
    public ?int $total;

    public ?int $succeeded;

    public ?int $failed;

    /** Routes: null when the requested mode was served. */
    public ?ModeFallback $modeFallback;

    /** `mapMatching()`: a gap with `$matched` means points were discarded. */
    public ?int $submitted;

    public ?int $matched;

    public int|float|null $confidence;

    /** `isochrone()`. */
    public ?bool $approximate;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->count = $fields->maybeInt('count');
        $this->limit = $fields->maybeInt('limit');
        $this->nextCursor = $fields->maybeString('nextCursor');
        $this->minLength = $fields->maybeInt('minLength');
        $this->bufferMeters = $fields->maybeNumber('bufferMeters');
        $this->total = $fields->maybeInt('total');
        $this->succeeded = $fields->maybeInt('succeeded');
        $this->failed = $fields->maybeInt('failed');
        $this->modeFallback = $fields->maybe('modeFallback', ModeFallback::class);
        $this->submitted = $fields->maybeInt('submitted');
        $this->matched = $fields->maybeInt('matched');
        $this->confidence = $fields->maybeNumber('confidence');
        $this->approximate = $fields->maybeBool('approximate');
    }
}
