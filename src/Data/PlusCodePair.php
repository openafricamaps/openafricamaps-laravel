<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Plus Code of a point: complete, and short. */
final readonly class PlusCodePair extends Data
{
    public string $global;

    public string $local;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->global = $fields->string('global');
        $this->local = $fields->string('local');
    }
}
