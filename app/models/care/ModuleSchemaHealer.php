<?php
require_once __DIR__ . '/ModuleMigrationModel.php';
require_once __DIR__ . '/SchemaRecorder.php';
require_once __DIR__ . '/MigrationAudit.php';
require_once __DIR__ . '/StaticSchemaExtractor.php';
require_once __DIR__ . '/MedisoftPortable.php';
require_once __DIR__ . '/../maternity/MigrationModel.php';

/**
 * ModuleSchemaHealer — every table and every column of every migrated module, checked and repaired
 * (23 Nov 2026). Used by Settings → Database Migrations (settings/migrations.php) on each load.
 *
 * Modules: the ModuleMigrationModel registry (dental, care, nutrition, mental, ipd, eye, asrh, surgery, cancer),
 * Maternity (its own runner), and the modules with their own runners: Family Planning, NCDs (HEARTS360), HIV Care,
 * and the shared tables changed by db/migrations/*.sql (see EXTERNAL).
 *
 * "Expected" = what the module's own migration files build. SchemaReplay replays them against a simulated empty
 * database, so the list follows the files automatically when a new migration is added. Maternity also checks the
 * base tables it extends and every field its forms save (app/models/maternity/SchemaHealModel.php).
 *
 * heal(), when even one thing is missing:
 *   1. ledger missing but tables present -> adopt (records what is already in place)
 *   2. pending migrations                 -> the module runner's own up() (backup first, prefix guard)
 *   3. a table still missing              -> its CREATE TABLE IF NOT EXISTS, as the migration wrote it
 *   4. a column still missing             -> backup of the table, then ALTER TABLE ... ADD COLUMN with the migration's
 *                                            definition (NOT NULL without a DEFAULT becomes NULL: existing rows)
 * Steps 3-4 run through the runner's exec(), so the module's prefix guard still refuses any other table.
 * Only CREATE and ADD: no column is modified, renamed or dropped, seed rows are never replayed, no row is touched.
 */
