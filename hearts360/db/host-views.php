<?php
/**
 * db/host-views.php - Medisoft's NCD views that the module reads (2026-09-23).
 *
 * The module needs five Medisoft objects that are not its own: view_ncd_clients,
 * view_ncd_vital_signs, view_ncd_lab_orders, view_ncd_medications, ncd_diagnoses.
 * Some centres' Medisoft does not have them yet, and then nothing in the module
 * works. includes/host_views.php carries their definitions (taken from a working
 * Medisoft) and creates the ones that are MISSING - it never replaces a view a
 * centre already has.
 *
 *   db/host-views.php                  status: which are present / missing / creatable
 *   db/host-views.php?action=repair    repair views that exist but fail here (missing DEFINER,
 *                                      old database name), then create the missing ones
 *   db/host-views.php?action=create    create the missing ones (also done automatically
 *                                      by migrate.php?action=up and at first open)
 *   db/host-views.php?action=export    developer: print this database's definitions in
 *                                      the format of includes/host_views.php (structure
 *                                      only - no rows are read)
 *   &format=json
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('host-views: localhost or an admin session is required'); }
session_write_close();

require_once __DIR__ . '/../includes/db_link.php';
require_once __DIR__ . '/../includes/host_views.php';
$pdo = ncd_pdo();
$action = (string) ($_GET['action'] ?? 'status');
$json = ($_GET['format'] ?? '') === 'json';

if ($action === 'export') {
    $out = [];
    foreach (array_keys(ncd_host_view_names()) as $v) {
        try {
            $row = $pdo->query('SHOW CREATE VIEW `' . $v . '`')->fetch(PDO::FETCH_NUM);
            $out[$v] = ncd_host_view_normalize((string) $row[1], DB_NAME);
        } catch (Throwable $e) { $out[$v] = null; }
    }
    header('Content-Type: application/json');
    echo json_encode(['database' => DB_NAME, 'views' => $out], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'repair' || $action === 'create') { $fixed = ncd_host_views_repair($pdo); }
$rep = $action === 'create' || $action === 'repair' ? ncd_host_views_create($pdo) : ncd_host_views_status($pdo);
foreach ($rep['views'] as $v => &$s) {
    if (isset($fixed[$v])) { $s = $fixed[$v]; }
    elseif ($s['state'] === 'present' && ($why = ncd_host_view_broken($pdo, $v)) !== null) { $s = ['state' => 'broken', 'note' => $why . ' - open ?action=repair']; }
}
unset($s);
if ($json) { header('Content-Type: application/json'); echo json_encode($rep, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); exit; }
header('Content-Type: text/plain; charset=utf-8');
echo 'Medisoft NCD views in ' . DB_NAME . ($action === 'create' ? ' - create missing' : ' - status') . "\n\n";
foreach ($rep['views'] as $v => $s) { printf("%-8s %-22s %s\n", strtoupper($s['state']), $v, $s['note'] ?? ''); }
