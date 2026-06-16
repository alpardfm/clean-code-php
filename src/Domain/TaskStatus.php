<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Task status enum. Searchable, meaningful constants — no magic strings.
 * Avoids scattered "pending", "in_progress" strings throughout the codebase.
 */
enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    /**
     * Check if a string is a valid status.
     * Encapsulates conditional logic — avoids negative conditionals.
     * We check "is valid" not "is not invalid".
     */
    public static function isValid(string $status): bool
    {
        return self::tryFrom($status) !== null;
    }
}
