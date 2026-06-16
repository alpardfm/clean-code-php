<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Domain\CreateTaskRequest;
use App\Domain\TaskNotFoundException;
use App\Domain\TaskStatus;
use App\Domain\UpdateTaskRequest;
use App\Domain\ValidationException;
use App\Repository\InMemoryTaskRepository;
use App\Service\TaskService;
use App\Shared\Logger;
use App\Shared\LoggerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for TaskService.
 *
 * Single concept per test — each test tests ONE scenario only.
 * Tests are isolated — each gets a fresh service instance, no shared mutable state.
 */
final class TaskServiceTest extends TestCase
{
    // --- CreateTask tests ---

    /** Single concept: only tests the happy path of creation. */
    public function testCreateTaskWithValidInput(): void
    {
        $service = $this->createTaskService();

        $request = new CreateTaskRequest(title: 'Write unit tests', description: 'Cover all methods');
        $task = $service->createTask($request);

        $this->assertSame('Write unit tests', $task->title);
        $this->assertSame('Cover all methods', $task->description);
        $this->assertSame(TaskStatus::Pending->value, $task->status);
        $this->assertNotEmpty($task->id);
        $this->assertNotEmpty($task->createdAt);
    }

    /** Single concept: only tests validation error for empty title. */
    public function testCreateTaskThrowsValidationErrorForEmptyTitle(): void
    {
        $service = $this->createTaskService();

        $this->expectException(ValidationException::class);

        $request = new CreateTaskRequest(title: '', description: 'Should fail');
        $service->createTask($request);
    }

    /** Single concept: whitespace-only title. */
    public function testCreateTaskThrowsValidationErrorForWhitespaceTitle(): void
    {
        $service = $this->createTaskService();

        $this->expectException(ValidationException::class);

        $request = new CreateTaskRequest(title: '   ', description: 'Should fail');
        $service->createTask($request);
    }

    // --- GetTaskById tests ---

    public function testGetTaskByIdReturnsTaskWhenExists(): void
    {
        $service = $this->createTaskService();
        $created = $service->createTask(new CreateTaskRequest(title: 'Find me'));

        $found = $service->getTaskById($created->id);

        $this->assertSame($created->id, $found->id);
        $this->assertSame('Find me', $found->title);
    }

    public function testGetTaskByIdThrowsNotFoundWhenTaskDoesNotExist(): void
    {
        $service = $this->createTaskService();

        $this->expectException(TaskNotFoundException::class);

        $service->getTaskById('nonexistent-id');
    }

    // --- GetAllTasks tests ---

    public function testGetAllTasksReturnsEmptyArrayWhenNoTasks(): void
    {
        $service = $this->createTaskService();

        $tasks = $service->getAllTasks();

        $this->assertSame([], $tasks);
    }

    public function testGetAllTasksReturnsAllCreatedTasks(): void
    {
        $service = $this->createTaskService();
        $service->createTask(new CreateTaskRequest(title: 'Task 1'));
        $service->createTask(new CreateTaskRequest(title: 'Task 2'));

        $tasks = $service->getAllTasks();

        $this->assertCount(2, $tasks);
    }

    // --- UpdateTask tests ---

    public function testUpdateTaskWithValidInput(): void
    {
        $service = $this->createTaskService();
        $created = $service->createTask(new CreateTaskRequest(title: 'Original'));

        $updateRequest = new UpdateTaskRequest(
            title: 'Updated',
            description: 'New description',
            status: TaskStatus::InProgress->value,
        );
        $updated = $service->updateTask($created->id, $updateRequest);

        $this->assertSame('Updated', $updated->title);
        $this->assertSame('New description', $updated->description);
        $this->assertSame(TaskStatus::InProgress->value, $updated->status);
        $this->assertSame($created->id, $updated->id);
    }

    public function testUpdateTaskThrowsValidationErrorForInvalidStatus(): void
    {
        $service = $this->createTaskService();
        $created = $service->createTask(new CreateTaskRequest(title: 'Task'));

        $this->expectException(ValidationException::class);

        $updateRequest = new UpdateTaskRequest(
            title: 'Updated',
            description: 'Desc',
            status: 'invalid_status',
        );
        $service->updateTask($created->id, $updateRequest);
    }

    public function testUpdateTaskThrowsNotFoundWhenTaskDoesNotExist(): void
    {
        $service = $this->createTaskService();

        $this->expectException(TaskNotFoundException::class);

        $updateRequest = new UpdateTaskRequest(
            title: 'Updated',
            description: 'Desc',
            status: TaskStatus::Pending->value,
        );
        $service->updateTask('nonexistent', $updateRequest);
    }

    // --- DeleteTask tests ---

    public function testDeleteTaskRemovesExistingTask(): void
    {
        $service = $this->createTaskService();
        $created = $service->createTask(new CreateTaskRequest(title: 'Delete me'));

        $service->deleteTask($created->id);

        $this->expectException(TaskNotFoundException::class);
        $service->getTaskById($created->id);
    }

    public function testDeleteTaskThrowsNotFoundWhenTaskDoesNotExist(): void
    {
        $service = $this->createTaskService();

        $this->expectException(TaskNotFoundException::class);

        $service->deleteTask('nonexistent');
    }

    // --- Helper: creates a fresh service for each test. No shared state. ---

    private function createTaskService(): TaskService
    {
        $repository = new InMemoryTaskRepository();
        $logger = $this->createSilentLogger();
        return new TaskService($repository, $logger);
    }

    private function createSilentLogger(): LoggerInterface
    {
        return new class implements LoggerInterface {
            public function info(string $message): void {}
            public function error(string $message): void {}
            public function warn(string $message): void {}
        };
    }
}
