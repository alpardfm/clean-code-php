# 🧹 Clean Code PHP

A simple REST API (Task Manager) built in PHP that adopts **all principles** from [clean-code-javascript](https://github.com/ryanmcdermott/clean-code-javascript) by Robert C. Martin, adapted to PHP idioms.

Zero framework dependencies. Pure PHP 8.1+ with PHPUnit for testing. This project serves as a practical reference for writing clean, readable, and maintainable PHP code.

## Table of Contents

1. [Quick Start](#quick-start)
2. [Project Structure](#project-structure)
3. [API Endpoints](#api-endpoints)
4. [Clean Code Principles Applied](#clean-code-principles-applied)
   - [Variables](#1-variables)
   - [Functions](#2-functions)
   - [Objects and Data Structures](#3-objects-and-data-structures)
   - [Classes](#4-classes)
   - [SOLID](#5-solid)
   - [Testing](#6-testing)
   - [Concurrency](#7-concurrency)
   - [Error Handling](#8-error-handling)
   - [Formatting](#9-formatting)
   - [Comments](#10-comments)

---

## Quick Start

```bash
# Install dependencies
make install

# Run the server
make run

# Run tests
make test

# Test with curl
curl -X POST http://localhost:8000/tasks \
  -H "Content-Type: application/json" \
  -d '{"title":"Learn Clean Code","description":"Read and practice"}'

curl http://localhost:8000/tasks
```

---

## Project Structure

```
clean-code-php/
├── public/
│   └── index.php                       # Entry point — wires dependencies
├── src/
│   ├── Config/
│   │   └── Config.php                  # Configuration loading
│   ├── Domain/
│   │   ├── Task.php                    # Task entity (readonly)
│   │   ├── TaskStatus.php              # Status enum
│   │   ├── TaskFactory.php             # Entity creation (no mutation)
│   │   ├── CreateTaskRequest.php       # Create DTO + validation
│   │   ├── UpdateTaskRequest.php       # Update DTO + validation
│   │   ├── TaskNotFoundException.php   # Domain error
│   │   └── ValidationException.php     # Domain error
│   ├── Handler/
│   │   └── TaskHandler.php             # HTTP handlers (transport layer)
│   ├── Repository/
│   │   ├── TaskRepositoryInterface.php # Repository contract
│   │   └── InMemoryTaskRepository.php  # In-memory implementation
│   ├── Server/
│   │   └── Router.php                  # HTTP routing
│   ├── Service/
│   │   └── TaskService.php             # Business logic
│   └── Shared/
│       ├── LoggerInterface.php         # Logger contract
│       ├── Logger.php                  # Logger implementation
│       └── JsonResponse.php            # Response helpers
├── tests/
│   └── Service/
│       └── TaskServiceTest.php         # Unit tests
├── .gitignore
├── composer.json
├── Makefile
├── phpunit.xml
└── README.md
```

---

## API Endpoints

| Method | Path         | Description      |
|--------|--------------|------------------|
| GET    | /health      | Health check     |
| GET    | /tasks       | List all tasks   |
| POST   | /tasks       | Create a task    |
| GET    | /tasks/{id}  | Get task by ID   |
| PUT    | /tasks/{id}  | Update a task    |
| DELETE | /tasks/{id}  | Delete a task    |

---

## Clean Code Principles Applied

### 1. Variables

> **Reference**: [clean-code-javascript#variables](https://github.com/ryanmcdermott/clean-code-javascript#variables)

#### ✅ Meaningful and pronounceable names

```php
// ❌ Bad
class T {
    public string $s;
    public string $d;
    public string $st;
}

// ✅ Good — as used in Domain/Task.php
final readonly class Task {
    public string $id;
    public string $title;
    public string $description;
    public string $status;
    public string $createdAt;
    public string $updatedAt;
}
```

#### ✅ Same vocabulary for the same type

All task operations consistently use `Task` in naming: `createTask`, `getTaskById`, `updateTask`, `deleteTask`.

#### ✅ Searchable names (no magic strings/numbers)

```php
// ❌ Bad
$task->status = 'p';
$server = new HTTPServer('', 8000);

// ✅ Good — as used in Domain/TaskStatus.php & Config/Config.php
enum TaskStatus: string {
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}

private const DEFAULT_PORT = 8000;
```

#### ✅ Explanatory variables

```php
// ❌ Bad
if (preg_match('#^/tasks/(.+)$#', $path, $m)) { handle($m[1]); }

// ✅ Good — as used in Server/Router.php
if (preg_match('#^/tasks/(.+)$#', $path, $matches)) {
    $taskId = $matches[1];
    $this->taskHandler->handleTaskById($method, $taskId);
}
```

#### ✅ No redundant context

```php
// ❌ Bad
class Task {
    public string $taskId;
    public string $taskTitle;
    public string $taskStatus;
}

// ✅ Good — class name already provides context
class Task {
    public string $id;
    public string $title;
    public string $status;
}
```

#### ✅ Default parameters

```php
// ✅ Good — as used in Domain/CreateTaskRequest.php
final readonly class CreateTaskRequest {
    public function __construct(
        public string $title,
        public string $description = '',  // Default value, clean
    ) {}
}
```

---

### 2. Functions

> **Reference**: [clean-code-javascript#functions](https://github.com/ryanmcdermott/clean-code-javascript#functions)

#### ✅ Minimal function arguments (use DTOs)

```php
// ❌ Bad
function createTask(string $title, string $description, string $status, int $priority): Task

// ✅ Good — as used in Service/TaskService.php
public function createTask(CreateTaskRequest $request): Task
```

#### ✅ Functions do one thing

Each method has a single responsibility:
- `validate()` → only validates
- `TaskFactory::create()` → only builds entity
- `JsonResponse::success()` → only writes JSON
- `JsonResponse::error()` → only writes error
- `parseJsonBody()` → only parses body
- `handleServiceError()` → only maps errors to HTTP

#### ✅ Function names say what they do

```php
// ❌ Bad
function process($data) { ... }

// ✅ Good
public function createTask(CreateTaskRequest $request): Task
public function getTaskById(string $id): Task
public static function success(int $statusCode, mixed $data): void
```

#### ✅ One level of abstraction per function

```php
// ✅ Good — Service/TaskService.php
public function createTask(CreateTaskRequest $request): Task {
    $request->validate();                    // Delegate validation
    $task = TaskFactory::create($request);   // Delegate entity creation
    $this->repository->create($task);        // Delegate persistence
    $this->logger->info("...");              // Delegate logging
    return $task;
}
```

#### ✅ Remove duplicate code (DRY)

Response writing centralized in `JsonResponse`. Error mapping in `handleServiceError()`.

#### ✅ Don't use flags as parameters

```php
// ❌ Bad
function handleRequest(string $method, bool $isCreate): void

// ✅ Good — separate methods per action
private function createTask(): void { ... }
private function getAllTasks(): void { ... }
private function getTaskById(string $taskId): void { ... }
```

#### ✅ Avoid side effects

```php
// ❌ Bad — mutates the original
$task->title = $newTitle;

// ✅ Good — as used in Domain/TaskFactory.php: creates NEW readonly object
public static function update(Task $existing, UpdateTaskRequest $request): Task {
    return new Task(
        id: $existing->id,
        title: $request->title,
        description: $request->description,
        status: $request->status,
        createdAt: $existing->createdAt,
        updatedAt: date('c'),
    );
}
```

#### ✅ Don't write to globals

No global variables. All state encapsulated in class instances and injected via constructors.

#### ✅ Encapsulate conditionals

```php
// ❌ Bad
if (in_array($status, ['pending', 'in_progress', 'completed'])) { ... }

// ✅ Good — Domain/TaskStatus.php
public static function isValid(string $status): bool {
    return self::tryFrom($status) !== null;
}
```

#### ✅ Avoid negative conditionals

```php
// ❌ Bad
if (!$this->isInvalidStatus($status)) { ... }

// ✅ Good
if (TaskStatus::isValid($request->status)) { ... }
```

---

### 3. Objects and Data Structures

> **Reference**: [clean-code-javascript#objects-and-data-structures](https://github.com/ryanmcdermott/clean-code-javascript#objects-and-data-structures)

#### ✅ Encapsulation via private properties

```php
// ✅ Good — Repository/InMemoryTaskRepository.php
final class InMemoryTaskRepository implements TaskRepositoryInterface {
    /** @var array<string, Task> Private state — encapsulated */
    private array $tasks = [];
}
```

#### ✅ Immutable data with readonly classes

```php
// ✅ Good — Domain/Task.php
final readonly class Task {
    public function __construct(
        public string $id,
        public string $title,
        ...
    ) {}
}
// $task->title = "new"; → Error! Cannot modify readonly property
```

---

### 4. Classes

> **Reference**: [clean-code-javascript#classes](https://github.com/ryanmcdermott/clean-code-javascript#classes)

#### ✅ Proper class inheritance for domain errors

```php
// ✅ Good — extends Exception properly (valid "is-a" relationship)
final class TaskNotFoundException extends \RuntimeException { ... }
final class ValidationException extends \InvalidArgumentException { ... }
```

#### ✅ Prefer composition over inheritance

```php
// ✅ Good — composition via constructor injection
final class TaskService {
    public function __construct(
        private readonly TaskRepositoryInterface $repository,  // HAS-A
        private readonly LoggerInterface $logger,              // HAS-A
    ) {}
}
```

No deep class hierarchies. Service HAS-A repository and logger (not IS-A).

#### ✅ Use PHP 8.1+ features (enums, readonly, match)

Modern PHP features used idiomatically: `enum`, `readonly class`, `match` expressions, named arguments, constructor property promotion.

---

### 5. SOLID

> **Reference**: [clean-code-javascript#solid](https://github.com/ryanmcdermott/clean-code-javascript#solid)

#### ✅ Single Responsibility Principle (SRP)

| Class/Module    | Responsibility                          |
|----------------|-----------------------------------------|
| `TaskHandler`  | HTTP concerns (decode/encode, routing)  |
| `TaskService`  | Business logic & orchestration          |
| `InMemoryTaskRepository` | Data persistence             |
| `Task`, `TaskStatus` | Entity definitions & domain rules |
| `TaskFactory`  | Entity creation logic                   |
| `Router`       | HTTP routing                            |
| `Config`       | Configuration loading                   |
| `JsonResponse` | Response serialization                  |

Each class has exactly one reason to change.

#### ✅ Open/Closed Principle (OCP)

```php
// OPEN for extension — add new repository without modifying service:
final class PostgresTaskRepository implements TaskRepositoryInterface {
    public function create(Task $task): void { /* INSERT INTO ... */ }
    public function findById(string $id): Task { /* SELECT ... */ }
    // ... implement all interface methods
}
// Swap in index.php — TaskService remains unchanged.
```

#### ✅ Liskov Substitution Principle (LSP)

Any `TaskRepositoryInterface` implementation can replace `InMemoryTaskRepository` without breaking the service. The service only knows about the interface contract.

#### ✅ Interface Segregation Principle (ISP)

Interfaces are kept lean:

```php
interface TaskRepositoryInterface {
    public function create(Task $task): void;
    public function findById(string $id): Task;
    public function findAll(): array;
    public function update(Task $task): void;
    public function delete(string $id): void;
}

interface LoggerInterface {
    public function info(string $message): void;
    public function error(string $message): void;
    public function warn(string $message): void;
}
```

#### ✅ Dependency Inversion Principle (DIP)

```php
// index.php — high-level module wires abstractions
$taskRepository = new InMemoryTaskRepository();              // concrete
$taskService = new TaskService($taskRepository, $logger);    // receives interface
$taskHandler = new TaskHandler($taskService);                 // receives abstraction
```

High-level modules depend on interfaces, not concrete implementations.

---

### 6. Testing

> **Reference**: [clean-code-javascript#testing](https://github.com/ryanmcdermott/clean-code-javascript#testing)

#### ✅ Single concept per test

```php
public function testCreateTaskWithValidInput(): void { ... }
public function testCreateTaskThrowsValidationErrorForEmptyTitle(): void { ... }
public function testGetTaskByIdReturnsTaskWhenExists(): void { ... }
public function testGetTaskByIdThrowsNotFoundWhenTaskDoesNotExist(): void { ... }
```

#### ✅ Tests are isolated — no shared mutable state

```php
// Each test creates its own fresh service instance
private function createTaskService(): TaskService {
    $repository = new InMemoryTaskRepository();  // Fresh per test
    $logger = $this->createSilentLogger();
    return new TaskService($repository, $logger);
}
```

#### ✅ Descriptive test names

Test names read like documentation: `testUpdateTaskThrowsValidationErrorForInvalidStatus`.

---

### 7. Concurrency

> **Reference**: [clean-code-javascript#concurrency](https://github.com/ryanmcdermott/clean-code-javascript#concurrency)

PHP's request model is inherently single-threaded per request, but the principles still apply:

#### ✅ No callback-style patterns

Code uses straightforward synchronous patterns — clean and readable. No deeply nested callback chains.

#### ✅ Clean request lifecycle

Each request gets a fresh set of objects (via PHP's shared-nothing architecture), preventing shared mutable state issues between requests.

---

### 8. Error Handling

> **Reference**: [clean-code-javascript#error-handling](https://github.com/ryanmcdermott/clean-code-javascript#error-handling)

#### ✅ Don't ignore caught exceptions

```php
// ❌ Bad
try { riskyOperation(); }
catch (\Exception $e) { /* silently swallowed */ }

// ✅ Good — as used in Handler/TaskHandler.php
try {
    $task = $this->taskService->createTask($request);
    JsonResponse::success(201, $task->toArray());
} catch (ValidationException | TaskNotFoundException $e) {
    self::handleServiceError($e);  // Properly handled
}
```

#### ✅ Custom exception classes for domain errors

```php
// ✅ Good — typed exceptions enable instanceof checks
match (true) {
    $error instanceof TaskNotFoundException => JsonResponse::error(404, $error->getMessage()),
    $error instanceof ValidationException => JsonResponse::error(400, $error->getMessage()),
    default => JsonResponse::error(500, 'Internal server error'),
};
```

#### ✅ Exceptions are never swallowed

Every `catch` block transforms the error into an HTTP response. No empty catch blocks.

---

### 9. Formatting

> **Reference**: [clean-code-javascript#formatting](https://github.com/ryanmcdermott/clean-code-javascript#formatting)

#### ✅ Consistent formatting

Follows PSR-12 conventions. Use PHP-CS-Fixer or Pint to automate — no debates.

#### ✅ Consistent naming (PHP conventions)

- Constants/Enums: `DEFAULT_PORT`, `TaskStatus::Pending`
- Methods: `createTask`, `getTaskById` (camelCase)
- Classes: `TaskService`, `InMemoryTaskRepository` (PascalCase)
- Properties: `$taskService`, `$repository` (camelCase)
- Files: PascalCase matching class name (`TaskService.php`)

#### ✅ Caller and callee are close

In `Handler/TaskHandler.php`, helper methods (`parseJsonBody`, `handleServiceError`) are placed directly below the handler methods that use them.

---

### 10. Comments

> **Reference**: [clean-code-javascript#comments](https://github.com/ryanmcdermott/clean-code-javascript#comments)

#### ✅ PHPDoc explains WHY, not WHAT

```php
/**
 * Task persistence contract.
 *
 * Interface Segregation: consumers only depend on methods they actually use.
 * Dependency Inversion: service layer depends on this abstraction.
 */
interface TaskRepositoryInterface { ... }
```

#### ✅ No commented-out code

Zero instances of commented-out code in the entire project.

#### ✅ No journal comments

No changelog comments — that's what `git log` is for.

#### ✅ No positional markers

No `// ========== SECTION ==========` noise. Class and method structure speaks for itself.

---

## Summary Table

| Principle | Where Applied |
|-----------|---------------|
| Meaningful names | All class properties, methods, variables |
| Searchable names | `TaskStatus` enum, `DEFAULT_PORT` constant |
| No magic numbers | Named constants, enum values |
| Default parameters | `CreateTaskRequest($description = '')` |
| Functions do one thing | Every method across all layers |
| Minimal arguments | DTO classes instead of multiple params |
| No flags as params | Separate handler methods per HTTP verb |
| No side effects | `readonly` classes, `TaskFactory` creates new instances |
| No globals | All state in class instances, injected via constructors |
| Encapsulate conditionals | `TaskStatus::isValid()`, `handleServiceError()` |
| Composition over inheritance | DI via constructor, no deep class chains |
| Private members | `private` properties (`$tasks`, `$repository`) |
| SRP | One class = one responsibility |
| OCP | New repo implementations without modifying service |
| LSP | Any interface implementer is substitutable |
| ISP | Small, focused interfaces |
| DIP | Constructors accept interfaces |
| Single concept per test | One assertion scenario per test method |
| Never ignore errors | Every catch block handles properly |
| Custom exception types | `TaskNotFoundException`, `ValidationException` |
| Consistent formatting | PSR-12, camelCase, PascalCase conventions |
| Comments explain why | Design decisions documented, not obvious code |
| No dead code | Zero commented-out or unused code |

---

## Design Decisions

1. **Zero framework** — Pure PHP 8.1+ with built-in server. Demonstrates that clean code doesn't require Laravel/Symfony.
2. **`readonly` classes** — Immutability by default prevents accidental side effects.
3. **PHP 8.1 enums** — Type-safe status values, no more magic strings.
4. **`match` expressions** — Cleaner than switch/case, no fall-through bugs.
5. **Constructor property promotion** — Less boilerplate, more readable.
6. **Named arguments** — Self-documenting constructor calls.
7. **`final` classes** — Composition over inheritance enforced by default.

---

## Inspired By

- [clean-code-javascript](https://github.com/ryanmcdermott/clean-code-javascript) by Ryan McDermott
- [Clean Code](https://www.amazon.com/Clean-Code-Handbook-Software-Craftsmanship/dp/0132350882) by Robert C. Martin
- [PSR-12](https://www.php-fig.org/psr/psr-12/) — PHP Coding Style Guide
- [PHP The Right Way](https://phptherightway.com/)

## License

MIT
