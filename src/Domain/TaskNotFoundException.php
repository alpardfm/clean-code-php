<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Domain error: task not found. Explicit, typed, and testable.
 */
final class TaskNotFoundException extends \RuntimeException
{
    public function __construct(string $taskId)
    {
        parent::__construct("Task not found: {$taskId}");
    }
}
