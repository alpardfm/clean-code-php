<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Logger contract. Interface Segregation: only the methods actually needed.
 * Open/Closed: swap for Monolog or any PSR-3 logger without modifying consumers.
 */
interface LoggerInterface
{
    public function info(string $message): void;

    public function error(string $message): void;

    public function warn(string $message): void;
}
