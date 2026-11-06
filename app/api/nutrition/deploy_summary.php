<?php
/**
 * GET app/api/nutrition/deploy_summary.php — what settings/nutrition_deployment.php shows (READ ONLY; login
 * required). Same role as transfert/deploy/summary.php for the E-transfer page: files, migrations, tables,
 * the Nutrition row in `services`, nutrition products, programme counts, the selftest, and a `state` the
 * page acts on:
 *   ready    everything applied and registered
 *   migrate  migrations pending and/or the service not registered (the page applies / registers them)
 *   adopt    nut_ tables exist but the ledger does not (installed before the runner): adopt once
 *   blocked  files missing, or services id 18 held by another service: nothing is changed
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
session_write_close();
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/nutrition/NutritionService.php';
require_once __DIR__ . '/../../models/nutrition/NutritionSelftestModel.php';

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $root = realpath(__DIR__ . '/../../..');

    $need = ['app/api/nutrition/_api.php', 'app/api/nutrition/migrate.php', 'app/api/nutrition/register_service.php',
             'app/controllers/nutrition/NutritionController.php', 'app/models/nutrition/NutritionGrowth.php',
             'app/models/nutrition/NutritionRules.php', 'app/models/nutrition/NutritionModel.php', 'app/models/nutrition/NutritionService.php',
             'care/config/nut-catalogue.json', 'care/js/nut-modal.js', 'care/js/nut-app.js', 'care/api/nut_worklist_extra.php',
             'care/nut-programme.php', 'care/nut-patient.php', 'care/nut-growth.php', 'care/nut-reports.php'];
    foreach (['wfa_0_5', 'lhfa_0_5', 'wfl_0_2', 'wfh_2_5', 'bfa_0_5', 'hcfa_0_5', 'acfa_0_5', 'hfa_5_19', 'bfa_5_19', 'wfa_5_10'] as $k) $need[] = "care/data/who/$k.json";
    foreach (glob($root . '/db/migrations/nutrition/[0-9][0-9][0-9]_*.php') ?: [] as $f) $need[] = 'db/migrations/nutrition/' . basename($f);
    $missingFiles = array_values(array_filter($need, fn($f) => !is_file($root . '/' . $f)));

    $mig = new ModuleMigrationModel($db, 'nutrition');
    $st = $mig->status();
    $expectTables = ['nut_enrolment', 'nut_anthro', 'nut_followup', 'nut_distribution', 'nut_fbf_month', 'nut_referral', 'nut_growth', 'nut_growth_visit'];
    $present = $mig->moduleTables();
    $missingTables = array_values(array_diff($expectTables, $present));
    $pending = array_values(array_filter($st['migrations'], fn($m) => $m['state'] === 'pending'));
    $edited = array_values(array_filter($st['migrations'], fn($m) => strpos($m['state'], 'edited') !== false));
    $svc = NutritionService::status($db);

    $words = NutritionRules::catalogue()['product_keywords']['words'];
    $q = $db->prepare('SELECT prod_id, description FROM products WHERE ' . implode(' OR ', array_fill(0, count($words), 'UPPER(description) LIKE ?')) . ' ORDER BY description LIMIT 50');
    $q->execute(array_map(fn($w) => "%$w%", $words));
    $products = $q->fetchAll(PDO::FETCH_ASSOC);

    $data = null;
    if (!$missingTables) {
        $n = fn(string $sql) => (int) $db->query($sql)->fetchColumn();
        $data = ['active' => $n('SELECT COUNT(*) FROM nut_enrolment WHERE status = 1'), 'episodes' => $n('SELECT COUNT(*) FROM nut_enrolment'),
                 'referred' => $n('SELECT COUNT(*) FROM nut_referral WHERE enrolment_id IS NULL'), 'distributions' => $n('SELECT COUNT(*) FROM nut_distribution'),
                 'growth' => $n('SELECT COUNT(*) FROM nut_growth'), 'queued' => $svc['queue_rows']];
    }
    $self = $missingTables ? null : (new NutritionSelftestModel($db))->run();

    $adopt = !$st['ledger'] && count($present) > 0;
    $blocked = $missingFiles || strpos((string) $svc['state'], 'blocked') === 0;
    $state = $blocked ? 'blocked' : ($adopt ? 'adopt' : (($pending || !$svc['registered']) ? 'migrate' : 'ready'));

    echo json_encode([
        'ok' => true, 'state' => $state, 'database' => $st['database'], 'mysql' => (string) $db->query('SELECT VERSION()')->fetchColumn(),
        'files' => ['expected' => count($need), 'missing' => $missingFiles],
        'migrations' => $st['migrations'], 'ledger' => $st['ledger'], 'pending' => array_column($pending, 'version'), 'edited' => array_column($edited, 'version'),
        'tables' => ['expected' => count($expectTables), 'present' => count($expectTables) - count($missingTables), 'missing' => $missingTables],
        'service' => $svc, 'products' => $products, 'data' => $data,
        'selftest' => $self ? ['summary' => $self['summary'], 'lines' => $self['lines']] : null,
        'tile' => ['launcher' => strpos((string) @file_get_contents($root . '/applications1x.php'), "'NUTRITION'") !== false],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
