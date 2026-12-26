<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Enums;

/** Not every server has an engine for each mode: see `Meta::$modeFallback`. */
enum TransportMode: string
{
    case Driving = 'driving';
    case Motorcycle = 'motorcycle';
    case Tricycle = 'tricycle';
    case Truck = 'truck';
    case Walking = 'walking';
    case Cycling = 'cycling';
}
