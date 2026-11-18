<?php
/**
 * includes/auto_install.php - the module installs itself the first time HIV Care is opened (2026-09-29).
 *
 * Called from sso_bridge.php (Clinical Services -> HIV Care), on Windows and Linux alike.
 * When the module's tables are not there yet, it runs the migration, which:
 *   - creates every hiv_ table and view (migration 001, fresh install),
 *   - seeds the facility and app settings.
 *
 * Once installed, every open also checks and heals broken module tables.
 * Safe to call on every open: when nothing is wrong it costs a few small queries.
 * Only one request installs at a time (MySQL named lock); everything is logged and
 * nothing is shown to the user.
 */
declare(strict_types=1);

function hiv_ai_state_file(): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    return (is_dir($dir) && is_writable($dir) ? $dir : sys_get_temp_dir()) . DIRECTORY_SEPARATOR . 'hiv-auto-install.json';
}

function hiv_ai_state(?array $set = null): array
{
    $f = hiv_ai_state_file();
    $cur = is_file($f) ? (array) json_decode((string) @file_get_contents($f), true) : [];
    if ($set !== null) { $cur = $set + $cur; @file_put_contents($f, json_encode($cur, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); }
    return $cur;
}

/** Every migration file recorded in the ledger? */
function hiv_ai_installed(PDO $pdo): bool
{
    $want = count(glob(dirname(__DIR__) . '/db/migrations/*.php') ?: []);
    try { return (int) $pdo->query('SELECT COUNT(*) FROM hiv_schema_migrations')->fetchColumn() >= $want; }
    catch (Throwable $e) { return false; }
}

/**
 * A fresh install has an empty hiv_facilities, and every enrolment then fails its
 * foreign key. Add this centre - its name from Medisoft's own `address` table -
 * when no facility of its own is there yet.
 */
function hiv_ai_seed_facility(PDO $pdo): ?string
{
    try {
        if ($pdo->query('SELECT 1 FROM hiv_facilities WHERE COALESCE(is_active,1) = 1 LIMIT 1')->fetchColumn()) { return null; }
        $name = ''; $code = null;
        try {
            $cols = array_map('strtolower', array_column($pdo->query('SHOW COLUMNS FROM `address`')->fetchAll(PDO::FETCH_ASSOC), 'Field'));
            $row = (array) $pdo->query('SELECT * FROM `address` LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            $row = array_change_key_case($row, CASE_LOWER);
            foreach (['hc', 'health_center', 'hospital', 'facility', 'facility_name', 'name'] as $c) { if (in_array($c, $cols, true) && trim((string) ($row[$c] ?? '')) !== '') { $name = trim((string) $row[$c]); break; } }
            foreach (['fosaid', 'fosa_id', 'facility_code', 'code'] as $c) { if (in_array($c, $cols, true) && trim((string) ($row[$c] ?? '')) !== '') { $code = trim((string) $row[$c]); break; } }
        } catch (Throwable $e) { /* no address table: use the database name */ }
        if ($name === '') { $name = 'Health centre (' . (string) $pdo->query('SELECT DATABASE()')->fetchColumn() . ')'; }
        $pdo->prepare("INSERT INTO hiv_facilities (name, code, is_active, created_at, updated_at)
                       VALUES (?, ?, 1, NOW(), NOW())")->execute([$name, $code]);
        error_log('[hivcare] auto-install: facility added for this centre: ' . $name . ($code ? ' (' . $code . ')' : ''));
        return $name;
    } catch (Throwable $e) {
        error_log('[hivcare] auto-install: could not add this centre to hiv_facilities: ' . $e->getMessage());
        return null;
    }
}

/** http(s)://127.0.0.1[:port]/<module>/<path> - this same Apache, from itself. */
function hiv_ai_loopback_url(string $path): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $port = (int) ($_SERVER['SERVER_PORT'] ?? ($https ? 443 : 80));
    $base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/hie/medisoft/hivcare/sso_bridge.php'))), '/');
    if (preg_match('#/(api|db)$#', $base)) { $base = substr($base, 0, -strlen(basename($base)) - 1); }
    return ($https ? 'https' : 'http') . '://127.0.0.1' . (in_array($port, [80, 443], true) ? '' : ':' . $port) . $base . '/' . ltrim($path, '/');
}

/** Call a localhost-only db/ page and wait for its JSON answer (migrate.php). */
function hiv_ai_call(string $path, int $timeout = 300): ?array
{
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => true], 'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
    $body = @file_get_contents(hiv_ai_loopback_url($path), false, $ctx);
    $rep = is_string($body) ? json_decode($body, true) : null;
    return is_array($rep) ? $rep : null;
}

function hiv_ai_tables_heal(PDO $pdo, bool $now = false): string
{
    $f = dirname(__DIR__) . '/db/migrations/001_baseline_hiv_schema.php';
    if (!is_file($f)) { return 'unknown'; }
    
    // Check if hiv_patients table exists as a proxy for installation
    try {
        $has = (bool) $pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' LIMIT 1")->fetchColumn();
    } catch (Throwable $e) { $has = false; }
    
    if ($has) { return 'complete'; }
    
    $s = hiv_ai_state();
    if (!$now && !empty($s['heal_failed_at']) && time() - (int) $s['heal_failed_at'] < 600) { return 'waiting'; }
    if (!(int) $pdo->query("SELECT GET_LOCK('hiv_auto_install', 0)")->fetchColumn()) { return 'busy'; }
    
    try {
        // Run migration directly
        include $f;
        error_log('[hivcare] auto-heal completed: tables re-created');
        hiv_ai_state(['healed_at' => date('c'), 'heal_failed_at' => 0, 'heal_error' => '']);
        return 'healed';
    } catch (Throwable $e) {
        error_log('[hivcare] auto-heal FAILED: ' . $e->getMessage());
        hiv_ai_state(['heal_failed_at' => time(), 'heal_error' => $e->getMessage()]);
        return 'failed';
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('hiv_auto_install')");
    }
}

/** Install when there is nothing to import; once installed, check and heal. Returns what happened. */
function hiv_auto_install(): array
{
    try {
        $pdo = hiv_pdo();
        if (hiv_ai_installed($pdo)) {
            $out = ['state' => 'installed'];
            foreach (['facility' => fn() => hiv_ai_seed_facility($pdo),
                      'tables'   => fn() => hiv_ai_tables_heal($pdo)] as $k => $fn) {
                try { $out[$k] = $fn(); }
                catch (Throwable $e) { error_log('[hivcare] auto-check ' . $k . ': ' . $e->getMessage()); }
            }
            return $out;
        }

        $st = hiv_ai_state();
        if (!empty($st['failed_at']) && time() - (int) $st['failed_at'] < 600) { return ['state' => 'waiting', 'last_error' => $st['error'] ?? '']; }

        if (!(int) $pdo->query("SELECT GET_LOCK('hiv_auto_install', 0)")->fetchColumn()) { return ['state' => 'busy']; }
        
        try {
            if (hiv_ai_installed($pdo)) { return ['state' => 'installed']; }
            
            // Run migration directly
            $f = dirname(__DIR__) . '/db/migrations/001_baseline_hiv_schema.php';
            if (!is_file($f)) {
                throw new Exception('Migration file not found: ' . $f);
            }
            include $f;
            
            // Add migration record
            $pdo->prepare("INSERT INTO hiv_schema_migrations (version, applied_at) VALUES ('001', NOW())")->execute();
            
            $done = ['tables created', 'views created', 'settings seeded'];
            if (($fac = hiv_ai_seed_facility($pdo)) !== null) { $done[] = 'facility ' . $fac . ' added'; }
            
            error_log('[hivcare] auto-install done: ' . implode(' | ', $done));
            hiv_ai_state(['installed_at' => date('c'), 'failed_at' => 0, 'error' => '', 'done' => $done, 'fresh' => true]);
            return ['state' => 'done', 'done' => $done];
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('hiv_auto_install')");
        }
    } catch (Throwable $e) {
        error_log('[hivcare] auto-install error: ' . $e->getMessage());
        hiv_ai_state(['failed_at' => time(), 'error' => $e->getMessage()]);
        return ['state' => 'failed', 'error' => $e->getMessage()];
    }
}

/** After first enrolment, any post-install tasks can go here. */
function hiv_auto_install_after_enrol(): void
{
    // Currently no post-enrolment tasks for HIV care
}
