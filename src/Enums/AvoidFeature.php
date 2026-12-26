<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Enums;

enum AvoidFeature: string
{
    case Tolls = 'tolls';
    case Ferries = 'ferries';
    case Highways = 'highways';
    case Unpaved = 'unpaved';
}
