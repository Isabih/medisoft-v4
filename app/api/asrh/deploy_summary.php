<?php
/**
 * GET app/api/asrh/deploy_summary.php — what settings/asrh_deployment.php shows (READ ONLY; login required).
 * Same role as app/api/nutrition/deploy_summary.php: files, asrh_ migrations, tables, the ASRH row in `services`,
 * register counts, the launcher tile, and a `state` the page acts on:
 *   ready    everything applied and registered
 *   migrate  migrations pending and/or the service not registered (the page applies / registers them)
 *   adopt    asrh_ tables exist but the ledger does not (installed by hand from PLANS/10-asrh/asrh_tables.sql): adopt once
 *   blocked  files missing, or services id 19 held by another service: nothing is changed
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
session_write_close();
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/asrh/AsrhService.php';

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $root = realpath(__DIR__ . '/../../..');

    $need = ['app/api/asrh/_api.php', 'app/api/asrh/iec.php', 'app/api/asrh/counselling.php', 'app/api/asrh/summary.php',
             'app/api/asrh/arrivals.php', 'app/api/asrh/patient.php', 'app/api/asrh/migrate.php', 'app/api/asrh/register_service.php',
             'app/models/asrh/AsrhAccess.php', 'app/models/asrh/AsrhModel.php', 'app/models/asrh/AsrhService.php',
             'care/asrh.php', 'care/asrh-register.php', 'care/js/asrh-app.js', 'care/css/asrh.css'];
    foreach (glob($root . '/db/migrations/asrh/[0-9][0-9][0-9]_*.php') ?: [] as $f) $need[] = 'db/migrations/asrh/' . basename($f);
    $missingFiles = array_values(array_filter($need, fn($f) => !is_file($root . '/' . $f)));

    $mig = new ModuleMigrationModel($db, 'asrh');
    $st = $mig->status();
    $expectTables = ['asrh_iec_session', 'asrh_counselling'];
    $present = $mig->moduleTables();
    $missingTables = array_values(array_diff($expectTables, $present));
    $pending = array_values(array_filter($st['migrations'], fn($m) => $m['state'] === 'pending'));
    $edited = array_values(array_filter($st['migrations'], fn($m) => strpos($m['state'], 'edited') !== false));
    $svc = AsrhService::status($db);

    $data = null;
    if (!$missingTables) {
        $n = fn(string $sql) => (int) $db->query($sql)->fetchColumn();
        $data = [
            'iec'          => $n('SELECT COUNT(*) FROM asrh_iec_session WHERE deleted = 0'),
            'reached'      => $n('SELECT COALESCE(SUM(f_10_14+f_15_19+f_20_24+m_10_14+m_15_19+m_20_24),0) FROM asrh_iec_session WHERE deleted = 0'),
            'counselling'  => $n('SELECT COUNT(*) FROM asrh_counselling WHERE deleted = 0'),
            'last'         => (string) $db->query('SELECT GREATEST(COALESCE((SELECT MAX(session_date) FROM asrh_iec_session WHERE deleted = 0),\'\'),
                                                                     COALESCE((SELECT MAX(counsel_date) FROM asrh_counselling WHERE deleted = 0),\'\'))')->fetchColumn(),
            'queued'       => $svc['queue_rows'],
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
        'tile' => ['launcher' => strpos((string) @file_get_contents($root . '/applications1x.php'), "hzl_service_card('ASRH'") !== false],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
