<?php
/** Inpatient tests. They refuse every database whose name does not end in _ipdtest. */
error_reporting(E_ALL);
ini_set('display_errors', '1');
$ROOT = realpath(__DIR__ . '/../..');
const IPD_SOCKET = '/opt/lampp/var/mysql/mysql.sock';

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
function ipd_config(): array
{
    global $ROOT;
    $c = include $ROOT . '/config/database_config.php';
    $name = getenv('IPD_TEST_DB') ?: $c['current_database'] . '_ipdtest';
    if (!preg_match('/_ipdtest$/', $name)) { fwrite(STDERR, "refusing to test against '$name'\n"); exit(2); }
    return [$c, $name];
}
function ipd_server_pdo(): PDO
{
    [$c] = ipd_config();
    $dsn = is_file(IPD_SOCKET) ? 'mysql:unix_socket=' . IPD_SOCKET . ';charset=utf8mb4' : "mysql:host={$c['host']};charset=utf8mb4";
    return new PDO($dsn, $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}
function ipd_pdo(): PDO
{
    [$c, $name] = ipd_config();
    $dsn = is_file(IPD_SOCKET)
        ? 'mysql:unix_socket=' . IPD_SOCKET . ";dbname=$name;charset=utf8mb4"
        : "mysql:host={$c['host']};dbname=$name;charset=utf8mb4";
    $db = new PDO($dsn, $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $got = (string) $db->query('SELECT DATABASE()')->fetchColumn();
    if ($got !== $name) { fwrite(STDERR, "connected to '$got', not '$name'\n"); exit(2); }
    return $db;
}
function ipd_mig(PDO $db, string $module): ModuleMigrationModel
{
    global $ROOT;
    require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
    return new ModuleMigrationModel($db, $module, null, sys_get_temp_dir());
}
function ipd_ensure_schema(PDO $db): void
{
    foreach (['care', 'ipd'] as $module) {
        $m = ipd_mig($db, $module);
        $r = $m->up('ipd-test');
        if (empty($r['ok'])) { fwrite(STDERR, implode("\n", $r['log'] ?? []) . "\n"); exit(1); }
    }
}
