<?php
declare(strict_types=1);

require_once __DIR__ . '/GinjaClient.php';

final class Api
{
    /** Every Eden endpoint: JSON POST from a logged-in Medisoft user only. */
    public static function boot(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            self::fail('Only POST requests are allowed.', 405);
        }
        if (empty($_SESSION['user_id'])) {
            self::fail('Not logged in.', 401);
        }
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
            self::fail('Content-Type must be application/json.', 415);
        }
    }

    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        $d = json_decode($raw === false ? '' : $raw, true);
        if (!is_array($d)) {
            self::fail('Request body must be a JSON object.', 400);
        }
        return $d;
    }

    public static function ok(array $data, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode(['status' => 'success'] + $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function fail(string $message, int $status = 400): never
    {
        http_response_code($status);
        echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function handle(Throwable $e): never
    {
        if ($e instanceof GinjaException) {
            self::fail($e->getMessage(), $e->httpStatus());
        }
        if ($e instanceof InvalidArgumentException) {
            self::fail($e->getMessage(), 422);
        }
        error_log('[Eden] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        self::fail('Eden Care integration error. Contact the administrator.', 500);
    }

    /** First non-null value found at any of the dotted paths. */
    public static function pick(array $data, array $paths): mixed
    {
        foreach ($paths as $path) {
            $cur = $data;
            foreach (explode('.', $path) as $key) {
                if (!is_array($cur) || !array_key_exists($key, $cur)) {
                    continue 2;
                }
                $cur = $cur[$key];
            }
            if ($cur !== null && $cur !== '') {
                return $cur;
            }
        }
        return null;
    }
}
