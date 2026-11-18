<?php
/** CLI harness for cancer module smoke tests. Uses nyanza_*_cancertest or CANCER_TEST_DB. */
error_reporting(E_ALL);
ini_set('display_errors', '1');
$ROOT = realpath(__DIR__ . '/../..');

$T = ['pass' => 0, 'fail' => 0];
function ok(bool $cond, string $msg): void
{
    global $T;
    if ($cond) {
        $T['pass']++;
        echo "  PASS $msg\n";
    } else {
        $T['fail']++;
        echo "  FAIL $msg\n";
    }
}
function throws(callable $fn, string $msg, string $needle = ''): void
{
    try {
        $fn();
        ok(false, "$msg (no exception)");
    } catch (Throwable $e) {
        ok($needle === '' || stripos($e->getMessage(), $needle) !== false, "$msg [" . $e->getMessage() . ']');
    }
}
function done(): void
{
    global $T;
    echo "\n{$T['pass']} passed, {$T['fail']} failed\n";
    exit($T['fail'] ? 1 : 0);
}
function test_pdo(): PDO
{
    $socket = '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock';
    if (!file_exists($socket)) {
        $socket = '/tmp/mysql.sock';
    }
    $db = getenv('CANCER_TEST_DB') ?: 'nyanza_0040_cancertest';
    if (!preg_match('/_cancertest$/', $db)) {
        fwrite(STDERR, "refusing to test against '$db'\n");
        exit(2);
    }
    // Ensure scratch DB exists (clone structure lightly from facility if needed)
    $root = new PDO("mysql:unix_socket=$socket;charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $root->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:unix_socket=$socket;dbname=$db;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}
