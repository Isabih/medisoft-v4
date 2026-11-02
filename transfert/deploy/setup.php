<?php
/* =============================================================================
   transfert/deploy/setup.php — guided / one-click E-transfer setup (safe parts).
   -----------------------------------------------------------------------------
   Web-safe actions (no sudo): Medisoft .env transfer flags, logs folders,
   migrations (via migrate.php logic), readiness checklist.

   Systemd install / enable still needs a terminal command (see setup-etransfer.sh).

   GET  ?action=status              — checklist JSON (default)
   GET/POST ?action=run_safe&confirm=yes  — .env transfer flags + logs folders
   GET/POST ?action=apply_env&confirm=yes — only Medisoft .env transfer keys
   GET/POST ?action=ensure_logs&confirm=yes — only rhie-local/logs tree

   Migrations stay on migrate.php?run=yes (called by the page before run_safe).

   Access: localhost or admin / titulaire session.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '0');
set_time_limit(900);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) {
    http_response_code(403);
    exit('{"ok":false,"error":"Local access or an admin session is required."}');
}
session_write_close();

$ROOT = realpath(__DIR__ . '/../..');
$action = strtolower((string) ($_GET['action'] ?? $_POST['action'] ?? 'status'));
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

require_once $ROOT . '/rhie-local/lib/RhieTransferUploadPolicy.php';

/**
 * Upsert KEY=value in project .env (create from .env.example if missing).
 *
 * @param array<string, string> $pairs
 * @return array{ok:bool, path:string, created:bool, changed:list<string>, error?:string}
 */
function et_upsert_env(string $root, array $pairs): array
{
    $path = $root . '/.env';
    $created = false;
    if (!is_file($path)) {
        $example = $root . '/.env.example';
        if (is_readable($example)) {
            if (@copy($example, $path) === false) {
                return ['ok' => false, 'path' => $path, 'created' => false, 'changed' => [], 'error' => 'Cannot create .env from .env.example (permissions)'];
            }
            $created = true;
        } else {
            if (@file_put_contents($path, "# Medisoft RHIE\n") === false) {
                return ['ok' => false, 'path' => $path, 'created' => false, 'changed' => [], 'error' => 'Cannot create .env (permissions)'];
            }
            $created = true;
        }
    }

    if (!is_writable($path)) {
        return ['ok' => false, 'path' => $path, 'created' => $created, 'changed' => [], 'error' => '.env is not writable by the web server'];
    }

    $text = (string) file_get_contents($path);
    $changed = [];
    foreach ($pairs as $key => $value) {
        $line = $key . '=' . $value;
        $pat = '/^\s*' . preg_quote($key, '/') . '\s*=.*$/m';
        if (preg_match($pat, $text)) {
            $new = preg_replace($pat, $line, $text, 1);
            if ($new !== null && $new !== $text) {
                $text = $new;
                $changed[] = $key;
            }
        } else {
            $text = rtrim($text) . "\n" . $line . "\n";
            $changed[] = $key;
        }
    }

    if ($changed !== [] || $created) {
        if (@file_put_contents($path, $text) === false) {
            return ['ok' => false, 'path' => $path, 'created' => $created, 'changed' => [], 'error' => 'Failed to write .env'];
        }
    }

    RhieTransferUploadPolicy::resetCache();

    return ['ok' => true, 'path' => $path, 'created' => $created, 'changed' => $changed];
}

/**
 * @return array{ok:bool, created:list<string>, error?:string}
 */
function et_ensure_logs(string $root): array
{
    $base = $root . '/rhie-local/logs';
    $dirs = [
        $base,
        $base . '/service_state',
        $base . '/cache',
        $base . '/locks',
    ];
    $created = [];
    foreach ($dirs as $d) {
        if (is_dir($d)) {
            continue;
        }
        if (!@mkdir($d, 0775, true)) {
            return ['ok' => false, 'created' => $created, 'error' => 'Cannot create ' . $d];
        }
        $created[] = $d;
    }

    foreach ($dirs as $d) {
        if (is_dir($d)) {
            @chmod($d, 0775);
        }
    }

    return ['ok' => true, 'created' => $created, 'writable' => is_writable($base)];
}

