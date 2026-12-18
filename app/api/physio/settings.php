<?php
/**
 * app/api/physio/settings.php - Physiotherapy settings (18 Dec 2026).
 *   GET                          -> {ok, settings, can_edit}
 *   POST {key, value} (JSON)     -> saves one setting (roles PHY_SETTINGS_ROLES), returns every setting
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/_settings.php';

function phs_out(array $r, int $http = 200): void { http_response_code($http); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }

$role = strtolower(trim((string) ($_SESSION['post'] ?? '')));
$canEdit = in_array($role, PHY_SETTINGS_ROLES, true);
try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($m === 'GET') phs_out(['ok' => true, 'settings' => phy_settings($db), 'can_edit' => $canEdit]);
    if ($m !== 'POST') phs_out(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) phs_out(['ok' => false, 'error' => 'Content-Type must be application/json'], 415);
    if (!$canEdit) phs_out(['ok' => false, 'error' => 'Your role (' . ($role ?: 'none') . ') may not change the physiotherapy settings'], 403);
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) phs_out(['ok' => false, 'error' => 'Invalid JSON'], 400);
    $key = (string) ($in['key'] ?? '');
    if (!array_key_exists($key, PHY_SETTING_DEFAULTS)) phs_out(['ok' => false, 'error' => 'Unknown setting'], 400);
    try { $val = phy_setting_clean($key, $in['value'] ?? null); }
    catch (InvalidArgumentException $e) { phs_out(['ok' => false, 'error' => 'Not saved: ' . $e->getMessage()], 400); }
    $store = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : (string) $val;
    $db->prepare('INSERT INTO phy_settings (skey, svalue, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue), updated_by = VALUES(updated_by)')
       ->execute([$key, $store, (int) ($_SESSION['user_id'] ?? 0)]);
    phs_out(['ok' => true, 'settings' => phy_settings($db)]);
} catch (Throwable $e) {
    error_log('[physio settings] ' . $e->getMessage());
    phs_out(['ok' => false, 'error' => stripos($e->getMessage(), "doesn't exist") !== false
        ? 'The settings table is not installed yet (db/migrations/2026_12_18_phy_settings.sql runs by itself; see db/migrations/migrate.log)'
        : 'Server error: nothing was saved'], 500);
}
