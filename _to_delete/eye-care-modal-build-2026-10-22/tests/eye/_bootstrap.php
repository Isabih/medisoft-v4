<?php
/**
 * Tiny CLI test harness for the eye-care module (no PHPUnit in this repo; same shape as tests/dental).
 * Integration tests run ONLY against a scratch database whose name ends in _eyetest (see README.md);
 * the bootstrap refuses any other database name. Env overrides: EYE_TEST_DB, EYE_TEST_HOST, EYE_TEST_PORT, EYE_TEST_USER, EYE_TEST_PASS.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
$ROOT = realpath(__DIR__ . '/../..');
require_once $ROOT . '/app/models/eye/EyeRules.php';

$T = ['pass' => 0, 'fail' => 0];
function ok(bool $cond, string $msg): void
{
    global $T;
    if ($cond) { $T['pass']++; echo "  PASS $msg\n"; }
    else { $T['fail']++; echo "  FAIL $msg\n"; }
}
function throws(callable $fn, string $msg, string $needle = ''): void
{
    try { $fn(); ok(false, "$msg (no exception)"); }
    catch (Throwable $e) { ok($needle === '' || stripos($e->getMessage(), $needle) !== false, "$msg [" . $e->getMessage() . ']'); }
}
function done(): void
{
    global $T;
    echo "\n{$T['pass']} passed, {$T['fail']} failed\n";
    exit($T['fail'] ? 1 : 0);
}
/** Connection settings: env first, else the repo's config/database_config.php. */
function test_conf(): array
{
    global $ROOT;
    if (getenv('EYE_TEST_DB')) {
        return ['host' => getenv('EYE_TEST_HOST') ?: '127.0.0.1', 'port' => getenv('EYE_TEST_PORT') ?: '3306', 'username' => getenv('EYE_TEST_USER') ?: 'root', 'password' => (string) getenv('EYE_TEST_PASS'),
                'current_database' => preg_replace('/_eyetest$/', '', getenv('EYE_TEST_DB')), 'db' => getenv('EYE_TEST_DB')];
    }
    $c = include $ROOT . '/config/database_config.php';
    $c['db'] = $c['current_database'] . '_eyetest';
    return $c;
}
/** PDO on the scratch DB only. */
function test_pdo(): PDO
{
    $c = test_conf();
    if (!preg_match('/_eyetest$/', $c['db'])) { fwrite(STDERR, "refusing to test against '{$c['db']}'\n"); exit(2); }
    return new PDO("mysql:host={$c['host']};port=" . ($c['port'] ?? 3306) . ";dbname={$c['db']};charset=utf8mb4", $c['username'], $c['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
