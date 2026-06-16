<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Simple logger implementation.
 * Open/Closed: replace this with Monolog without modifying callers.
 */
final class Logger implements LoggerInterface
{
    public function __construct(
        private readonly string $prefix,
    ) {}

    public function info(string $message): void
    {
        $this->log('INFO', $message);
    }

    public function error(string $message): void
    {
        $this->log('ERROR', $message);
    }

    public function warn(string $message): void
    {
        $this->log('WARN', $message);
    }

    private function log(string $level, string $message): void
    {
        $timestamp = date('Y-m-d H:i:s');
        echo "[{$this->prefix}] {$timestamp} {$level}: {$message}" . PHP_EOL;
    }
}
