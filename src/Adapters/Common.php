<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Adapters;

use OpenAfricaMaps\Laravel\Coordinate;
use OpenAfricaMaps\Laravel\Data\GeocodeResult;

/** @internal */
final class Common
{
    /**
     * Google and Mapbox results always have a position; ours may not.
     *
     * @param  iterable<GeocodeResult>  $items
     * @return list<array{GeocodeResult, Coordinate}>
     */
    public static function located(iterable $items): array
    {
        $located = [];
        foreach ($items as $item) {
            if ($item->location !== null) {
                $located[] = [$item, $item->location];
            }
        }

        return $located;
    }

    /** "pt-BR" → "pt": the API names languages without their region. */
    public static function language(?string $tag): ?string
    {
        return $tag === null ? null : (strtolower((string) preg_replace('/[-_].*$/s', '', $tag)) ?: null);
    }

    /**
     * Without the fields that have no value.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public static function known(array $fields): array
    {
        return array_filter($fields, static fn (mixed $value): bool => $value !== null);
    }
}
