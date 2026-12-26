<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** One entry per point sent, in the same order. */
final readonly class ReverseGeocodeBatchItem extends Data
{
    public int $index;

    public bool $ok;

    public ?ReverseGeocodeResult $result;

    /** Set when `$ok` is false. */
    public ?string $error;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->index = $fields->int('index');
        $this->ok = $fields->bool('ok');
        $this->result = $fields->maybe('result', ReverseGeocodeResult::class);
        $this->error = $fields->maybeString('error');
    }
}