class ModuleSchemaHealer
{
    /**
     * 23 Nov 2026: modules with their OWN runner (not ModuleMigrationModel). Their expected schema is read from the
     * files by StaticSchemaExtractor (nothing is executed). Their pending migrations stay with their own runner,
     * which their deployment page already runs automatically; while one is pending this healer changes nothing for
     * that module (some of those migrations add a column without checking first and would then fail).
     *   prefix   only tables with this prefix may be created / altered here (null: only tables named in the files)
     *   ledger   [table, version column, how the version is read from a file name] or the db/migrations SQL ledger
     */
    const EXTERNAL = [
        'fp'        => ['label' => 'Family Planning',  'files' => ['fp/db/migrations/*.php', 'fp/db/migrations/*.sql'], 'prefix' => 'fp_',  'ledger' => 'fp_schema_migrations',  'page' => 'settings/dashboard.php',      'waitWhilePending' => true,  'createTables' => true],
        'hearts360' => ['label' => 'NCDs (HEARTS360)', 'files' => ['hearts360/db/migrations/*.php'],                   'prefix' => 'ncd_', 'ledger' => 'ncd_schema_migrations', 'page' => 'settings/ncd_deployment.php', 'waitWhilePending' => true,  'createTables' => true],
        'hivcare'   => ['label' => 'HIV Care',         'files' => ['hivcare/db/migrations/*.php'],                     'prefix' => 'hiv_', 'ledger' => 'hiv_schema_migrations', 'page' => 'settings/hiv_deployment.php', 'waitWhilePending' => false, 'createTables' => true],
        /* HIV prevention services: no migration runner; the tables are defined in the deployment page and the module API
           (CREATE TABLE IF NOT EXISTS), both read here. lab_visit_status is shared by the six. */
        'prep'      => ['label' => 'PrEP Management',  'files' => ['settings/prep_deployment.php', 'prep/api/index.php'],   'prefix' => null, 'ledger' => null, 'page' => 'settings/prep_deployment.php',  'waitWhilePending' => false, 'createTables' => true],
        'pep'       => ['label' => 'PEP Management',   'files' => ['settings/pep_deployment.php', 'pep/api/index.php'],     'prefix' => null, 'ledger' => null, 'page' => 'settings/pep_deployment.php',   'waitWhilePending' => false, 'createTables' => true],
        'hts'       => ['label' => 'HIV Testing Services', 'files' => ['settings/hts_deployment.php', 'hts/api/index.php'], 'prefix' => null, 'ledger' => null, 'page' => 'settings/hts_deployment.php',   'waitWhilePending' => false, 'createTables' => true],
        'kpop'      => ['label' => 'Key Population',   'files' => ['settings/kpop_deployment.php', 'kpop/api/index.php'],   'prefix' => null, 'ledger' => null, 'page' => 'settings/kpop_deployment.php',  'waitWhilePending' => false, 'createTables' => true],
        'vmmc'      => ['label' => 'VMMC',             'files' => ['settings/vmmc_deployment.php', 'vmmc/api/index.php'],   'prefix' => null, 'ledger' => null, 'page' => 'settings/vmmc_deployment.php',  'waitWhilePending' => false, 'createTables' => true],
        'disco'     => ['label' => 'Discordant Couples', 'files' => ['settings/disco_deployment.php', 'disco/api/index.php'], 'prefix' => null, 'ledger' => null, 'page' => 'settings/disco_deployment.php', 'waitWhilePending' => false, 'createTables' => true],
        /* Pharmacy: creating its tables also seeds a catalogue, so its page keeps that a button. Here: missing COLUMNS only. */
        'pharmacy'  => ['label' => 'Pharmacy (Dispensing, Stock, RMS)', 'files' => ['pharmacy/setup_verification.php', 'pharmacy/stock/api/_rms_tables.php', 'pharmacy/stock/api/_rms_sync_lib.php'], 'prefix' => null, 'ledger' => null, 'page' => 'settings/pharmacy_deployment.php', 'waitWhilePending' => false, 'createTables' => false],
        /* db/migrations/*.sql, run once each by db/auto_migrate.php (E-transfer, Internal Transfer, users, Irembo, night duty ...).
           Every file there must be idempotent (its own rule), so columns are repaired even while a file is pending or failed. */
        'core'      => ['label' => 'Shared Medisoft tables (db/migrations/*.sql)', 'files' => ['db/migrations/*.sql'], 'prefix' => null, 'ledger' => '_medisoft_sql_migrations', 'page' => 'settings/migrations.php', 'waitWhilePending' => false, 'createTables' => true],
    ];

    private PDO $db;
    private ?string $backupDir;
    /** @var array<string,array> replay cache per module */
    private array $replays = [];

