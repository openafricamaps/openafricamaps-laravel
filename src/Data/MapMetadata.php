<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Tile addresses, for clients that build their own style. */
final readonly class MapMetadata extends Data
{
    public string $stylesUrl;

    /**
     * `tiles` (template with `{z}`, `{x}` and `{y}`), `provider`, `schema`, `maxzoom`, `version`, `bbox`.
     *
     * @var array<string, mixed>
     */
    public array $basemap;

    /**
     * Administrative boundaries: `tiles` and `layers`.
     *
     * @var array<string, mixed>
     */
    public array $overlay;

    public string $glyphs;

    public string $sprites;

    /**
     * ISO codes of the countries served.
     *
     * @var list<string>
     */
    public array $countries;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->stylesUrl = $fields->string('stylesUrl');
        $this->basemap = $fields->object('basemap');
        $this->overlay = $fields->object('overlay');
        $this->glyphs = $fields->string('glyphs');
        $this->sprites = $fields->string('sprites');
        $this->countries = (new Fields($fields->object('coverage')))->strings('countries');
    }
}
