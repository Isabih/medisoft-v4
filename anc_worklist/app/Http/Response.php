<?php

declare(strict_types=1);

namespace ANC\Http;

/**
 * JSON output. Every API response is JSON, including errors.
 */
final class Response
{
    public static function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
        );
    }

    /** @param array<string,mixed> $extra */
    public static function error(string $message, int $status = 400, array $extra = []): void
    {
        self::json(['error' => ['message' => $message, 'status' => $status] + $extra], $status);
    }
}
