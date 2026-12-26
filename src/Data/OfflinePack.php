<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Carbon\CarbonImmutable;

/** Map of an area, to download. */
final readonly class OfflinePack extends Data
{
    public string $id;

    public string $name;

    public ?string $countryCode;

    /**
     * `[west, south, east, north]`
     *
     * @var list<float>
     */
    public array $bbox;

    public int $maxzoom;

    public int $sizeBytes;

    public string $sha256;

    public CarbonImmutable $createdAt;

    public string $fileName;

    public string $downloadUrl;

    /** Null for packs built before it existed. */
    public ?OfflineSearch $search;

    public ?string $searchUrl;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->id = $fields->string('id');
        $this->name = $fields->string('name');
        $this->countryCode = $fields->maybeString('countryCode');
        /** @var list<float> $bbox */
        $bbox = $fields->array('bbox');
        $this->bbox = $bbox;
        $this->maxzoom = $fields->int('maxzoom');
        $this->sizeBytes = $fields->int('sizeBytes');
        $this->sha256 = $fields->string('sha256');
        $this->createdAt = $fields->date('createdAt');
        $this->fileName = $fields->string('fileName');
        $this->downloadUrl = $fields->string('downloadUrl');
        $this->search = $fields->maybe('search', OfflineSearch::class);
        $this->searchUrl = $fields->maybeString('searchUrl');
    }
}
