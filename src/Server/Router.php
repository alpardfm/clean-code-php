<?php

declare(strict_types=1);

namespace App\Server;

use App\Handler\TaskHandler;
use App\Shared\JsonResponse;
use App\Shared\LoggerInterface;

/**
 * HTTP router. Single Responsibility: maps URL paths to handlers.
 * No business logic here — only routing.
 */
final class Router
{
    public function __construct(
        private readonly TaskHandler $taskHandler,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * Dispatch the current request to the appropriate handler.
     * Function does one thing: routing.
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        $this->logger->info("{$method} {$path}");

        if ($path === '/health') {
            $this->handleHealth();
            return;
        }

        if ($path === '/tasks') {
            $this->taskHandler->handleTasks($method);
            return;
        }

        if (preg_match('#^/tasks/(.+)$#', $path, $matches)) {
            $taskId = $matches[1];
            $this->taskHandler->handleTaskById($method, $taskId);
            return;
        }

        JsonResponse::error(404, 'Not found');
    }

    /**
     * Simple health check — function does one thing.
     */
    private function handleHealth(): void
    {
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode(['status' => 'healthy']);
    }
}
