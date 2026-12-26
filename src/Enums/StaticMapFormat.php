<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Enums;

enum StaticMapFormat: string
{
    case Svg = 'svg';
    case Png = 'png';
    case Webp = 'webp';
}
