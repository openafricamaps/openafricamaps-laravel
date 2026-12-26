<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use OpenAfricaMaps\Laravel\Data\Attribution;
use OpenAfricaMaps\Laravel\Data\Fields;
use OpenAfricaMaps\Laravel\Data\Meta;

/**
 * Every answer of the API: the data, and what the API says about it.
 *
 * @template-covariant T
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class OamResponse implements Arrayable, JsonSerializable
{
    public Meta $meta;

    /**
     * Sources to credit wherever the data is shown.
     *
     * @var list<Attribution>
     */
    public array $attribution;

    /** Quote it when reporting a problem to the operator of the API. */
    public ?string $requestId;

    /**
     * @param  T  $data
     * @param  array<string, mixed>  $raw  The answer as received.
     */
    public function __construct(public mixed $data, public array $raw)
    {
        $fields = new Fields($raw);
        $this->meta = $fields->maybe('meta', Meta::class) ?? new Meta([]);
        $this->attribution = $fields->list('attribution', Attribution::class);
        $this->requestId = $fields->maybeString('requestId');
    }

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
