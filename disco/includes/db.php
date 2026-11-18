<?php
// Discordant module database binding — same Medisoft database, via ../link.php
// (DB_HOST/DB_USER/DB_PASS/DB_NAME). Independent of the hivcare folder.

$__hostLink = __DIR__ . '/../../link.php';
if (!defined('DB_NAME') && is_file($__hostLink)) {
    require_once $__hostLink;
}
if (!defined('DB_HOST')) { define('DB_HOST', getenv('DB_HOST') ?: 'localhost'); }
if (!defined('DB_USER')) { define('DB_USER', getenv('DB_USER') ?: 'root'); }
if (!defined('DB_PASS')) { define('DB_PASS', getenv('DB_PASS') ?: ''); }
if (!defined('DB_NAME')) { define('DB_NAME', getenv('DB_NAME') ?: ''); }
if (!defined('DB_PORT')) { define('DB_PORT', getenv('DB_PORT') ?: '3306'); }

function prep_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function prep_json($payload, int $status = 200): void
{
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function prep_fail(string $message, int $status = 400): void
{
    prep_json(['ok' => false, 'error' => $message], $status);
}
