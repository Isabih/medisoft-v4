<?php
/**
 * Eye-care app/api/eye/summary.php - read-only summary of the eye_ tables for settings/eye_deployment.php
 * (same job as hivcare/db/summary.php and hearts360/db/summary.php). Writes nothing.
 *
 * JSON: ok, database, mysql, tables{expected,present,missing}, migrations{total,applied,pending[],edited[]},
 *       counts{visits,patients,complaints,assessments,last_visit}|null, catalogue{symptoms,items,signed_off},
 *       service{id,name,ok}, access{write_roles,migrate_roles}, can_migrate, state.
 * state: install (no eye_ tables, no ledger) | adopt (tables but no ledger) | update (migration pending)
 *        | broken (ledger says installed but a table is gone: needs a person, nothing runs by itself) | ready.
 * Answers only to localhost or an admin / titulaire session (EyeAccess::canMigrate), like migrate.php.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../../models/eye/EyeAccess.php';
require_once __DIR__ . '/../../models/eye/EyeRules.php';

function sm_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }

if (!EyeAccess::canMigrate()) sm_out(['ok' => false, 'error' => 'summary: localhost or an admin session is required'], 403);

try {
    $db = (new Database())->connect();
    $mm = new ModuleMigrationModel($db, 'eye');
    $st = $mm->status();
    $expected = ['eye_visit', 'eye_complaint', 'eye_assessment'];
    $have = $mm->moduleTables();
    $missing = array_values(array_diff($expected, $have));
    $pending = array_values(array_map(fn($r) => $r['version'], array_filter($st['migrations'], fn($r) => $r['state'] === 'pending')));
    $edited  = array_values(array_map(fn($r) => $r['version'], array_filter($st['migrations'], fn($r) => $r['state'] === 'applied (file edited!)')));
    $applied = count($st['migrations']) - count($pending);
    $anyTable = (bool) array_diff($have, [$mm->ledgerName()]);

    if (!$st['ledger']) $state = $anyTable ? 'adopt' : 'install';
    elseif ($pending) $state = 'update';
    elseif ($missing) $state = 'broken';
    else $state = 'ready';

    $counts = null;
    if (!$missing) {
        $c = $db->query('SELECT COUNT(*) AS visits, COUNT(DISTINCT patient_id) AS patients, MAX(visit_date) AS last_visit FROM eye_visit')->fetch(PDO::FETCH_ASSOC);
        $counts = ['visits' => (int) $c['visits'], 'patients' => (int) $c['patients'], 'last_visit' => $c['last_visit'],
                   'complaints' => (int) $db->query('SELECT COUNT(*) FROM eye_complaint')->fetchColumn(),
                   'assessments' => (int) $db->query('SELECT COUNT(*) FROM eye_assessment')->fetchColumn()];
    }

    $cat = null;
    try {
        $k = EyeRules::catalogue();
        $cat = ['symptoms' => count(EyeRules::symptomCodes()), 'items' => count($k['assessment_items']), 'signed_off' => !empty($k['clinical_signoff']['confirmed'])];
    } catch (Throwable $e) { $cat = ['error' => $e->getMessage()]; }

    $s = $db->prepare('SELECT service FROM services WHERE id = 3'); $s->execute();
    $svc = (string) $s->fetchColumn();

    sm_out(['ok' => true, 'database' => $st['database'], 'mysql' => (string) $db->query('SELECT VERSION()')->fetchColumn(),
            'tables' => ['expected' => count($expected), 'present' => count($expected) - count($missing), 'missing' => $missing],
            'migrations' => ['total' => count($st['migrations']), 'applied' => $applied, 'pending' => $pending, 'edited' => $edited],
            'counts' => $counts, 'catalogue' => $cat,
            'service' => ['id' => 3, 'name' => $svc, 'ok' => in_array(strtoupper(trim($svc)), ['OPHTALMOLOGY', 'EYE CARE'], true)],
            'access' => ['write_roles' => EyeAccess::WRITE_ROLES, 'migrate_roles' => EyeAccess::MIGRATE_ROLES],
            'can_migrate' => true, 'state' => $state]);
} catch (Throwable $e) {
    error_log('[eye summary] ' . $e->getMessage());
    sm_out(['ok' => false, 'error' => 'Could not read the database state: ' . $e->getMessage()], 500);
}
