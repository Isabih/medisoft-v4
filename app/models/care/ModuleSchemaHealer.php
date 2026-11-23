<?php
require_once __DIR__ . '/ModuleMigrationModel.php';
require_once __DIR__ . '/SchemaRecorder.php';
require_once __DIR__ . '/MigrationAudit.php';
require_once __DIR__ . '/../maternity/MigrationModel.php';

/**
 * ModuleSchemaHealer — every table and every column of every migrated module, checked and repaired
 * (23 Nov 2026). Used by Settings → Database Migrations (settings/migrations.php) on each load.
 *
 * Modules: the ModuleMigrationModel registry (dental, care, nutrition, mental, ipd, eye, asrh, surgery, cancer)
 * and Maternity (its own runner).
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
        return array_merge(array_keys(ModuleMigrationModel::MODULES), ['maternity']);
    }

    private function runner(string $module): object
    {
        return $module === 'maternity'
            ? new MigrationModel($this->db, null, $this->backupDir)
            : new ModuleMigrationModel($this->db, $module, null, $this->backupDir);
    }

    private function replay(string $module): array
    {
        return $this->replays[$module] ??= SchemaReplay::run($this->db, $module);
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
        foreach ($rep['tables'] as $t => $def) {
            $live = $this->liveColumns($t);
            $cols = array_keys($def['columns']);
            $miss = $live === null ? $cols : array_values(array_filter($cols, fn($c) => !isset($live[strtolower($c)])));
            $tables[$t] = ['owner' => $module, 'exists' => $live !== null, 'expected' => count($cols), 'present' => count($cols) - count($miss), 'missing' => $miss];
            $n += count($cols);
            if ($live === null || $miss) $missingAny = true;
        }
        $errors = [];
        foreach ($rep['errors'] as $v => $msg) $errors[] = "migration $v could not be read: " . MigrationAudit::redact($msg);
        $ledger = false; $pending = [];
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
            foreach ($this->replay($module)['tables'] as $t => $def) {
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
                    if ($bk) $log[] = "  (backup of $t before the change: db/$bk)";
                } catch (Throwable $e) {
                    $errors[] = "$t: " . MigrationAudit::redact($e->getMessage());
                }
            }
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(' . $this->db->quote($lock) . ')');
        }
        return ['log' => $log, 'errors' => $errors];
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
