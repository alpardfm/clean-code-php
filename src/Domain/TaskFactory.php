<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Factory for creating Task entities.
 * Single Responsibility: only creates task instances.
 * Extracted to keep entity creation logic in one place.
 */
final class TaskFactory
{
    /**
     * Create a new Task from a CreateTaskRequest. Pure function — no side effects.
     */
    public static function create(CreateTaskRequest $request): Task
    {
        $now = date('c');

        return new Task(
            id: self::generateId(),
            title: $request->title,
            description: $request->description,
            status: TaskStatus::Pending->value,
            createdAt: $now,
            updatedAt: $now,
        );
    }

    /**
     * Create an updated Task from an existing one — no mutation, avoids side effects.
     */
    public static function update(Task $existing, UpdateTaskRequest $request): Task
    {
        return new Task(
            id: $existing->id,
            title: $request->title,
            description: $request->description,
            status: $request->status,
            createdAt: $existing->createdAt,
            updatedAt: date('c'),
        );
    }

    /**
     * Generate a unique identifier.
     * Extracted as a separate method — single responsibility, easy to replace.
     */
    private static function generateId(): string
    {
        return uniqid('task_', true);
    }
}
