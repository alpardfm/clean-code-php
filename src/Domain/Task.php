<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Task entity. Immutable (readonly) to avoid side effects.
 * Field names are clear — no redundant prefixes like taskTitle, taskStatus.
 */
final readonly class Task
{
    public function __construct(
        public string $id,
        public string $title,
        public string $description,
        public string $status,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    /**
     * Convert to array for JSON serialization.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
