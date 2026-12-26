<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Kind of place. */
final readonly class Category extends Data
{
    public string $id;

    public string $name;

    public string $slug;

    public ?string $icon;

    /** Set by `categories()` only. */
    public ?string $description;

    public ?string $parentId;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->slug = $fields->string('slug');
        $this->icon = $fields->maybeString('icon');
        $this->description = $fields->maybeString('description');
        $this->parentId = $fields->maybeString('parentId');
    }
}
