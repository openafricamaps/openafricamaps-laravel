<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** Routes between two points, the best one first. */
final readonly class DirectionsResult extends Data
{
    /** @var list<Route> */
    public array $routes;

    public string $engine;

    /** Language of the instructions, set by `navigation()`. */
    public ?string $language;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->routes = $fields->list('routes', Route::class);
        $this->engine = $fields->string('engine');
        $this->language = $fields->maybeString('language');
    }
}
