<?php
/**
 * GET deploy_summary — read-only state for settings/cancer_deployment.php.
 * state: ready | migrate | adopt | blocked
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
session_write_close();
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/cancer/CancerService.php';
require_once __DIR__ . '/../../models/cancer/CancerAccess.php';
require_once __DIR__ . '/../../models/cancer/CancerSelftestModel.php';
require_once __DIR__ . '/../../models/cancer/CancerHostRepair.php';

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $root = realpath(__DIR__ . '/../../..');

    $need = [
        'cancer/cancer-care.php', 'cancer/js/cancer-care.js', 'cancer/css/cancer.css',
        'cancer/sections/cervical-form.php', 'cancer/sections/breast-form.php',
        'cancer/sections/lab-us-form.php', 'cancer/sections/disposition-form.php',
        'care/api/cancer_worklist_extra.php',
        'app/api/cancer/_api.php', 'app/api/cancer/visit.php', 'app/api/cancer/cervical.php',
        'app/api/cancer/breast.php', 'app/api/cancer/hpv.php', 'app/api/cancer/us.php',
        'app/api/cancer/migrate.php', 'app/api/cancer/selftest.php', 'app/api/cancer/deploy_summary.php',
        'app/api/cancer/register_service.php', 'app/api/cancer/seed_acts.php',
        'app/api/cancer/repair_clientts.php',
        'app/controllers/cancer/CancerController.php',
        'app/models/cancer/CancerService.php', 'app/models/cancer/CancerVisitModel.php',
        'app/models/cancer/CancerRules.php', 'app/models/cancer/CancerAccess.php',
        'app/models/cancer/CancerReportModel.php', 'app/models/cancer/CancerSelftestModel.php',
        'app/models/cancer/CancerHostRepair.php',
        'db/migrations/cancer/001_cancer_core.php',
        'db/migrations/2026_11_17_service_cancer_screening.sql',
        'db/migrations/2026_11_17_cancer_consult_acts.sql',
    ];
    $missingFiles = array_values(array_filter($need, fn ($f) => !is_file($root . '/' . $f)));

    $mig = new ModuleMigrationModel($db, 'cancer');
    $st = $mig->status();
    $expectTables = [
        'cancer_visit', 'cancer_cervical', 'cancer_cervical_followup', 'cancer_hpv_lab',
        'cancer_breast', 'cancer_breast_us_request', 'cancer_breast_us_report',
    ];
    $present = $mig->moduleTables();
    $missingTables = array_values(array_diff($expectTables, $present));
    $pending = array_values(array_filter($st['migrations'], fn ($m) => $m['state'] === 'pending'));
    $edited = array_values(array_filter($st['migrations'], fn ($m) => strpos($m['state'], 'edited') !== false));
    $svc = CancerService::status($db);

    $acts = [];
    try {
        $q = $db->query("SELECT act_id, code, act, type FROM acts WHERE code IN ('CAN-CONS','CAN-FU','CAN-HPV','CAN-BUS') ORDER BY act_id");
        $acts = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $acts = [];
    }

    $data = null;
    if (!$missingTables) {
        $n = fn (string $sql) => (int) $db->query($sql)->fetchColumn();
        $data = [
            'visits' => $n('SELECT COUNT(*) FROM cancer_visit'),
            'cervical' => $n('SELECT COUNT(*) FROM cancer_cervical'),
            'breast' => $n('SELECT COUNT(*) FROM cancer_breast'),
            'hpv' => $n('SELECT COUNT(*) FROM cancer_hpv_lab'),
            'queued' => $svc['id'] ? $n('SELECT COUNT(*) FROM clientts WHERE service_id = ' . (int) $svc['id'] . ' AND `date` = CURDATE() AND (deleted IS NULL OR deleted = 0)') : 0,
        ];
    }
    $self = $missingTables ? null : (new CancerSelftestModel($db))->run();

    $wire = [
        'hz_clinical' => strpos((string) @file_get_contents($root . '/care/api/hz_clinical.php'), 'hz_is_cancer_service') !== false,
        'worklist' => strpos((string) @file_get_contents($root . '/care/config/worklist-profiles.php'), 'cancer-care.php') !== false,
        'runner' => strpos((string) @file_get_contents($root . '/app/models/care/ModuleMigrationModel.php'), "'cancer'") !== false,
        'tile' => strpos((string) @file_get_contents($root . '/applications1x.php'), 'CANCER SCREENING') !== false,
    ];

    $clientts = CancerHostRepair::clienttsMouvementStatus($db);

    $adopt = !$st['ledger'] && count(array_diff($present, [$mig->ledgerName()])) > 0;
    $blocked = $missingFiles || strpos((string) $svc['state'], 'blocked') === 0 || ($clientts['exists'] === false);
    $needsHostRepair = !$clientts['ok'] && !empty($clientts['can_repair']);
    $state = $blocked ? 'blocked' : ($adopt ? 'adopt' : (($pending || !$svc['registered'] || count($acts) < 2 || $needsHostRepair) ? 'migrate' : 'ready'));

    echo json_encode([
        'ok' => true,
        'state' => $state,
        'database' => $st['database'],
        'mysql' => (string) $db->query('SELECT VERSION()')->fetchColumn(),
        'files' => ['expected' => count($need), 'missing' => $missingFiles],
        'migrations' => $st['migrations'],
        'ledger' => $st['ledger'],
        'pending' => array_column($pending, 'version'),
        'edited' => array_column($edited, 'version'),
        'tables' => [
            'expected' => count($expectTables),
            'present' => count($expectTables) - count($missingTables),
            'missing' => $missingTables,
        ],
        'service' => $svc,
        'acts' => $acts,
        'host' => ['clientts' => $clientts],
        'data' => $data,
        'wiring' => $wire,
        'selftest' => $self ? ['ok' => $self['ok'], 'fail' => $self['fail'], 'warn' => $self['warn'], 'summary' => $self['summary'], 'lines' => $self['lines']] : null,
        'access' => ['write_roles' => CancerAccess::WRITE_ROLES, 'migrate_roles' => CancerAccess::MIGRATE_ROLES],
        'can_migrate' => CancerAccess::canMigrate(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
