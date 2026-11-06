<?php
/**
 * Shared entry for app/api/ipd/*.php.
 * Login required. Writes are POST with Content-Type application/json.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../care/api/lib/respond.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/ipd/IpdController.php';

function ipd_api(?callable $get, ?callable $post): void
{
    try {
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        $role = (string) ($_SESSION['post'] ?? '');
        session_write_close();
        $ctl = new IpdController((new Database())->connect(), $uid, $role);
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($m === 'GET' && $get) hz_ok($get($ctl, $_GET));
        if ($m === 'POST' && $post) {
            if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) hz_fail('Content-Type must be application/json', 415);
            $in = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($in)) hz_fail('Invalid JSON', 400);
            hz_ok($post($ctl, $in, (string) ($_GET['action'] ?? 'save')));
        }
        hz_fail('Method not allowed', 405);
    } catch (IpdHttpException $e) {
        hz_fail($e->getMessage(), $e->status);
    } catch (InvalidArgumentException $e) {
        hz_fail($e->getMessage(), 400);
    } catch (DomainException $e) {
        hz_fail($e->getMessage(), 409);
    } catch (Throwable $e) {
        error_log('[inpatient] ' . $e->getMessage());
        $missing = stripos($e->getMessage(), "doesn't exist") !== false || stripos($e->getMessage(), 'Base table or view not found') !== false;
        hz_fail($missing ? 'The inpatient tables are not installed on this database' : 'Server error: nothing was saved', 500);
    }
}
