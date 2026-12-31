<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Enums;

/** The ready-made icons, drawn inside the dot of a marker. */
enum MarkerIcon: string
{
    case Motorcycle = 'motorcycle';
    case Bicycle = 'bicycle';
    case Car = 'car';
    case Bus = 'bus';
    case Truck = 'truck';
    case Shop = 'shop';
    case Market = 'market';
    case Restaurant = 'restaurant';
    case Hotel = 'hotel';
    case Home = 'home';
    case Pharmacy = 'pharmacy';
    case Hospital = 'hospital';
    case School = 'school';
    case Bank = 'bank';
    case Fuel = 'fuel';
    case Garage = 'garage';
    case Package = 'package';
    case Person = 'person';
    case Flag = 'flag';
    case Star = 'star';
}
