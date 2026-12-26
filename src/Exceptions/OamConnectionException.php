<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Exceptions;

use RuntimeException;

/** The server could not be reached, or did not answer in time. */
final class OamConnectionException extends RuntimeException implements OamException {}
