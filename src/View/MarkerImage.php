<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\View;

use JsonSerializable;

/**
 * Your own picture, drawn in place of the dot of a marker: a PNG, JPEG, WebP or
 * SVG. On another site than the page, that site must allow it (CORS).
 */
final readonly class MarkerImage implements JsonSerializable
{
    /** @param  int|float  $size  Longest side, in pixels. */
    public function __construct(
        public string $url,
        public int|float $size = 40,
    ) {}

    /** @return array{url: string, size: int|float} */
    public function jsonSerialize(): array
    {
        return ['url' => $this->url, 'size' => $this->size];
    }
}
