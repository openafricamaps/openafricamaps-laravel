<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Country of a place. */
final readonly class CountryRef extends Data
{
    public string $code;

    public string $name;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->code = $fields->string('code');
        $this->name = $fields->string('name');
    }
}
