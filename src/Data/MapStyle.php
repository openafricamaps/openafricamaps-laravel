<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** A map style served by the API. */
final readonly class MapStyle extends Data
{
    public string $id;

    public string $name;

    public string $description;

    public string $url;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->description = $fields->string('description');
        $this->url = $fields->string('url');
    }
}