/**
 * Pin independent transfer mode in full_transfer.php.
 *
 * @return array{ok:bool, changed?:bool, error?:string}
 */
function et_patch_full_transfer(string $root): array
{
    $path = $root . '/rhie-local/config/full_transfer.php';
    if (!is_file($path)) {
        return ['ok' => false, 'error' => 'full_transfer.php is missing'];
    }
    if (!is_writable($path)) {
        return ['ok' => false, 'error' => 'full_transfer.php is not writable by the web server'];
    }
    $src = (string) file_get_contents($path);
    $next = preg_replace("/'require_visit_for_upload'\\s*=>\\s*(true|false)/", "'require_visit_for_upload' => false", $src, 1, $visitCount);
    $next = preg_replace("/'include_partof_in_payload'\\s*=>\\s*(true|false)/", "'include_partof_in_payload' => true", (string) $next, 1, $partCount);
    if ($visitCount !== 1 || $partCount !== 1 || !is_string($next)) {
        return ['ok' => false, 'error' => 'Could not find the policy lines in full_transfer.php'];
    }
    if ($next !== $src && file_put_contents($path, $next, LOCK_EX) === false) {
        return ['ok' => false, 'error' => 'Could not write full_transfer.php'];
    }

    return ['ok' => true, 'changed' => $next !== $src];
}

/**
 * @return array<string, mixed>
 */
