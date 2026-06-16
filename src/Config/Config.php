<?php

declare(strict_types=1);

namespace App\Config;

/**
 * Application configuration.
 *
 * Uses meaningful, pronounceable names — not abbreviations like 'p' or 'cfg_str'.
 * Single Responsibility: only handles configuration loading.
 */
final readonly class Config
{
    // Searchable, meaningful constant — no magic numbers.
    private const DEFAULT_PORT = 8000;

    public function __construct(
        public int $port,
    ) {}

    /**
     * Load configuration from environment variables with sensible defaults.
     * Default values defined in one place — not scattered across the codebase.
     */
    public static function load(): self
    {
        $port = (int) ($_ENV['APP_PORT'] ?? getenv('APP_PORT') ?: self::DEFAULT_PORT);

        return new self(port: $port);
    }
}