    public function __construct(PDO $db, ?string $backupDir = null)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->backupDir = $backupDir;
    }

    public static function modules(): array
    {
        return array_merge(array_keys(ModuleMigrationModel::MODULES), ['maternity'], array_keys(self::EXTERNAL));
    }

    public static function label(string $module): string
    {
        if (isset(self::EXTERNAL[$module])) return self::EXTERNAL[$module]['label'];
        if ($module === 'maternity') return 'Maternity';
        return ModuleMigrationModel::MODULES[$module]['label'] ?? $module;
    }

    private static function root(): string { return realpath(__DIR__ . '/../../..') ?: dirname(__DIR__, 3); }

    private function runner(string $module): object
    {
        return $module === 'maternity'
            ? new MigrationModel($this->db, null, $this->backupDir)
            : new ModuleMigrationModel($this->db, $module, null, $this->backupDir);
    }

    private function replay(string $module): array
    {
        if (isset(self::EXTERNAL[$module])) {
            return $this->replays[$module] ??= StaticSchemaExtractor::extract(self::externalFiles($module));
        }
        return $this->replays[$module] ??= SchemaReplay::run($this->db, $module);
    }

    /** Source files of an external module (plain glob() patterns, no GLOB_BRACE: it is missing on some systems). */
    private static function externalFiles(string $module): array
    {
        $out = [];
        foreach (self::EXTERNAL[$module]['files'] as $pat) {
            foreach (glob(self::root() . '/' . $pat) ?: [] as $f) if (is_file($f)) $out[] = $f;
        }
        return array_values(array_unique($out));
    }

    /** Pending migrations of an external module: file versions its ledger does not list as applied. */
    private function externalPending(string $module): array
    {
        $meta = self::EXTERNAL[$module];
        if ($meta['ledger'] === null) return [];                // no runner, nothing can be pending
        $files = self::externalFiles($module);
        if ($module === 'core') {
            $names = array_map('basename', $files);
            $done = [];
            try {
                foreach ($this->db->query("SELECT filename, status FROM `_medisoft_sql_migrations`")->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if ($r['status'] === 'applied') $done[$r['filename']] = true;
                }
            } catch (Throwable $e) { /* ledger not created yet: everything is pending */ }
            return array_values(array_filter($names, fn($n) => !isset($done[$n])));
        }
        $versions = [];
        foreach ($files as $f) if (preg_match('/^(\d{3,})_.*\.php$/i', basename($f), $m)) $versions[$m[1]] = true;
        $applied = [];
        if ($this->liveColumns($meta['ledger']) !== null) {
            foreach ($this->db->query('SELECT version FROM `' . $meta['ledger'] . '`')->fetchAll(PDO::FETCH_COLUMN) as $v) $applied[(string) $v] = true;
        }
        $pending = array_keys(array_diff_key($versions, $applied));
        sort($pending, SORT_STRING);
        return $pending;
    }

    private function liveColumns(string $t): ?array
    {
        $s = $this->db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $s->execute([$t]);
        $cols = $s->fetchAll(PDO::FETCH_COLUMN);
        if ($cols) return array_change_key_case(array_flip($cols), CASE_LOWER);
        $s = $this->db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $s->execute([$t]);
        return (int) $s->fetchColumn() ? [] : null;      // null = table missing
    }

    /**
     * Read-only. ['ok', 'tables' => [t => [exists, expected, present, missing[]]], 'columns' => n,
     *             'ledger', 'pending' => [versions], 'errors' => [..]]
     */
    public function check(string $module): array
    {
        if ($module === 'maternity') {
            require_once __DIR__ . '/../maternity/SchemaHealModel.php';
            $c = (new SchemaHealModel($this->db))->check();
            $n = 0; foreach ($c['tables'] as $r) $n += $r['expected'];
            $errors = $c['migrations']['error'] ? [$c['migrations']['error']] : [];
            foreach ($c['core'] as $t => $ok) if (!$ok) $errors[] = "core table $t is missing (never created automatically)";
            if ($c['migrations']['broken']) $errors[] = 'applied but not in place: ' . implode(', ', $c['migrations']['broken']);
            return ['ok' => $c['ok'], 'tables' => $c['tables'], 'columns' => $n, 'ledger' => $c['migrations']['ledger'],
                'pending' => $c['migrations']['pending'], 'errors' => $errors];
        }

        $rep = $this->replay($module);
        $tables = []; $n = 0; $missingAny = false;
        $external = isset(self::EXTERNAL[$module]);
        foreach ($rep['tables'] as $key => $def) {
            $t = $def['name'] ?? $key;                       // exact case: table names are case-sensitive on Linux MySQL
            $live = $this->liveColumns($t);
            $cols = array_keys($def['columns']);
            $miss = $live === null ? $cols : array_values(array_filter($cols, fn($c) => !isset($live[strtolower($c)])));
            $tables[$t] = ['owner' => !empty($def['partial']) ? 'shared' : $module, 'exists' => $live !== null, 'expected' => count($cols), 'present' => count($cols) - count($miss), 'missing' => $miss];
            $n += count($cols);
            if ($live === null || $miss) $missingAny = true;
        }
        $errors = [];
        foreach ($rep['errors'] as $v => $msg) $errors[] = "migration $v could not be read: " . MigrationAudit::redact($msg);
        $ledger = false; $pending = [];
        if ($external) {
            try {
                $pending = $this->externalPending($module);
                $ledger = self::EXTERNAL[$module]['ledger'] === null || $this->liveColumns(self::EXTERNAL[$module]['ledger']) !== null;
            } catch (Throwable $e) {
                $errors[] = 'status: ' . MigrationAudit::redact($e->getMessage());
            }
            if ($module === 'core') $ledger = true;                 // auto_migrate creates its ledger on the first request
            $okPending = !self::EXTERNAL[$module]['waitWhilePending'] || !$pending;
            return ['ok' => !$missingAny && $okPending && !$errors, 'tables' => $tables, 'columns' => $n,
                'ledger' => $ledger, 'pending' => $pending, 'errors' => $errors, 'page' => self::EXTERNAL[$module]['page']];
        }
        try {
            $st = $this->runner($module)->status();
            $ledger = !empty($st['ledger']);
            foreach ($st['migrations'] as $r) if ($r['state'] === 'pending') $pending[] = $r['version'];
        } catch (Throwable $e) {
            $errors[] = 'status: ' . MigrationAudit::redact($e->getMessage());
        }
        return ['ok' => !$missingAny && $ledger && !$pending && !$errors, 'tables' => $tables, 'columns' => $n,
            'ledger' => $ledger, 'pending' => $pending, 'errors' => $errors];
    }

    /** Repairs one module. ['log' => [...], 'errors' => [...]] */
    public function heal(string $module, string $by): array
    {
        if ($module === 'maternity') {
            require_once __DIR__ . '/../maternity/SchemaHealModel.php';
            return (new SchemaHealModel($this->db))->heal($by);
        }

        if (isset(self::EXTERNAL[$module])) return $this->healExternal($module);

        $log = []; $errors = [];
        $lock = 'medisoft_schema_heal_' . $module;
        if ((string) $this->db->query('SELECT GET_LOCK(' . $this->db->quote($lock) . ', 20)')->fetchColumn() !== '1') {
            return ['log' => [], 'errors' => ['another repair of this module is running; reload in a moment']];
        }
        try {
            $run = $this->runner($module);

            /* 1 + 2: the module's own runner */
            try {
                if (!$run->ledgerExists()) {
                    $present = false;
                    foreach ($run->available() as $mig) if (($mig['def']['verify'])($this->db, $run)) { $present = true; break; }
                    if ($present) {
                        $ad = $run->adopt($by);
                        $log[] = 'ledger started; already in place: ' . ($ad ? implode(', ', $ad) : 'none');
                    }
                }
                $r = $run->up($by);
                foreach ($r['log'] as $l) if ($l !== 'nothing pending') $log[] = 'migration ' . MigrationAudit::redact((string) $l);
                if (empty($r['ok'])) $errors[] = 'a migration failed: ' . MigrationAudit::redact((string) end($r['log']));
            } catch (Throwable $e) {
                $errors[] = 'migrations: ' . MigrationAudit::redact($e->getMessage());
            }

            /* 3 + 4: what the files define but the database still lacks */
            foreach ($this->replay($module)['tables'] as $key => $def) {
                $t = $def['name'] ?? $key;
                try {
                    $live = $this->liveColumns($t);
                    if ($live === null) {
                        $sql = preg_replace('/^\s*CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS)/i', 'CREATE TABLE IF NOT EXISTS ', $def['create']);
                        $run->exec($sql);
                        $log[] = "created table $t";
                        $live = $this->liveColumns($t) ?? [];
                    }
                    $add = array_filter($def['columns'], fn($d, $c) => !isset($live[strtolower($c)]), ARRAY_FILTER_USE_BOTH);
                    if (!$add) continue;
                    $bk = $run->backup([$t], 'heal_' . $t);
                    foreach ($add as $c => $d) {
                        $run->exec("ALTER TABLE `$t` ADD COLUMN `$c` " . self::addDef($d));
                        $log[] = "added $t.$c";
                    }
                    if ($bk) $log[] = "  (backup of $t before the change: $bk)";
                } catch (Throwable $e) {
                    $errors[] = "$t: " . MigrationAudit::redact($e->getMessage());
                }
            }
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(' . $this->db->quote($lock) . ')');
        }
        return ['log' => $log, 'errors' => $errors];
    }

    /** External module: create missing tables / add missing columns read from its files (never runs its migrations). */
    private function healExternal(string $module): array
    {
        $meta = self::EXTERNAL[$module];
        $log = []; $errors = [];
        $pending = $this->externalPending($module);
        if ($pending && $meta['waitWhilePending']) {
            return ['log' => [], 'errors' => [count($pending) . ' migration(s) of ' . $meta['label'] . ' are pending (' . implode(', ', array_slice($pending, 0, 8))
                . '). Its deployment page (' . $meta['page'] . ') applies them automatically; open it, then reload this page and any missing column is added.']];
        }
        $lock = 'medisoft_schema_heal_' . $module;
        if ((string) $this->db->query('SELECT GET_LOCK(' . $this->db->quote($lock) . ', 20)')->fetchColumn() !== '1') {
            return ['log' => [], 'errors' => ['another repair of this module is running; reload in a moment']];
        }
        try {
            foreach ($this->replay($module)['tables'] as $key => $def) {
                $t = $def['name'] ?? $key;
                if ($meta['prefix'] !== null && stripos($t, $meta['prefix']) !== 0) continue;   // boundary: never another module's table
                try {
                    $live = $this->liveColumns($t);
                    if ($live === null) {
                        if (!empty($def['partial']) || empty($def['create'])) { $errors[] = "table $t is missing; it is created by the host database, not by these migration files"; continue; }
                        if (empty($meta['createTables'])) { $errors[] = "table $t is missing; create it with the button on " . $meta['page'] . ' (it also seeds data)'; continue; }
                        $sql = preg_replace('/^\s*CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS)/i', 'CREATE TABLE IF NOT EXISTS ', $def['create']);
                        $this->db->exec('SET FOREIGN_KEY_CHECKS = 0');
                        try { $this->db->exec(MedisoftPortable::portableSql($this->db, $sql)); } finally { $this->db->exec('SET FOREIGN_KEY_CHECKS = 1'); }
                        $log[] = "created table $t";
                        $live = $this->liveColumns($t) ?? [];
                    }
                    $add = array_filter($def['columns'], fn($d, $c) => !isset($live[strtolower($c)]), ARRAY_FILTER_USE_BOTH);
                    if (!$add) continue;
                    $bk = $this->backupTable($t, $module);
                    foreach ($add as $c => $d) {
                        $this->db->exec("ALTER TABLE `$t` ADD COLUMN `$c` " . self::addDef($d));
                        $log[] = "added $t.$c";
                    }
                    if ($bk) $log[] = "  (backup of $t before the change: $bk)";
                } catch (Throwable $e) {
                    $errors[] = "$t: " . MigrationAudit::redact($e->getMessage());
                }
            }
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(' . $this->db->quote($lock) . ')');
        }
        return ['log' => $log, 'errors' => $errors];
    }

    /** Structure + rows of one table, written before it is changed (same format as the module runners). */
    private function backupTable(string $t, string $module): ?string
    {
        if ($this->liveColumns($t) === null) return null;
        [$fh, $file] = MedisoftPortable::openInFirstWritable(MedisoftPortable::backupDirs($this->backupDir ?: self::root() . DIRECTORY_SEPARATOR . 'db'),
            'backup_' . date('Ymd_His') . "_{$module}_before_heal_{$t}.sql");
        fwrite($fh, "-- backup before the $module schema repair, " . date('c') . "\n");
        $create = $this->db->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_ASSOC);
        fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n" . ($create['Create Table'] ?? '') . ";\n");
        foreach ($this->db->query("SELECT * FROM `$t`", PDO::FETCH_ASSOC) as $row) {
            $vals = array_map(fn($x) => $x === null ? 'NULL' : $this->db->quote((string) $x), array_values($row));
            fwrite($fh, "INSERT INTO `$t` (`" . implode('`,`', array_keys($row)) . "`) VALUES (" . implode(',', $vals) . ");\n");
        }
        fclose($fh);
        return $file;
    }

    /** Definition for a column added to an EXISTING table. */
    public static function addDef(string $d): string
    {
        if (stripos($d, 'AUTO_INCREMENT') !== false) return 'INT UNSIGNED NULL';   // a new key on a table with rows needs a decision
        $d = preg_replace('/\bPRIMARY\s+KEY\b|\bUNIQUE(\s+KEY)?\b/i', '', $d);       // keys are not re-created column by column
        if (stripos($d, 'NOT NULL') !== false && stripos($d, 'DEFAULT') === false) {
            $d = preg_replace('/\bNOT\s+NULL\b/i', 'NULL', $d);
        }
        return trim(preg_replace('/\s+/', ' ', $d));
    }
}
