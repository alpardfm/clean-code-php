<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Data needed to update a task.
 */
final readonly class UpdateTaskRequest
{
    public function __construct(
        public string $title,
        public string $description,
        public string $status,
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

        if (!TaskStatus::isValid($this->status)) {
            throw new ValidationException("Invalid task status: {$this->status}");
        }
    }
}
