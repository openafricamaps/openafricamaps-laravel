<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** An administrative area. */
final readonly class Area extends Data
{
    public string $id;

    public string $name;

    public string $slug;

    /** 1 (widest) to 4. */
    public int $level;

    public ?string $localType;

    public ?string $countryCode;

    public ?string $parentId;

    /**
     * From the widest area to this one, included. Set by `area()` only.
     *
     * @var list<Area>
     */
    public array $breadcrumb;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->slug = $fields->string('slug');
        $this->level = $fields->int('level');
        $this->localType = $fields->maybeString('localType');
        $this->countryCode = $fields->maybeString('countryCode');
        $this->parentId = $fields->maybeString('parentId');
        $this->breadcrumb = $fields->list('breadcrumb', Area::class);
    }
}
