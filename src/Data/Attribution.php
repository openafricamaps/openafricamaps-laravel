<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** A data source to credit wherever the data is shown. */
final readonly class Attribution extends Data
{
    public string $source;

    public ?string $license;

    public ?string $url;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->source = $fields->string('source');
        $this->license = $fields->maybeString('license');
        $this->url = $fields->maybeString('url');
    }
}
