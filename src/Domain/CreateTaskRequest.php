<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Data needed to create a task.
 * Using a dedicated DTO instead of multiple function parameters
 * keeps function signatures clean (2 or fewer arguments).
 */
final readonly class CreateTaskRequest
{
    public function __construct(
        public string $title,
        public string $description = '',
    ) {}

    /**
     * Validate the request. Does one thing only: validation.
     *
     * @throws ValidationException
     */
    public function validate(): void
    {
        if (trim($this->title) === '') {
            throw new ValidationException('Task title cannot be empty');
        }
    }
}
