<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** One entry per item sent, in the same order. */
final readonly class GeocodeBatchItem extends Data
{
    public int $index;

    public bool $ok;

    /** @var list<GeocodeResult> */
    public array $results;

    /** Set when `$ok` is false. */
    public ?string $error;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->index = $fields->int('index');
        $this->ok = $fields->bool('ok');
        $this->results = $fields->list('results', GeocodeResult::class);
        $this->error = $fields->maybeString('error');
    }
}
