<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

use OpenAfricaMaps\Laravel\Enums\TransportMode;

/** What the server can do. */
final readonly class Capabilities extends Data
{
    public string $version;

    /**
     * False when the operator switched it off; absent when this server does not know it.
     *
     * @var array<string, bool>
     */
    public array $features;

    /**
     * Travel modes with an engine of their own; null on older servers.
     *
     * @var list<TransportMode>|null
     */
    public ?array $modes;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->version = $fields->string('version');
        /** @var array<string, bool> $features */
        $features = $fields->array('features');
        $this->features = $features;
        $this->modes = isset($raw['modes'])
            ? array_values(array_filter(array_map(TransportMode::tryFrom(...), $fields->strings('modes'))))
            : null;
    }

    /** False too when this server does not know the feature. */
    public function supports(string $feature): bool
    {
        return $this->features[$feature] ?? false;
    }
}
