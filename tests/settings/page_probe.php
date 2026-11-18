<?php
/** Render a settings page with an in-memory session. Prints response headers, then the body. */
$role = $argv[2] ?? 'admin';
$page = $argv[1] ?? 'settings/migrations.php';
$root = dirname(__DIR__, 2);
class MigProbeSess implements SessionHandlerInterface {
    public function open($p, $n): bool { return true; }
    public function close(): bool { return true; }
    public function read($id): string|false { return $GLOBALS['MIG_FAKE']; }
    public function write($id, $d): bool { return true; }
    public function destroy($id): bool { return true; }
    public function gc($m): int|false { return 0; }
}
$GLOBALS['MIG_FAKE'] = 'valid_user|s:7:"harness";user_id|i:1;name|s:7:"Harness";post|s:' . strlen($role) . ':"' . $role . '";timeout|i:' . time() . ';';
session_set_save_handler(new MigProbeSess(), true);
$_GET = []; $_POST = []; $_REQUEST = [];
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'] = '/hie/medisoft/' . $page;
$_SERVER['REQUEST_URI'] = '/hie/medisoft/' . $page;
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
chdir($root . '/' . dirname($page));
ob_start();
register_shutdown_function(function () {
    $body = ob_get_contents();
    if ($body === false) $body = '';
    fwrite(STDOUT, "HEADERS\n" . implode("\n", headers_list()) . "\nBODY\n" . $body);
});
include $root . '/' . $page;
