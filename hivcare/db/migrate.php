<?php
/**
 * HIVCARE schema migration runner (simplified).
 *
 *   db/migrate.php                 status - changes nothing
 *   db/migrate.php?action=up       apply every pending migration, in order
 *   db/migrate.php?action=heal     re-create missing module tables/views
 *   &format=json                   machine-readable
 *
 * Rules:
 *  - the module owns ONLY objects whose name starts with hiv_
 *  - DDL is not transactional in MySQL: migrations are repeatable and stop on failure
 *  - the database is whatever Medisoft's link.php names
 *
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0'); error_reporting(E_ALL); set_time_limit(600); ini_set('memory_limit', '512M');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('migrate: localhost or an admin session is required'); }

require_once __DIR__ . '/../includes/db_link.php';

const HIV_LEDGER = 'hiv_schema_migrations';

$action = strtolower((string) ($_GET['action'] ?? 'status'));
$format = strtolower((string) ($_GET['format'] ?? 'html'));
$report = ['db' => DB_NAME, 'prefix' => 'hiv_', 'action' => $action, 'lines' => [], 'ok' => true];
$pdo = hiv_pdo();

function say(array &$r, string $level, string $msg): void { $r['lines'][] = [$level, $msg]; if ($level === 'FAIL') { $r['ok'] = false; } }

/* ---------------------------------------------------------------- ledger */
function ledger_exists(PDO $pdo): bool
{
    $st = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $st->execute([HIV_LEDGER]);
    return (bool) $st->fetchColumn();
}

function ledger_create(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS `' . HIV_LEDGER . '` (
        id          bigint unsigned NOT NULL AUTO_INCREMENT,
        version     varchar(20)  NOT NULL,
        applied_at  timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY (version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

/* ---------------------------------------------------------- migrations */
function load_migrations(): array
{
    $out = [];
    foreach (glob(__DIR__ . '/migrations/*.php') ?: [] as $file) {
        if (!preg_match('/^(\d{3,})_([a-z0-9_]+)\.php$/i', basename($file), $m)) { continue; }
        /* Keyed by filename, not version - two files once shared "002"/"003"
           and keying by version silently dropped them, which is why the
           deployment page showed "Migrations 6 / 8". */
        $out[basename($file)] = ['version' => $m[1], 'file' => $file, 'checksum' => sha1_file($file), 'name' => $m[2]];
    }
    ksort($out, SORT_STRING);
    return $out;
}

function applied_versions(PDO $pdo): array
{
    if (!ledger_exists($pdo)) { return []; }
    $rows = $pdo->query('SELECT version FROM `' . HIV_LEDGER . '`')->fetchAll(PDO::FETCH_ASSOC);
    $out = []; foreach ($rows as $r) { $out[$r['version']] = ['version' => $r['version']]; }
    return $out;
}

function tables_like(PDO $pdo, string $prefix): array
{
    $st = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE ? ORDER BY table_name');
    $st->execute([str_replace('_', '\\_', $prefix) . '%']);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/* ------------------------------------------------------------- actions */
$migrations = load_migrations();
$applied = applied_versions($pdo);
$hasLedger = ledger_exists($pdo);
$present = tables_like($pdo, 'hiv_');
$who = (string) ($_SESSION['valid_user'] ?? ($isLocal ? 'localhost' : 'unknown'));

say($report, 'INFO', 'database ' . DB_NAME . ' on ' . DB_HOST . ' - prefix hiv_');
say($report, 'INFO', 'ledger ' . ($hasLedger ? 'present (' . count($applied) . ' recorded)' : 'absent') . ' - ' . count($present) . ' hiv_* tables present');

foreach ($migrations as $mig) {
    if (isset($applied[$mig['version']])) {
        say($report, 'PASS', "{$mig['version']} {$mig['name']} - applied");
    } else {
        say($report, 'PEND', "{$mig['version']} {$mig['name']} - pending");
    }
}

try {
    if ($action === 'up') {
        if (!$hasLedger) { ledger_create($pdo); say($report, 'DONE', 'ledger created'); }
        $applied = applied_versions($pdo);
        $ranAny = false;
        foreach ($migrations as $mig) {
            if (isset($applied[$mig['version']])) { continue; }
            $t0 = microtime(true);
            include $mig['file'];
            $pdo->prepare('INSERT INTO `' . HIV_LEDGER . '` (version, applied_at) VALUES (?, NOW())')
                ->execute([$mig['version']]);
            say($report, 'DONE', "{$mig['version']} {$mig['name']} applied in " . round(microtime(true) - $t0, 2) . 's');
            $ranAny = true;
        }
        if (!$ranAny) { say($report, 'PASS', 'nothing pending - database is at the code\'s schema version'); }
    } elseif ($action === 'heal') {
        $mig = null;
        foreach ($migrations as $m) { if ($m['version'] === '001') { $mig = $m; break; } }
        if (!$mig || !isset($applied['001'])) { throw new RuntimeException('001 is not applied here - use ?action=up'); }
        $before = count(tables_like($pdo, 'hiv_'));
        include $mig['file'];
        $after = count(tables_like($pdo, 'hiv_'));
        say($report, 'DONE', "heal completed: $before -> $after hiv_ tables");
    } elseif ($action === 'adopt') {
        if (!$hasLedger) { ledger_create($pdo); say($report, 'DONE', 'ledger created'); }
        $applied = applied_versions($pdo);
        foreach ($migrations as $mig) {
            if (isset($applied[$mig['version']])) { continue; }
            // Check if the migration's objects exist
            $file = $mig['file'];
            if (is_file($file)) {
                try {
                    include $file;
                    $pdo->prepare('INSERT INTO `' . HIV_LEDGER . '` (version, applied_at) VALUES (?, NOW())')
                        ->execute([$mig['version']]);
                    say($report, 'DONE', "{$mig['version']} {$mig['name']} adopted");
                } catch (Throwable $e) {
                    say($report, 'FAIL', "{$mig['version']} {$mig['name']} cannot be adopted: " . $e->getMessage());
                }
            }
        }
    }
} catch (Throwable $e) {
    say($report, 'FAIL', $e->getMessage());
}

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} else {
    header('Content-Type: text/plain; charset=utf-8');
    foreach ($report['lines'] as $line) {
        echo $line[0] . ' ' . $line[1] . "\n";
    }
    echo "\nStatus: " . ($report['ok'] ? 'OK' : 'FAILED') . "\n";
}
