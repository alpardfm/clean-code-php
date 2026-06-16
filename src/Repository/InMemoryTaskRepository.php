<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Task;
use App\Domain\TaskNotFoundException;

/**
 * In-memory implementation of TaskRepositoryInterface.
 *
 * Open/Closed Principle: we can add PostgresTaskRepository, RedisTaskRepository etc.
 * without modifying existing code — just implement the interface.
 * Liskov Substitution: any implementation can replace this without breaking the service.
 */
final class InMemoryTaskRepository implements TaskRepositoryInterface
{
    /** @var array<string, Task> Private state — encapsulated. */
    private array $tasks = [];

    /**
     * Store a new task.
     */
    public function create(Task $task): void
    {
        $this->tasks[$task->id] = $task;
    }

    /**
     * Retrieve a task by ID.
     * Returns a domain error when not found — explicit error handling, never ignored.
     */
    public function findById(string $id): Task
    {
        if (!isset($this->tasks[$id])) {
            throw new TaskNotFoundException($id);
        }

        return $this->tasks[$id];
    }

    /**
     * Return all tasks as a new array — no shared mutable state exposed.
     *
     * @return Task[]
     */
    public function findAll(): array
    {
        return array_values($this->tasks);
    }

    /**
     * Replace an existing task. Throws if the task does not exist.
     */
    public function update(Task $task): void
    {
        if (!isset($this->tasks[$task->id])) {
            throw new TaskNotFoundException($task->id);
        }

        $this->tasks[$task->id] = $task;
    }

    /**
     * Remove a task by ID. Throws if not found.
     */
    public function delete(string $id): void
    {
        if (!isset($this->tasks[$id])) {
            throw new TaskNotFoundException($id);
        }

        unset($this->tasks[$id]);
    }
}
