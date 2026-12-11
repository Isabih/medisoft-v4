<?php
/**
 * users/api/set_active.php - deactivate or reactivate an account (19 Nov 2026)
 *   POST user_id=N & active=0|1   ->  { status, message }
 * A deactivated account cannot sign in (authentificating.php, cashier login, HIV Care login) and a session already open is
 * ended on its next request (config/account_active.php). The user is listed under "Deactivated Users" instead of
 * "Existing Users". Same access as the rest of the user-control screen: admin, titulaire, accountant, manager.
 * Not allowed: your own account, the director (id 1), and (unless you are admin) an admin account.
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/UserRhieModel.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$post = $_SESSION['post'] ?? '';
require_once __DIR__ . '/../../config/user_privileges.php';
if (!ms_can('users_manage')) {   // 9 Dec 2026: privilege "Manage user accounts" (role default: accountant, titulaire, admin, manager)
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied']);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST only']);
    exit;
}

$userId = (int) ($_POST['user_id'] ?? 0);
$active = ((string) ($_POST['active'] ?? '1')) === '1';
$by     = (int) ($_SESSION['user_id'] ?? 0);
session_write_close();

if ($userId <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'user_id is required']);
    exit;
}

try {
    $model = new UserRhieModel();
    $u = $model->setActive($userId, $active, $by, (string) $post);
    echo json_encode([
        'status'  => 'success',
        'message' => $u['fullname'] . ($active ? ' was reactivated and can sign in again.' : ' was deactivated and can no longer sign in.'),
    ], JSON_UNESCAPED_UNICODE);
} catch (DomainException $e) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Could not save: ' . $e->getMessage()]);
}
