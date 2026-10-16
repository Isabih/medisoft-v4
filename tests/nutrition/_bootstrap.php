<?php
/**
 * Tiny CLI test harness for the nutrition module (no PHPUnit in this repo; same shape as tests/dental/).
 * Integration tests run ONLY against the scratch database <dev>_nuttest (make_scratch_db.php); the
 * bootstrap refuses any other database name. DB credentials: config/database_config.php when present
 * (as the dental tests), else the constants of link.php.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
$ROOT = realpath(__DIR__ . '/../..');
require_once $ROOT . '/app/models/nutrition/NutritionRules.php';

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
function section(string $t): void { echo "\n== $t\n"; }
function done(): void
{
    global $T;
    echo "\n{$T['pass']} passed, {$T['fail']} failed\n";
    exit($T['fail'] ? 1 : 0);
}
function db_config(): array
{
    global $ROOT;
    if (is_file($ROOT . '/config/database_config.php')) {
        $c = include $ROOT . '/config/database_config.php';
        return ['host' => $c['host'], 'user' => $c['username'], 'pass' => $c['password'], 'db' => $c['current_database']];
    }
    $src = (string) file_get_contents($ROOT . '/link.php');
    $get = function (string $k) use ($src) { return preg_match('/define\(\s*"' . $k . '"\s*,\s*"([^"]*)"/', $src, $m) ? $m[1] : null; };
    return ['host' => $get('DB_HOST') ?: '127.0.0.1', 'user' => $get('DB_USER'), 'pass' => $get('DB_PASS'), 'db' => $get('DB_NAME')];
}
/** PDO on the scratch DB only. */
function test_pdo(): PDO
{
    $c = db_config();
    $db = getenv('NUT_TEST_DB') ?: $c['db'] . '_nuttest';
    if (!preg_match('/_nuttest$/', $db)) { fwrite(STDERR, "refusing to test against '$db'\n"); exit(2); }
    return new PDO("mysql:host={$c['host']};dbname=$db;charset=utf8mb4", $c['user'], $c['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
