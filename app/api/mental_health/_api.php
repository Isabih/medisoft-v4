<?php
/**
 * Shared entry for app/api/mental_health/*.php.
 * Login required (api_auth_guard: 401 JSON). JSON answers go through care/api/lib/respond.php.
 * Writes: POST with Content-Type application/json only.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../care/api/lib/respond.php';
require_once __DIR__ . '/../../models/Orders.php';
require_once __DIR__ . '/../../controllers/mental/MentalController.php';

function mh_api(?callable $get, ?callable $post): void
{
    // 24 Nov 2026: if the module's tables are missing, install them (its own migrations) and retry once.
    for ($attempt = 0; $attempt < 2; $attempt++) {
        try {
            if (!isset($uid)) {
                $uid = (int) ($_SESSION['user_id'] ?? 0);
                $role = (string) ($_SESSION['post'] ?? '');
                session_write_close();
            }
            $db = (new Database())->connect();
            $ctl = new MentalController($db, $uid, $role);
            $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            if ($m === 'GET' && $get) hz_ok($get($ctl, $_GET));
            if ($m === 'POST' && $post) {
                if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) hz_fail('Content-Type must be application/json', 415);
                $in = json_decode((string) file_get_contents('php://input'), true);
                if (!is_array($in)) hz_fail('Invalid JSON', 400);
                hz_ok($post($ctl, $in, (string) ($_GET['action'] ?? 'save')));
            }
            hz_fail('Method not allowed', 405);
        } catch (MentalHttpException $e) {
            hz_fail($e->getMessage(), $e->status);
        } catch (InvalidArgumentException $e) {
            hz_fail($e->getMessage(), 400);
        } catch (DomainException $e) {
            hz_fail($e->getMessage(), 409);
        } catch (Throwable $e) {
            require_once __DIR__ . '/../../models/care/ModuleAutoInstall.php';
            $missing = ModuleAutoInstall::isMissingTable($e);
            if ($missing && $attempt === 0 && isset($db) && ModuleAutoInstall::ensure($db, ['care', 'mental'], 'auto-install (mental health screen, user ' . ($uid ?? 0) . ')')) {
                continue;   // tables installed: run the same request again
            }
            error_log('[mental health] ' . $e->getMessage());
            hz_fail($missing
                ? 'The mental health tables could not be installed automatically. Open Settings > Database Migrations and run Mental Health (details are in the PHP error log).'
                : 'Server error: nothing was saved', 500);
        }
    }
}
