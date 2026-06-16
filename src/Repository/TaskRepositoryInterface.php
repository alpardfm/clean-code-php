<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Task;

/**
 * Task persistence contract.
 *
 * Interface Segregation: consumers only depend on methods they actually use.
 * Dependency Inversion: service layer depends on this abstraction, not a concrete implementation.
 * Open/Closed: new implementations can be added without modifying existing code.
 */
interface TaskRepositoryInterface
{
    public function create(Task $task): void;

    public function findById(string $id): Task;

    /** @return Task[] */
    public function findAll(): array;

    public function update(Task $task): void;

    public function delete(string $id): void;
}