function et_build_steps(string $root): array
{
    $envPath = $root . '/.env';
    $envText = is_readable($envPath) ? (string) file_get_contents($envPath) : '';
    $independent = !RhieTransferUploadPolicy::requireVisitForUpload();
    $partOf = RhieTransferUploadPolicy::includePartOfInPayload();
    $envHasVisit = (bool) preg_match('/^\s*RHIE_TRANSFER_REQUIRE_VISIT\s*=/m', $envText);
    $envVisitZero = (bool) preg_match('/^\s*RHIE_TRANSFER_REQUIRE_VISIT\s*=\s*0\b/m', $envText);
    $envHasPart = (bool) preg_match('/^\s*RHIE_TRANSFER_INCLUDE_PARTOF\s*=/m', $envText);

    $logsOk = is_dir($root . '/rhie-local/logs')
        && is_dir($root . '/rhie-local/logs/service_state')
        && is_dir($root . '/rhie-local/logs/cache');

    $units = [];
    $unitsInstalled = false;
    $systemdEnv = false;
    if (PHP_OS_FAMILY !== 'Windows') {
        foreach (['rhie-sync', 'rhie-health', 'rhie-monitor', 'rhie-dashboard'] as $u) {
            $units[$u] = is_file("/etc/systemd/system/$u.service") || is_file("/lib/systemd/system/$u.service");
        }
        $unitsInstalled = !in_array(false, $units, true);
        $systemdEnv = is_file('/etc/rhie/rhie.env');
    }

    $codeOk = is_file($root . '/rhie-local/lib/RhieTransferUploadPolicy.php')
        && is_file($root . '/rhie-local/services/RealtimeTransferService.php')
        && is_file($root . '/transfert/transfers_dashboard.php');

    $hieCfg = is_file($root . '/config/hie.php');

    return [
        'steps' => [
            [
                'id' => 'code',
                'title' => '1. Code on server',
                'done' => $codeOk,
                'auto' => false,
                'detail' => $codeOk ? 'E-transfer files are present' : 'Deploy / git pull Medisoft with rhie-local + transfert',
            ],
            [
                'id' => 'hie_config',
                'title' => '2. HIE credentials',
                'done' => $hieCfg,
                'auto' => false,
                'detail' => $hieCfg ? 'config/hie.php present' : 'Create config/hie.php (HIE URL + credentials)',
            ],
            [
                'id' => 'migrations',
                'title' => '3. Database migrations',
                'done' => null, // filled by caller after summary
                'auto' => true,
                'detail' => 'Adds transfer columns / tables (backed up first)',
            ],
            [
                'id' => 'env_policy',
                'title' => '4. Independent transfer mode',
                'done' => $independent && ($envVisitZero || !$envHasVisit),
                'auto' => true,
                'detail' => $independent
                    ? ('Active' . ($envHasVisit ? ' · .env has RHIE_TRANSFER_REQUIRE_VISIT' : ' · using config default — click Setup to pin in .env'))
                    : 'Set RHIE_TRANSFER_REQUIRE_VISIT=0 in Medisoft .env',
                'meta' => [
                    'independent' => $independent,
                    'include_partof' => $partOf,
                    'env_exists' => is_file($envPath),
                    'env_has_require_visit' => $envHasVisit,
                    'env_has_partof' => $envHasPart,
                ],
            ],
            [
                'id' => 'logs',
                'title' => '5. Log folders',
                'done' => $logsOk,
                'auto' => true,
                'detail' => $logsOk ? 'rhie-local/logs ready' : 'Create rhie-local/logs (+ service_state, cache, locks)',
            ],
            [
                'id' => 'services',
                'title' => '6. Sync services (systemd)',
                'done' => PHP_OS_FAMILY === 'Windows' ? null : ($unitsInstalled && $systemdEnv),
                'auto' => false,
                'needs_sudo' => true,
                'detail' => PHP_OS_FAMILY === 'Windows'
                    ? 'On Windows use Upload Manager to run batches'
                    : ($unitsInstalled && $systemdEnv
                        ? 'Units + /etc/rhie/rhie.env present'
                        : 'Run one terminal command (install + enable)'),
                'meta' => ['units' => $units, 'systemd_env' => $systemdEnv],
            ],
            [
                'id' => 'verify',
                'title' => '7. Verify',
                'done' => null,
                'auto' => false,
                'detail' => 'HIE reachable · rhie-sync running · Preview works',
            ],
        ],
    ];
}

