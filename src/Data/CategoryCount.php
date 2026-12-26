<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Number of places of a category. */
final readonly class CategoryCount extends Data
{
    /** Null groups the places without a category. */
    public ?string $slug;

    public ?string $name;

    public int $count;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->slug = $fields->maybeString('slug');
        $this->name = $fields->maybeString('name');
        $this->count = $fields->int('count');
    }
}
