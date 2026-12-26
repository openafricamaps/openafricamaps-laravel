<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Number of places by category. */
final readonly class PlacesAggregate extends Data
{
    public int $total;

    /**
     * Most frequent first.
     *
     * @var list<CategoryCount>
     */
    public array $categories;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->total = $fields->int('total');
        $this->categories = $fields->list('categories', CategoryCount::class);
    }
}
