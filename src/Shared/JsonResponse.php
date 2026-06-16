<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * HTTP response utilities.
 * Each method does one thing: write a specific type of response.
 * Separated into success and error — no flags, no conditionals.
 */
final class JsonResponse
{
    /**
     * Write a JSON success response. Single responsibility: serialization and writing.
     */
    public static function success(int $statusCode, mixed $data = null): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');

        if ($data === null) {
            return;
        }

        echo json_encode([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Write an error JSON response. Separated from success — each does one thing.
     */
    public static function error(int $statusCode, string $message): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');

        echo json_encode([
            'success' => false,
            'error' => $message,
        ]);
    }
}
