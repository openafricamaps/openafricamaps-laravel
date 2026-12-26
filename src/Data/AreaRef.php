<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Administrative area of a place. */
final readonly class AreaRef extends Data
{
    public string $id;

    public string $name;

    public int $level;

    public ?string $localType;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->level = $fields->int('level');
        $this->localType = $fields->maybeString('localType');
    }
}
