<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Domain error: validation failed. Explicit, typed, and testable.
 */
final class ValidationException extends \InvalidArgumentException
{
}
