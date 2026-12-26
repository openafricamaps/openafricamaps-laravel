<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Enums\TransportMode;

/**
 * No engine for the requested mode answered and the result was computed for
 * another one: a truck may be sent on a road it cannot use.
 */
final readonly class ModeFallback extends Data
{
    /** Null when this version of the SDK does not know the mode. */
    public ?TransportMode $requested;

    /** Null when this version of the SDK does not know the mode. */
    public ?TransportMode $used;

    public string $message;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->requested = TransportMode::tryFrom($fields->maybeString('requested') ?? '');
        $this->used = TransportMode::tryFrom($fields->maybeString('used') ?? '');
        $this->message = $fields->string('message');
    }
}
