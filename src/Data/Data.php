<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Part of an answer. `$raw` is the JSON as received, with the fields that have
 * no property here.
 *
 * @implements Arrayable<string, mixed>
 */
abstract readonly class Data implements Arrayable, JsonSerializable
{
    /** @param  array<string, mixed>  $raw */
    public function __construct(public array $raw) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->raw;
    }
}
