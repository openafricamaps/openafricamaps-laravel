<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Element of OpenStreetMap. */
final readonly class OsmRef extends Data
{
    public string $type;

    public int $id;

    public string $url;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->type = $fields->string('type');
        $this->id = $fields->int('id');
        $this->url = $fields->string('url');
    }
}
