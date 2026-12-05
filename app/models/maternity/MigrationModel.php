<?php
require_once __DIR__ . '/../care/MedisoftPortable.php';   // 23 Nov 2026: same behaviour on Windows, Linux and macOS, MySQL 5.7 / 8 and MariaDB
/**
 * MigrationModel — schema migrations for the maternity module (28 Sep 2026).
 *
 * Ledger table `maternity_schema_migrations` (version, name, checksum, applied_at,
 * applied_by, adopted, duration_ms). Migration files live in db/migrations/maternity/
 * as NNN_slug.php and return:
 *   ['name' => 'human name',
 *    'verify' => function (PDO $db): bool   // true when the DB is already in this state
 *    'up'     => function (PDO $db, MigrationModel $m): void   // idempotent steps
 *    'tables' => ['maternity', ...]]        // tables touched (backed up before `up`)
 *
 * Guard: only objects in ALLOWED_TABLES may be created / altered / dropped through
 * exec(). Anything else aborts the run. DDL is not transactional in MySQL, so every
 * `up` is written to be re-runnable (column-exists checks) and the run stops on the
 * first failure.
 */
class MigrationModel
{
    const LEDGER = 'maternity_schema_migrations';
    const ALLOWED_TABLES = [
        'maternity', 'surveillance', 'gynecology', 'progress_note', 'newborn_details',
        'postpartum', 'postnatal', 'delivery_provider', 'maternity_cpon', 'maternity_discharge',
        'maternity_transfer', 'newborn_disability', 'maternity_schema_migrations',
        'labour_care_entries', 'labour_newborn_records', 'maternal_records',
    ];

    private PDO $db;
    private string $dir;
    private string $backupDir;

