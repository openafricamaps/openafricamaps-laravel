<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Enums;

/** `White`, `Grayscale` and `Black` need a Protomaps basemap: see `mapStyles()`. */
enum MapTheme: string
{
    case Light = 'light';
    case Dark = 'dark';
    case White = 'white';
    case Grayscale = 'grayscale';
    case Black = 'black';

    public function isDark(): bool
    {
        return $this === self::Dark || $this === self::Black;
    }
}
