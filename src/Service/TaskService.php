<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\CreateTaskRequest;
use App\Domain\Task;
use App\Domain\TaskFactory;
use App\Domain\UpdateTaskRequest;
use App\Repository\TaskRepositoryInterface;
use App\Shared\LoggerInterface;

/**
 * Business logic layer for tasks.
 *
 * Single Responsibility: only orchestrates business rules, delegates persistence to repository.
 * Dependency Inversion: receives repository and logger via constructor injection (interfaces, not concrete).
 */
final class TaskService
{
    public function __construct(
        private readonly TaskRepositoryInterface $repository,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * Validate input and create a new task.
     * Each function does one thing at one level of abstraction.
     */
    public function createTask(CreateTaskRequest $request): Task
    {
        $request->validate();

        $task = TaskFactory::create($request);
        $this->repository->create($task);

        $this->logger->info("Task created: id={$task->id} title={$task->title}");

        return $task;
    }

    /**
     * Retrieve a single task — does one thing.
     */
    public function getTaskById(string $id): Task
    {
        return $this->repository->findById($id);
    }

    /**
     * Retrieve all tasks.
     *
     * @return Task[]
     */
    public function getAllTasks(): array
    {
        return $this->repository->findAll();
    }

    /**
     * Validate input, then update the task.
     * Separates validation from persistence — single responsibility at function level.
     */
    public function updateTask(string $id, UpdateTaskRequest $request): Task
    {
        $request->validate();

        $existing = $this->repository->findById($id);

        // Create updated task — no mutation of the original, avoids side effects.
        $updated = TaskFactory::update($existing, $request);
        $this->repository->update($updated);

        $this->logger->info("Task updated: id={$id}");

        return $updated;
    }

    /**
     * Remove a task by ID.
     */
    public function deleteTask(string $id): void
    {
        $this->repository->delete($id);
        $this->logger->info("Task deleted: id={$id}");
    }
}