    public function __construct(PDO $db, ?string $migrationsDir = null, ?string $backupDir = null)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->dir = $migrationsDir ?: realpath(__DIR__ . '/../../../db/migrations/maternity');
        $this->backupDir = $backupDir ?: realpath(__DIR__ . '/../../../db');
    }

    /* ---------------- schema helpers (used by migrations and the selftest) ---------------- */

    public function databaseName(): string { return (string) $this->db->query('SELECT DATABASE()')->fetchColumn(); }

    public function tableExists(string $t): bool
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $s->execute([$t]); return (int) $s->fetchColumn() > 0;
    }

    public function columnExists(string $t, string $c): bool
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $s->execute([$t, $c]); return (int) $s->fetchColumn() > 0;
    }

    public function columnType(string $t, string $c): ?string
    {
        $s = $this->db->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $s->execute([$t, $c]); $v = $s->fetchColumn(); return $v === false ? null : (string) $v;
    }

    public function columns(string $t): array
    {
        $s = $this->db->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION");
        $s->execute([$t]); return $s->fetchAll(PDO::FETCH_COLUMN);
    }

    public function indexExists(string $t, string $name): bool
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
        $s->execute([$t, $name]); return (int) $s->fetchColumn() > 0;
    }

    /** Guarded DDL: refuses any statement that names a table outside ALLOWED_TABLES. */
    public function exec(string $sql): void
    {
        $this->guard($sql);
        $this->db->exec(MedisoftPortable::portableSql($this->db, $sql));   // RENAME COLUMN -> CHANGE on MySQL 5.7 / MariaDB < 10.5
    }

    public function guard(string $sql): void
    {
        $re = '/\b(?:CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|ALTER\s+TABLE|DROP\s+TABLE(?:\s+IF\s+EXISTS)?|RENAME\s+TABLE|TRUNCATE(?:\s+TABLE)?|CREATE\s+(?:UNIQUE\s+)?INDEX\s+\S+\s+ON|DROP\s+INDEX\s+\S+\s+ON|INSERT\s+INTO|UPDATE|DELETE\s+FROM)\s+`?([A-Za-z0-9_]+)`?/i';
        if (!preg_match_all($re, $sql, $m)) {
            throw new RuntimeException('Guard: statement not recognised as maternity DDL/DML: ' . substr($sql, 0, 80));
        }
        foreach ($m[1] as $t) {
            if (!in_array($t, self::ALLOWED_TABLES, true)) {
                throw new RuntimeException("Guard: table `$t` is outside the maternity object set — refused");
            }
        }
        // RENAME TABLE a TO b: check the target too (RENAME COLUMN x TO y is not a table)
        if (preg_match('/^\s*RENAME\s+TABLE/i', $sql) && preg_match_all('/\bTO\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m2)) {
            foreach ($m2[1] as $t) if (!in_array($t, self::ALLOWED_TABLES, true) && !preg_match('/^_legacy_/', $t)) {
                throw new RuntimeException("Guard: rename target `$t` refused");
            }
        }
    }

    /* ---------------- ledger ---------------- */

    public function ensureLedger(): void
    {
        $this->exec("CREATE TABLE IF NOT EXISTS `" . self::LEDGER . "` (
            version VARCHAR(8) NOT NULL PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            checksum CHAR(40) NOT NULL,
            applied_at DATETIME NOT NULL,
            applied_by VARCHAR(80) NULL,
            adopted TINYINT(1) NOT NULL DEFAULT 0,
            duration_ms INT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function ledgerExists(): bool { return $this->tableExists(self::LEDGER); }

    public function applied(): array
    {
        if (!$this->ledgerExists()) return [];
        $rows = $this->db->query("SELECT * FROM `" . self::LEDGER . "` ORDER BY version")->fetchAll(PDO::FETCH_ASSOC);
        $out = []; foreach ($rows as $r) $out[$r['version']] = $r; return $out;
    }

    /** All migration files on disk: version => [file, name, checksum, def]. */
    public function available(): array
    {
        $out = [];
        foreach (glob($this->dir . '/[0-9][0-9][0-9]_*.php') as $file) {
            $version = substr(basename($file), 0, 3);
            $def = require $file;
            if (!is_array($def) || !isset($def['name'], $def['up'], $def['verify'])) throw new RuntimeException("Bad migration file " . basename($file));
            $out[$version] = ['file' => basename($file), 'name' => $def['name'], 'checksum' => MedisoftPortable::checksum($file), 'checksum_raw' => sha1_file($file), 'def' => $def];
        }
        ksort($out);
        return $out;
    }

    public function status(): array
    {
        $applied = $this->applied();
        $rows = [];
        foreach ($this->available() as $v => $mig) {
            $a = $applied[$v] ?? null;
            $state = $a ? (MedisoftPortable::sameChecksum($a['checksum'], $mig) ? ($a['adopted'] ? 'adopted' : 'applied') : 'applied (file edited!)') : 'pending';
            $rows[] = ['version' => $v, 'name' => $mig['name'], 'file' => $mig['file'], 'state' => $state,
                'in_db' => (bool) ($mig['def']['verify'])($this->db, $this), 'applied_at' => $a['applied_at'] ?? null];
        }
        return ['database' => $this->databaseName(), 'ledger' => $this->ledgerExists(), 'migrations' => $rows];
    }

    /** Records versions whose `verify` passes but which are not in the ledger (pre-runner DBs). */
    public function adopt(string $by): array
    {
        $this->ensureLedger();
        $applied = $this->applied(); $done = [];
        foreach ($this->available() as $v => $mig) {
            if (isset($applied[$v])) continue;
            if (($mig['def']['verify'])($this->db, $this)) {
                $this->record($v, $mig, $by, true, 0); $done[] = $v;
            }
        }
        return $done;
    }

    /** Applies pending migrations in order; stops at the first failure. */
    public function up(string $by): array
    {
        $available = $this->available();
        if (!$this->ledgerExists()) {
            // refuse when maternity objects exist but no ledger: adopt first
            $any = false; foreach ($available as $mig) if (($mig['def']['verify'])($this->db, $this)) { $any = true; break; }
            if ($any) throw new RuntimeException('Migrations already present in this database but no ledger: run ?action=adopt first');
            $this->ensureLedger();
        }
        $applied = $this->applied(); $log = [];
        foreach ($available as $v => $mig) {
            if (isset($applied[$v])) {
                if (!MedisoftPortable::sameChecksum($applied[$v]['checksum'], $mig)) $log[] = "$v: WARNING file edited after it was applied (checksum differs)";
                continue;
            }
            $t0 = microtime(true);
            $backup = $this->backup($mig['def']['tables'] ?? [], $v);
            try {
                ($mig['def']['up'])($this->db, $this);
                if (!($mig['def']['verify'])($this->db, $this)) throw new RuntimeException("$v verify() still false after up()");
            } catch (Throwable $e) {
                $log[] = "$v FAILED: " . $e->getMessage() . ($backup ? " (backup: $backup)" : '');
                return ['ok' => false, 'log' => $log];
            }
            $this->record($v, $mig, $by, false, (int) ((microtime(true) - $t0) * 1000));
            $log[] = "$v applied — {$mig['name']}" . ($backup ? " (backup: $backup)" : '');
        }
        return ['ok' => true, 'log' => $log ?: ['nothing pending']];
    }

    private function record(string $v, array $mig, string $by, bool $adopted, ?int $ms): void
    {
        $s = $this->db->prepare("INSERT INTO `" . self::LEDGER . "` (version, name, checksum, applied_at, applied_by, adopted, duration_ms) VALUES (?,?,?,NOW(),?,?,?)");
        $s->execute([$v, $mig['name'], $mig['checksum'], $by, $adopted ? 1 : 0, $ms]);
    }

    /** Ledger row for a migration applied outside the batch up() — SchemaHealModel runs
     *  stragglers one by one when the batch stopped on an earlier failure. */
    public function recordApplied(string $v, array $mig, string $by): void
    {
        $this->record($v, $mig, $by, false, null);
    }

    /** Structure + data dump of the tables a migration touches, before it runs. */
    public function backup(array $tables, string $tag): ?string
    {
        $tables = array_filter($tables, fn($t) => $this->tableExists($t));
        if (!$tables) return null;
        [$fh, $file] = $this->openBackupFile('backup_' . date('Ymd_His') . '_before_' . $tag . '.sql');
        fwrite($fh, "-- backup before maternity migration $tag, " . $this->databaseName() . ', ' . date('c') . "\n");
        foreach ($tables as $t) {
            $create = $this->db->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_ASSOC);
            fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n" . $create['Create Table'] . ";\n");
            foreach ($this->db->query("SELECT * FROM `$t`") as $row) {
                $vals = array_map(fn($x) => $x === null ? 'NULL' : $this->db->quote((string) $x), array_values($row));
                fwrite($fh, "INSERT INTO `$t` (`" . implode('`,`', array_keys($row)) . "`) VALUES (" . implode(',', $vals) . ");\n");
            }
        }
        fclose($fh);
        return $file;
    }

    /** 23 Nov 2026: opens the backup file in the first folder PHP may write to (MedisoftPortable::backupDirs: db/,
     *  db/backups/, PHP upload temp, XAMPP temp, then the system temp folder). (db/ refused new files on some machines, which stopped every migration with
     *  "fwrite(): Argument #1 must be of type resource, bool given".) Returns [handle, full path]. */
    private function openBackupFile(string $name): array
    {
        return MedisoftPortable::openInFirstWritable(MedisoftPortable::backupDirs($this->backupDir), $name);
    }
}
