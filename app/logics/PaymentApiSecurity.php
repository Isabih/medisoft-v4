<?php

declare(strict_types=1);

class PaymentApiSecurity
{
    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function requireStaff(array $allowedRoles = []): void
    {
        self::startSession();

        if (
            empty($_SESSION['valid_user']) ||
            empty($_SESSION['user_id'])
        ) {
            self::deny(401, 'Authentication required');
        }

        $role = strtolower(trim((string) ($_SESSION['post'] ?? '')));

        if ($allowedRoles && !in_array($role, $allowedRoles, true)) {
            self::deny(403, 'You are not authorized for this operation');
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();

        if (empty($_SESSION['payment_csrf_token'])) {
            $_SESSION['payment_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['payment_csrf_token'];
    }

    public static function requireCsrf(): void
    {
        self::startSession();

        $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (string) ($_SESSION['payment_csrf_token'] ?? '');

        if (
            $expected === '' ||
            $provided === '' ||
            !hash_equals($expected, $provided)
        ) {
            self::deny(403, 'Invalid payment security token');
        }
    }

    private static function deny(int $code, string $message): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode([
            'status' => 'error',
            'message' => $message,
        ]);

        exit;
    }
}
