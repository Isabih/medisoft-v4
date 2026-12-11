<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../models/UserRhieModel.php';
require_once __DIR__ . '/../../config/user_module_access.php';
session_start();
$post = strtolower((string) ($_SESSION['post'] ?? ''));
if (empty($_SESSION['name'])) { http_response_code(401); echo json_encode(['status'=>'error','message'=>'Unauthorized']); exit; }
require_once __DIR__ . '/../../config/user_privileges.php';
/* 9 Dec 2026: privilege "Manage user accounts" (user #1 and admin always allowed) */ if (!ms_can('users_manage')) { http_response_code(403); echo json_encode(['status'=>'error','message'=>'Access denied']); exit; }
$userId = (int) ($_REQUEST['user_id'] ?? 0);
if ($userId <= 0) { http_response_code(422); echo json_encode(['status'=>'error','message'=>'user_id is required']); exit; }
try {
    $model = new UserRhieModel(); $catalogue = $model->moduleAccessCatalogue(ms_access_catalogue());
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(['status'=>'success','catalogue'=>$catalogue,'access'=>$model->moduleAccess($userId)], JSON_UNESCAPED_UNICODE); exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['status'=>'error','message'=>'POST required']); exit; }
    $modules = $_POST['modules'] ?? []; if (!is_array($modules)) $modules = [];
    $model->saveModuleAccess($userId, (string) ($_POST['scope'] ?? 'all'), $modules, (int) ($_SESSION['user_id'] ?? 0), array_keys($catalogue));
    echo json_encode(['status'=>'success','message'=>'Service access saved']);
} catch (Throwable $e) { http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); }
