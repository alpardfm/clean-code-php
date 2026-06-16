<?php

declare(strict_types=1);

/**
 * Application entry point.
 *
 * Wires all dependencies together following the Dependency Inversion Principle.
 * High-level modules depend on abstractions (interfaces), not concrete implementations.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Config;
use App\Handler\TaskHandler;
use App\Repository\InMemoryTaskRepository;
use App\Server\Router;
use App\Service\TaskService;
use App\Shared\Logger;

// Dependency Injection: each layer receives its dependencies from outside.
$config = Config::load();
$logger = new Logger('CLEAN-CODE-PHP');

$taskRepository = new InMemoryTaskRepository();
$taskService = new TaskService($taskRepository, $logger);
$taskHandler = new TaskHandler($taskService);

$router = new Router($taskHandler, $logger);

$logger->info("Server starting on port {$config->port}");

$router->dispatch();