try {
    if ($action === 'status') {
        $steps = et_build_steps($ROOT);
        // Pull migration / DB state from summary.php logic lightly
        $summaryUrl = $ROOT . '/transfert/deploy/summary.php';
        $migDone = null;
        $state = null;
        if (is_file($summaryUrl)) {
            // Inline minimal migration check
            require_once $ROOT . '/link.php';
            $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $colsHere = [];
            foreach ($dbh->query("SELECT table_name t, column_name c FROM information_schema.columns
                WHERE table_schema = DATABASE() AND table_name IN ('referral','referral_feedback','users','encounter_main','rhie_upload_sync_log')")
                ->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
                $colsHere[$t . '.' . $c] = true;
            }
            $tablesHere = array_flip($dbh->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN));
            $allDone = true;
            foreach (array_merge(
                glob($ROOT . '/db/migrations/2026_09_*.sql') ?: [],
                glob($ROOT . '/db/migrations/2026_10_30_referral_receiving_service.sql') ?: []
            ) as $f) {
                $sql = (string) file_get_contents($f);
                if (preg_match_all("/table_name\s*=\s*'(\w+)'\s+AND\s+column_name\s*=\s*'(\w+)'/i", $sql, $m, PREG_SET_ORDER)) {
                    foreach ($m as $x) {
                        if (!isset($colsHere[$x[1] . '.' . $x[2]])) {
                            $allDone = false;
                        }
                    }
                }
                if (preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?(\w+)`?/i', $sql, $m)) {
                    foreach ($m[1] as $t) {
                        if (!isset($tablesHere[$t])) {
                            $allDone = false;
                        }
                    }
                }
            }
            $migDone = $allDone;
            $state = $allDone ? 'ready' : 'migrate';
        }
        foreach ($steps['steps'] as &$st) {
            if ($st['id'] === 'migrations') {
                $st['done'] = $migDone;
                $st['detail'] = $migDone ? 'All transfer migrations applied' : 'Migrations still needed — Setup All will apply them';
            }
        }
        unset($st);

        $webSafePending = 0;
        $sudoPending = 0;
        foreach ($steps['steps'] as $st) {
            if ($st['done'] === true || $st['done'] === null && $st['id'] === 'verify') {
                continue;
            }
            if (!empty($st['needs_sudo'])) {
                $sudoPending++;
            } elseif (!empty($st['auto']) || $st['done'] === false) {
                if (!empty($st['auto']) && $st['done'] === false) {
                    $webSafePending++;
                } elseif ($st['done'] === false && empty($st['auto'])) {
                    // manual
                }
            }
        }

        echo json_encode([
            'ok' => true,
            'action' => 'status',
            'db_state' => $state,
            'policy' => RhieTransferUploadPolicy::modeLabel(),
            'independent' => !RhieTransferUploadPolicy::requireVisitForUpload(),
            'steps' => $steps['steps'],
            'web_safe_pending' => $webSafePending,
            'sudo_pending' => $sudoPending,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($method !== 'POST' && !in_array($action, ['apply_env', 'ensure_logs', 'run_safe'], true)) {
        // allow GET for status only; for mutating actions require POST, but also accept GET run=yes style for simplicity from same page
    }

    // Mutating actions: accept POST or GET with confirm=yes (same pattern as migrate.php)
    $confirm = ($_GET['confirm'] ?? $_POST['confirm'] ?? '') === 'yes';
    if (in_array($action, ['apply_env', 'ensure_logs', 'run_safe', 'apply_policy'], true) && !$confirm) {
        echo json_encode(['ok' => false, 'error' => 'Pass confirm=yes to apply changes']);
        exit;
    }

    $results = [];

    if ($action === 'apply_env' || $action === 'run_safe' || $action === 'apply_policy') {
        $results['env'] = et_upsert_env($ROOT, [
            'RHIE_TRANSFER_REQUIRE_VISIT' => '0',
            'RHIE_TRANSFER_INCLUDE_PARTOF' => '1',
        ]);
        if (empty($results['env']['ok'])) {
            echo json_encode(['ok' => false, 'action' => $action, 'results' => $results, 'error' => $results['env']['error'] ?? 'env failed']);
            exit;
        }
    }

    if ($action === 'apply_policy') {
        $results['full_transfer'] = et_patch_full_transfer($ROOT);
        if (empty($results['full_transfer']['ok'])) {
            echo json_encode(['ok' => false, 'action' => $action, 'results' => $results, 'error' => $results['full_transfer']['error'] ?? 'policy failed']);
            exit;
        }
    }

    if ($action === 'ensure_logs' || $action === 'run_safe') {
        $results['logs'] = et_ensure_logs($ROOT);
        if (empty($results['logs']['ok'])) {
            echo json_encode(['ok' => false, 'action' => $action, 'results' => $results, 'error' => $results['logs']['error'] ?? 'logs failed']);
            exit;
        }
    }

    $fresh = et_build_steps($ROOT);
    echo json_encode([
        'ok' => true,
        'action' => $action,
        'results' => $results,
        'policy' => RhieTransferUploadPolicy::modeLabel(),
        'independent' => !RhieTransferUploadPolicy::requireVisitForUpload(),
        'next' => PHP_OS_FAMILY === 'Windows'
            ? 'Open Upload Manager and start sync / upload pending transfers.'
            : 'If sync services are not installed yet, run the one-line terminal command shown on the deployment page (Way 2 / Step 6).',
        'steps' => $fresh['steps'],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
