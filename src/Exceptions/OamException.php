<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Exceptions;

use Throwable;

/** Every failed call: refused by the API, or never answered. */
interface OamException extends Throwable {}
