<?php
require_once __DIR__ . '/MigrationModel.php';
require_once __DIR__ . '/SelftestModel.php';
require_once __DIR__ . '/MaternitySchemaReference.php';

/**
 * SchemaHealModel — checks every table and column the maternity module needs, and repairs what is missing
 * (23 Nov 2026). Used by settings/maternity_deployment.php on every load.
 *
 * What "needed" means, column by column:
 *   1. the base layout of the 20 tables the module writes or reads (MaternitySchemaReference::TABLES);
 *   2. what the versioned migrations in db/migrations/maternity/ add (each migration's own verify());
 *   3. every field the code saves: MaternityRecordModel::FIELDS and the child-table lists of SelftestModel.
 *
 * heal() repairs, in this order, and stops nothing on a single failure (each step is logged):
 *   a. a missing table of the reference        -> CREATE TABLE (maternity-owned and shared tables alike)
 *   b. a missing column of the reference        -> backup of that table, then ALTER TABLE ... ADD COLUMN
 *   c. the migration ledger missing             -> adopt (records what is already in place)
 *   d. pending migrations                       -> MigrationModel::up() (which backs up each table first)
 *   e. an applied migration whose verify() now fails (a column dropped since) -> its up() again (all are
 *      idempotent); a pending one the batch never reached -> applied individually and recorded
 * It only ever CREATEs and ADDs: no column is modified, renamed or dropped, no row is changed.
 * The four core tables (patients, upid_patients, orders, clientts) are checked, never created.
 */
class SchemaHealModel
{
    const LOCK = 'medisoft_maternity_schema_heal';

