<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Search database of an offline pack. */
final readonly class OfflineSearch extends Data
{
    public string $fileName;

    public int $sizeBytes;

    public string $sha256;

    public int $schemaVersion;

    /** @var array<string, int> */
    public array $counts;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->fileName = $fields->string('fileName');
        $this->sizeBytes = $fields->int('sizeBytes');
        $this->sha256 = $fields->string('sha256');
        $this->schemaVersion = $fields->int('schemaVersion');
        /** @var array<string, int> $counts */
        $counts = $fields->array('counts');
        $this->counts = $counts;
    }
}
