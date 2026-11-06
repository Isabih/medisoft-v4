<?php
// Local render harness: renders a page in the CLI with an IN-MEMORY session (no session file is written and
// nothing on the web server changes). RROOT=<tree> renders another copy of the tree; RMETHOD / RCTYPE set the
// request method / content type. Note: opd/sections/patient.php re-reads the patient over HTTP with the
// browser session, so from the CLI the patient id comes out empty (run_ui.sh patches HZ_CARE.clientId).
// usage: php render.php <page relative to medisoft> <query string> [role]
class MemSess implements SessionHandlerInterface {
    function open($p, $n): bool { return true; } function close(): bool { return true; }
    function read($id): string|false { return session_encode_fake(); } function write($id, $d): bool { return true; }
    function destroy($id): bool { return true; } function gc($m): int|false { return 0; }
}
function session_encode_fake() { global $FAKE; return $FAKE; }
$role = $argv[3] ?? 'dentist';
$FAKE = 'valid_user|s:7:"harness";user_id|i:1;name|s:7:"Harness";post|s:' . strlen($role) . ':"' . $role . '";timeout|i:' . time() . ';';
session_set_save_handler(new MemSess(), true);
parse_str($argv[2] ?? '', $__q); $_GET = $__q; $_REQUEST = $__q;
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'] = '/hie/medisoft/' . str_replace(['__before_render_tmp','__probe_tmp'], 'opd-adult', $argv[1]);
$_SERVER['REQUEST_URI'] = '/hie/medisoft/' . $argv[1] . '?' . ($argv[2] ?? '');
$_SERVER['HTTP_HOST'] = 'localhost'; $_SERVER['REQUEST_METHOD'] = getenv('RMETHOD') ?: 'GET'; if (getenv('RCTYPE')) $_SERVER['CONTENT_TYPE'] = getenv('RCTYPE');
chdir((getenv('RROOT') ?: dirname(__DIR__, 3)) . '/' . dirname($argv[1]));
ob_start(); include (getenv('RROOT') ?: dirname(__DIR__, 3)) . '/' . $argv[1];
ob_end_flush();
