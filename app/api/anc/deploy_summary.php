<?php
/**
 * GET app/api/anc/deploy_summary.php — what settings/cpn_deployment.php shows (READ ONLY; login required).
 * Same role as app/api/asrh/deploy_summary.php: files, anc_ migrations, tables, the CPN row in `services`,
 * record counts, the launcher tile, and a `state` the page acts on:
 *   ready    everything applied and registered
 *   migrate  migrations pending and/or the service not registered (the page applies / registers them)
 *   adopt    anc_ tables exist but the ledger does not (normally adopted by the schema check before the page loads)
 *   blocked  files missing, or services id 2 held by another service: nothing is changed
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
session_write_close();
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/anc/AncService.php';

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $root = realpath(__DIR__ . '/../../..');

    $need = ['cpn/cpn.php', 'anc/api/anc_api.php', 'anc/api/insert_order.php', 'anc/api/delete_order.php', 'anc/assets/js/anc.js',
             'anc/sections/_common.php', 'anc/sections/patient_details.php', 'anc/sections/consultation.php', 'anc/sections/investigation.php',
             'anc/sections/treatment.php', 'anc/sections/consumables.php', 'anc/sections/followup.php', 'anc/sections/vaccination.php',
             'anc/sections/discharge.php', 'app/models/anc/AncFollowupViewModel.php', 'app/models/anc/AncService.php',
             'care/anc-dashboard.php', 'care/anc-appointments.php', 'care/api/anc_dashboard.php', 'care/api/anc_followup.php',
             'app/api/anc/migrate.php', 'app/api/anc/register_service.php'];
    foreach (glob($root . '/db/migrations/anc/[0-9][0-9][0-9]_*.php') ?: [] as $f) $need[] = 'db/migrations/anc/' . basename($f);
    $missingFiles = array_values(array_filter($need, fn($f) => !is_file($root . '/' . $f)));

    $mig = new ModuleMigrationModel($db, 'anc');
    $st = $mig->status();
    $expectTables = ['anc_patient_details', 'anc_consultation', 'anc_general_info', 'anc_previous_pregnancy', 'anc_obstetrical_history',
        'anc_current_pregnancy', 'anc_lab_orders', 'anc_rapid_tests', 'anc_final_diagnosis', 'anc_med_admin', 'anc_consumables',
        'anc_followup', 'anc_ultrasound', 'anc_vitals', 'anc_lab_panel', 'anc_prevention_education', 'anc_vaccinations', 'anc_discharge'];
    $present = $mig->moduleTables();
    $missingTables = array_values(array_diff($expectTables, $present));
    $pending = array_values(array_filter($st['migrations'], fn($m) => $m['state'] === 'pending'));
    $edited = array_values(array_filter($st['migrations'], fn($m) => strpos($m['state'], 'edited') !== false));
    $svc = AncService::status($db);

    $data = null;
    if (!$missingTables) {
        $n = fn(string $sql) => (int) $db->query($sql)->fetchColumn();
        $data = [
            'women'         => $n('SELECT COUNT(DISTINCT patient_id) FROM anc_patient_details'),
            'consultations' => $n('SELECT COUNT(*) FROM anc_consultation'),
            'followups'     => $n('SELECT COUNT(*) FROM anc_followup'),
            'last'          => (string) $db->query('SELECT COALESCE(MAX(visit_date), \'\') FROM anc_consultation')->fetchColumn(),
        ];
    }

    $adopt = !$st['ledger'] && count($present) > 0;
    $blocked = $missingFiles || strpos((string) $svc['state'], 'blocked') === 0;
    $state = $blocked ? 'blocked' : ($adopt ? 'adopt' : (($pending || !$svc['registered']) ? 'migrate' : 'ready'));

    echo json_encode([
        'ok' => true, 'state' => $state, 'database' => $st['database'], 'mysql' => (string) $db->query('SELECT VERSION()')->fetchColumn(),
        'files' => ['expected' => count($need), 'missing' => $missingFiles],
        'migrations' => $st['migrations'], 'ledger' => $st['ledger'], 'pending' => array_column($pending, 'version'), 'edited' => array_column($edited, 'version'),
        'tables' => ['expected' => count($expectTables), 'present' => count($expectTables) - count($missingTables), 'missing' => $missingTables],
        'service' => $svc, 'data' => $data,
        'tile' => ['launcher' => strpos((string) @file_get_contents($root . '/applications1x.php'), "hzl_service_card('CPN'") !== false],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
