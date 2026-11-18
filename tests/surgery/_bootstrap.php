<?php
/**
 * CLI test harness for the Surgery module (PLANS/12-surgery).
 * Integration tests run ONLY against the scratch database <dev>_sgtest (built by make_scratch_db.php).
 * The bootstrap refuses any other database name. It never connects to the live database.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
$ROOT = realpath(__DIR__ . '/../..');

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
/** PDO on the scratch DB only. */
function test_pdo(): PDO
{
    global $ROOT;
    $c = include $ROOT . '/config/database_config.php';
    $db = getenv('SG_TEST_DB') ?: $c['current_database'] . '_sgtest';
    if (!preg_match('/_sgtest$/', $db)) { fwrite(STDERR, "refusing to test against '$db'\n"); exit(2); }
    return new PDO("mysql:host={$c['host']};dbname=$db;charset=utf8mb4", $c['username'], $c['password'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
