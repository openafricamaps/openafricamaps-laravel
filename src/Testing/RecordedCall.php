<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Testing;

/** A call received by `OamFake`. */
final readonly class RecordedCall
{
    /**
     * @param  string  $name  Method of `OamClient`.
     * @param  array<string, mixed>  $parameters  What would have been sent: the query, or the body.
     */
    public function __construct(public string $name, public string $path, public array $parameters) {}
}
