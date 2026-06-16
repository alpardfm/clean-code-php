<?php

declare(strict_types=1);

namespace App\Handler;

use App\Domain\CreateTaskRequest;
use App\Domain\TaskNotFoundException;
use App\Domain\UpdateTaskRequest;
use App\Domain\ValidationException;
use App\Service\TaskService;
use App\Shared\JsonResponse;

/**
 * HTTP handler for task operations.
 *
 * Single Responsibility: only deals with HTTP concerns (decode request, encode response).
 * Business logic is delegated to the service layer.
 * Dependency Inversion: receives service from outside.
 */
final class TaskHandler
{
    public function __construct(
        private readonly TaskService $taskService,
    ) {}

    /**
     * Route to the appropriate handler for /tasks.
     * Avoids flags as parameters — uses separate methods per HTTP verb.
     */
    public function handleTasks(string $method): void
    {
        match ($method) {
            'GET' => $this->getAllTasks(),
            'POST' => $this->createTask(),
            default => JsonResponse::error(405, 'Method not allowed'),
        };
    }

    /**
     * Route individual task operations by method.
     */
    public function handleTaskById(string $method, string $taskId): void
    {
        match ($method) {
            'GET' => $this->getTaskById($taskId),
            'PUT' => $this->updateTask($taskId),
            'DELETE' => $this->deleteTask($taskId),
            default => JsonResponse::error(405, 'Method not allowed'),
        };
    }

    // --- Each handler method does one thing only ---

    private function createTask(): void
    {
        $body = self::parseJsonBody();
        if ($body === null) {
            JsonResponse::error(400, 'Invalid request body');
            return;
        }

        try {
            $request = new CreateTaskRequest(
                title: $body['title'] ?? '',
                description: $body['description'] ?? '',
            );
            $task = $this->taskService->createTask($request);
            JsonResponse::success(201, $task->toArray());
        } catch (ValidationException | TaskNotFoundException $e) {
            self::handleServiceError($e);
        }
    }

    private function getAllTasks(): void
    {
        $tasks = $this->taskService->getAllTasks();
        $data = array_map(fn($task) => $task->toArray(), $tasks);
        JsonResponse::success(200, $data);
    }

    private function getTaskById(string $taskId): void
    {
        try {
            $task = $this->taskService->getTaskById($taskId);
            JsonResponse::success(200, $task->toArray());
        } catch (TaskNotFoundException $e) {
            self::handleServiceError($e);
        }
    }

    private function updateTask(string $taskId): void
    {
        $body = self::parseJsonBody();
        if ($body === null) {
            JsonResponse::error(400, 'Invalid request body');
            return;
        }

        try {
            $request = new UpdateTaskRequest(
                title: $body['title'] ?? '',
                description: $body['description'] ?? '',
                status: $body['status'] ?? '',
            );
            $task = $this->taskService->updateTask($taskId, $request);
            JsonResponse::success(200, $task->toArray());
        } catch (ValidationException | TaskNotFoundException $e) {
            self::handleServiceError($e);
        }
    }

    private function deleteTask(string $taskId): void
    {
        try {
            $this->taskService->deleteTask($taskId);
            JsonResponse::success(204);
        } catch (TaskNotFoundException $e) {
            self::handleServiceError($e);
        }
    }

    // --- Helper functions (kept close to their callers) ---

    /**
     * Parse JSON from request body. Single responsibility: body parsing only.
     */
    private static function parseJsonBody(): ?array
    {
        $raw = file_get_contents('php://input');
        if ($raw === '' || $raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Map service errors to HTTP responses.
     * Encapsulates conditional logic — caller doesn't need to know the mapping.
     */
    private static function handleServiceError(\Throwable $error): void
    {
        match (true) {
            $error instanceof TaskNotFoundException => JsonResponse::error(404, $error->getMessage()),
            $error instanceof ValidationException => JsonResponse::error(400, $error->getMessage()),
            default => JsonResponse::error(500, 'Internal server error'),
        };
    }
}