    private PDO $db;
    private MigrationModel $mig;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->mig = new MigrationModel($db);
    }

    /** Live column names of a table, lower-cased => real name ([] when the table is missing). */
    private function live(string $t): array
    {
        $out = [];
        foreach ($this->mig->columns($t) as $c) $out[strtolower($c)] = $c;
        return $out;
    }

    /** Every column the module needs, per table: reference base columns + fields the code saves. */
    public function expected(): array
    {
        $need = [];
        foreach (MaternitySchemaReference::TABLES as $t => $def) $need[$t] = array_keys($def['columns']);
        $need['maternity'] = array_merge($need['maternity'], MaternityRecordModel::FIELDS);
        foreach (SelftestModel::CHILD_TABLES as $t => $cols) {
            $cols = isset(SelftestModel::MODELS[$t]) ? (SelftestModel::MODELS[$t])::FIELDS : $cols;
            $need[$t] = array_merge($need[$t] ?? [], $cols);
        }
        foreach ($need as $t => $cols) $need[$t] = array_values(array_unique($cols));
        return $need;
    }

    /** Read-only report: per table exists / expected / missing columns, core tables, migrations. */
    public function check(): array
    {
        $tables = [];
        foreach ($this->expected() as $t => $cols) {
            $exists = $this->mig->tableExists($t);
            $live = $exists ? $this->live($t) : [];
            $missing = $exists ? array_values(array_filter($cols, fn($c) => !isset($live[strtolower($c)]))) : $cols;
            $tables[$t] = ['owner' => MaternitySchemaReference::TABLES[$t]['owner'] ?? 'maternity', 'exists' => $exists,
                'expected' => count($cols), 'present' => count($cols) - count($missing), 'missing' => $missing];
        }
        $core = [];
        foreach (MaternitySchemaReference::CORE as $t) $core[$t] = $this->mig->tableExists($t);

        $migs = ['ledger' => false, 'pending' => [], 'broken' => [], 'error' => null];
        try {
            $st = $this->mig->status();
            $migs['ledger'] = $st['ledger'];
            foreach ($st['migrations'] as $r) {
                if ($r['state'] === 'pending') $migs['pending'][] = $r['version'];
                elseif (!$r['in_db']) $migs['broken'][] = $r['version'];
            }
            $migs['total'] = count($st['migrations']);
        } catch (Throwable $e) {
            $migs['error'] = $e->getMessage();
        }

        $ok = !array_filter($tables, fn($r) => !$r['exists'] || $r['missing'])
            && !in_array(false, $core, true) && $migs['ledger'] && !$migs['pending'] && !$migs['broken'] && !$migs['error'];
        return ['ok' => $ok, 'tables' => $tables, 'core' => $core, 'migrations' => $migs];
    }

    /** Repairs everything check() can find a definition for. Returns ['log' => [...], 'errors' => [...]]. */
    public function heal(string $by): array
    {
        $log = []; $errors = [];
        $got = (int) $this->db->query("SELECT GET_LOCK('" . self::LOCK . "', 20)")->fetchColumn();
        if ($got !== 1) return ['log' => [], 'errors' => ['another repair is running; reload in a moment']];
        try {
            /* a + b: the reference layout */
            foreach (MaternitySchemaReference::TABLES as $t => $def) {
                try {
                    if (!$this->mig->tableExists($t)) {
                        $this->db->exec($this->createSql($t, $def));
                        $log[] = "created table $t (" . count($def['columns']) . ' base columns)';
                        continue;
                    }
                    $live = $this->live($t);
                    $add = array_filter($def['columns'], fn($d, $c) => !isset($live[strtolower($c)]), ARRAY_FILTER_USE_BOTH);
                    if (!$add) continue;
                    $bk = $this->mig->backup([$t], 'heal_' . $t);
                    foreach ($add as $c => $d) {
                        $this->db->exec("ALTER TABLE `$t` ADD COLUMN `$c` " . $this->addDef($c, $d, $def['pk']));
                        $log[] = "added $t.$c";
                    }
                    if ($bk) $log[] = "  (backup of $t before the change: $bk)";
                } catch (Throwable $e) {
                    $errors[] = "$t: " . $e->getMessage();
                }
            }

            /* c + d: the versioned migrations */
            try {
                if (!$this->mig->ledgerExists()) {
                    $ad = $this->mig->adopt($by);
                    $log[] = 'migration ledger created' . ($ad ? '; already in place: ' . implode(', ', $ad) : '');
                }
                $r = $this->mig->up($by);
                foreach ($r['log'] as $l) if ($l !== 'nothing pending') $log[] = "migration $l";
                if (!$r['ok']) $errors[] = 'a migration failed: ' . end($r['log']);
            } catch (Throwable $e) {
                $errors[] = 'migrations: ' . $e->getMessage();
            }

            /* e: every migration whose verify() still fails — applied ones get their changes
               back, and pending ones the batch up() never reached (it stops on the first
               failure, so one refusing migration used to starve all later ones: this is how
               newborn_disability could stay missing forever) are applied individually. */
            try {
                foreach ($this->mig->available() as $v => $m) {
                    if (($m['def']['verify'])($this->db, $this->mig)) continue;
                    $wasApplied = isset($this->mig->applied()[$v]);
                    try {
                        $this->mig->backup($m['def']['tables'] ?? [], 'reapply_' . $v);
                        ($m['def']['up'])($this->db, $this->mig);
                        if (!($m['def']['verify'])($this->db, $this->mig)) {
                            $errors[] = "migration $v: still not in place after " . ($wasApplied ? 're-applying' : 'applying');
                            continue;
                        }
                        if ($wasApplied) $log[] = "re-applied migration $v ({$m['name']}): its changes were missing";
                        else {
                            $log[] = "applied migration $v ({$m['name']}): the batch run had stopped before reaching it";
                            try { $this->mig->recordApplied($v, $m, $by); }
                            catch (Throwable $e) { $errors[] = "migration $v applied but could not be recorded in the ledger: " . $e->getMessage(); }
                        }
                    } catch (Throwable $e) {
                        $errors[] = "migration $v: " . $e->getMessage();
                    }
                }
            } catch (Throwable $e) {
                $errors[] = 'migration re-check: ' . $e->getMessage();
            }
        } finally {
            $this->db->query("SELECT RELEASE_LOCK('" . self::LOCK . "')");
        }
        return ['log' => $log, 'errors' => $errors];
    }

    private function createSql(string $t, array $def): string
    {
        $lines = [];
        foreach ($def['columns'] as $c => $d) {
            $lines[] = "  `$c` " . ($c === $def['pk'] ? preg_replace('/\s+AUTO_INCREMENT\b/i', '', $d) . ' AUTO_INCREMENT' : $d);
        }
        if ($def['pk']) $lines[] = "  PRIMARY KEY (`{$def['pk']}`)";
        foreach ($def['keys'] as $k) $lines[] = "  $k";
        return "CREATE TABLE IF NOT EXISTS `$t` (\n" . implode(",\n", $lines) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    }

    /** Definition used when a column is added to an existing table. A missing primary-key column is added as a
     *  plain nullable INT (a table that has rows cannot get a new AUTO_INCREMENT key without a decision).
     *  NOT NULL without a DEFAULT becomes NULL: on a table that already has rows MySQL strict mode refuses it for
     *  dates / datetimes, and the existing rows have no value for the new column anyway. */
    private function addDef(string $c, string $d, ?string $pk): string
    {
        if ($c === $pk) return 'INT NULL';
        if (stripos($d, 'NOT NULL') !== false && stripos($d, 'DEFAULT') === false) {
            $d = preg_replace('/\bNOT\s+NULL\b/i', 'NULL', $d);
        }
        return $d;
    }
}
