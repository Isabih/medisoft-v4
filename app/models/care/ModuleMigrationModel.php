<?php
require_once __DIR__ . '/MedisoftPortable.php';   // 23 Nov 2026: same behaviour on Windows, Linux and macOS, MySQL 5.7 / 8 and MariaDB
/**
 * ModuleMigrationModel — one schema-migration runner for prefix-bounded care modules (14 Oct 2026).
 *
 * Same file format, ledger columns, adopt/up semantics and backups as the maternity runner
 * (app/models/maternity/MigrationModel.php, left untouched), generalised by module so that the
 * dental module and the shared care tables do not each copy it (mental-health doc §6 phase 1:
 * "generalise ... to take a module name: preferable, one runner").
 *
 *   module   prefix   ledger                    migrations
 *   dental   dn_      dn_schema_migrations      db/migrations/dental/NNN_slug.php
 *   care     care_    care_schema_migrations    db/migrations/care/NNN_slug.php
 *   nutrition nut_    nut_schema_migrations     db/migrations/nutrition/NNN_slug.php
 *   mental   mh_      mh_schema_migrations      db/migrations/mental/NNN_slug.php
 *   ipd      ipd_     ipd_schema_migrations     db/migrations/ipd/NNN_slug.php
 *   eye      eye_     eye_schema_migrations     db/migrations/eye/NNN_slug.php
 *   surgery  sg_      sg_schema_migrations      db/migrations/surgery/NNN_slug.php
 *   anc      anc_     anc_schema_migrations     db/migrations/anc/NNN_slug.php   (CPN, service 2)
 *
 * Optional keys used by Settings → Database Migrations: label, requires (module ids that
 * must have no pending migration), selftest (true when that module has a read-only self-test).
 *
 * Boundary guard (spec §6 phase 1 "boundary guard on dn_"): every statement run through exec()
 * must name only objects that start with the module prefix; anything else aborts the run. So a
 * migration here can never touch a host table (orders, patients, acts …).
 *
 * Migration file:  return ['name' => '…', 'tables' => [...], 'verify' => fn(PDO, self): bool,
 *                          'up' => fn(PDO, self): void, 'down' => fn(PDO, self): void (optional)];
 */
class ModuleMigrationModel
{
    const MODULES = [
        'dental'    => ['prefix' => 'dn_',   'dir' => 'dental',    'label' => 'Dental',        'selftest' => true],
        'care'      => ['prefix' => 'care_', 'dir' => 'care',      'label' => 'Care',          'selftest' => false],
        'nutrition' => ['prefix' => 'nut_',  'dir' => 'nutrition', 'label' => 'Nutrition',     'selftest' => true],
        'mental'    => ['prefix' => 'mh_',   'dir' => 'mental',    'label' => 'Mental Health', 'requires' => ['care'], 'selftest' => true],
        'ipd'       => ['prefix' => 'ipd_',  'dir' => 'ipd',       'label' => 'Inpatient',     'requires' => ['care'], 'selftest' => true],
        'eye'       => ['prefix' => 'eye_',  'dir' => 'eye',       'label' => 'Eye care',      'selftest' => true],
        'asrh'      => ['prefix' => 'asrh_', 'dir' => 'asrh',      'label' => 'Adolescent Sexual and Reproductive Health', 'selftest' => true],        // 29 Oct 2026, PLANS/10-asrh
        'surgery'   => ['prefix' => 'sg_',   'dir' => 'surgery',   'label' => 'Surgery',       'requires' => ['care'], 'selftest' => true],         // 2 Nov 2026, PLANS/12-surgery
        'cancer'    => ['prefix' => 'cancer_', 'dir' => 'cancer',  'label' => 'Cancer Screening', 'selftest' => true],                            // 17 Nov 2026, Breast + Cervical
        'anc'       => ['prefix' => 'anc_',  'dir' => 'anc',       'label' => 'ANC (CPN)',     'selftest' => false],                           // 8 Dec 2026, the CPN record (service 2): db/migrations/anc
        'physio'    => ['prefix' => 'phy_',  'dir' => 'physio',    'label' => 'Physiotherapy', 'selftest' => true],                        // 18 Dec 2026, service 15: Physio exam + settings (also in db/migrations/2026_12_18_phy_*.sql)
    ];

    private PDO $db;
    private string $module;
    private string $prefix;
    private string $ledger;
    private string $dir;
    private string $backupDir;
    private bool $locked = false;

    public function __construct(PDO $db, string $module, ?string $migrationsDir = null, ?string $backupDir = null)
    {
        if (!isset(self::MODULES[$module])) throw new InvalidArgumentException("Unknown module '$module'");
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->module = $module;
        $this->prefix = self::MODULES[$module]['prefix'];
        $this->ledger = $this->prefix . 'schema_migrations';
        $root = realpath(__DIR__ . '/../../..');
        $this->dir = $migrationsDir ?: $root . '/db/migrations/' . self::MODULES[$module]['dir'];
        $this->backupDir = $backupDir ?: $root . '/db';
    }

    public function prefix(): string { return $this->prefix; }
    public function ledgerName(): string { return $this->ledger; }

    /* ---------------- schema helpers (used by migrations and the selftest) ---------------- */

    public function databaseName(): string { return (string) $this->db->query('SELECT DATABASE()')->fetchColumn(); }

    public function tableExists(string $t): bool
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $s->execute([$t]); return (int) $s->fetchColumn() > 0;
    }

    public function columns(string $t): array
    {
        $s = $this->db->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION");
        $s->execute([$t]); return $s->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Module tables (by prefix) that exist in this database. */
    public function moduleTables(): array
    {
        $s = $this->db->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ? ORDER BY TABLE_NAME");
        $s->execute([str_replace('_', '\\_', $this->prefix) . '%']); return $s->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Foreign keys declared on module tables that point OUTSIDE the module (must be none). */
    public function foreignKeysOutside(): array
    {
        $s = $this->db->prepare("SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
                                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ? AND REFERENCED_TABLE_NAME IS NOT NULL");
        $s->execute([str_replace('_', '\\_', $this->prefix) . '%']);
        return array_values(array_filter($s->fetchAll(PDO::FETCH_ASSOC), fn($r) => strpos($r['REFERENCED_TABLE_NAME'], $this->prefix) !== 0));
    }

    /** Guarded DDL/DML: refuses any statement that names an object outside the module prefix. */
    public function exec(string $sql): void
    {
        $this->guard($sql);
        $this->db->exec(MedisoftPortable::portableSql($this->db, $sql));   // RENAME COLUMN -> CHANGE on MySQL 5.7 / MariaDB < 10.5
    }

    public function guard(string $sql): void
    {
        $re = '/\b(?:CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|ALTER\s+TABLE|DROP\s+TABLE(?:\s+IF\s+EXISTS)?|RENAME\s+TABLE|TRUNCATE(?:\s+TABLE)?|CREATE\s+(?:UNIQUE\s+)?INDEX\s+\S+\s+ON|DROP\s+INDEX\s+\S+\s+ON|INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE|DELETE\s+FROM|REFERENCES|CREATE\s+(?:OR\s+REPLACE\s+)?VIEW|DROP\s+VIEW(?:\s+IF\s+EXISTS)?)\s+`?([A-Za-z0-9_.]+)`?/i';
        // column / FK clauses that contain a DML keyword but name no object
        $scan = preg_replace('/\bON\s+(?:UPDATE|DELETE)\s+(?:CURRENT_TIMESTAMP(?:\(\d*\))?|CASCADE|RESTRICT|SET\s+NULL|SET\s+DEFAULT|NO\s+ACTION)/i', ' ', $sql);
        if (!preg_match_all($re, $scan, $m)) {
            throw new RuntimeException("Guard: statement not recognised as {$this->module} DDL/DML: " . substr($sql, 0, 80));
        }
        foreach ($m[1] as $t) {
            if (strpos($t, '.') !== false || stripos($t, $this->prefix) !== 0) {
                throw new RuntimeException("Guard: object `$t` is outside the {$this->prefix} boundary — refused");
            }
        }
        if (preg_match('/^\s*RENAME\s+TABLE/i', $sql) && preg_match_all('/\bTO\s+`?([A-Za-z0-9_.]+)`?/i', $sql, $m2)) {
            foreach ($m2[1] as $t) if (stripos($t, $this->prefix) !== 0) throw new RuntimeException("Guard: rename target `$t` refused");
        }
    }

    /* ---------------- ledger ---------------- */

    public function ensureLedger(): void
    {
        $this->exec("CREATE TABLE IF NOT EXISTS `{$this->ledger}` (
            version VARCHAR(8) NOT NULL PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            checksum CHAR(40) NOT NULL,
            applied_at DATETIME NOT NULL,
            applied_by VARCHAR(80) NULL,
            adopted TINYINT(1) NOT NULL DEFAULT 0,
            duration_ms INT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function ledgerExists(): bool { return $this->tableExists($this->ledger); }

    public function applied(): array
    {
        if (!$this->ledgerExists()) return [];
        $rows = $this->db->query("SELECT * FROM `{$this->ledger}` ORDER BY version")->fetchAll(PDO::FETCH_ASSOC);
        $out = []; foreach ($rows as $r) $out[$r['version']] = $r; return $out;
    }

    public function available(): array
    {
        $out = [];
        foreach (glob($this->dir . '/[0-9][0-9][0-9]_*.php') ?: [] as $file) {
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
                'tables' => array_values($mig['def']['tables'] ?? []),
                'in_db' => (bool) ($mig['def']['verify'])($this->db, $this),
                'applied_at' => $a['applied_at'] ?? null, 'applied_by' => $a['applied_by'] ?? null];
        }
        return ['module' => $this->module, 'database' => $this->databaseName(), 'ledger' => $this->ledgerExists(), 'migrations' => $rows];
    }

    public function pending(): array
    {
        return array_values(array_filter($this->status()['migrations'], fn($r) => $r['state'] === 'pending'));
    }

    public function adopt(string $by): array
    {
        $this->lock();
        try {
            $this->ensureLedger();
            $applied = $this->applied(); $done = [];
            foreach ($this->available() as $v => $mig) {
                if (isset($applied[$v])) continue;
                if (($mig['def']['verify'])($this->db, $this)) { $this->record($v, $mig, $by, true, 0); $done[] = $v; }
            }
            return $done;
        } finally {
            $this->unlock();
        }
    }

    public function up(string $by): array
    {
        $this->lock();
        try {
        $available = $this->available();
        if (!$this->ledgerExists()) {
            foreach ($available as $mig) if (($mig['def']['verify'])($this->db, $this)) {
                throw new RuntimeException('Migrations already present in this database but no ledger: run ?action=adopt first');
            }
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
        } finally {
            $this->unlock();
        }
    }

    /**
     * Reverts the LATEST applied migration through its `down` (backup first). Recovery path for a
     * test or a failed rollout; never needed in normal operation.
     */
    public function down(string $by): array
    {
        $this->lock();
        try {
        $applied = $this->applied();
        if (!$applied) return ['ok' => true, 'log' => ['nothing applied']];
        $v = array_key_last($applied);
        $available = $this->available();
        if (!isset($available[$v])) throw new RuntimeException("$v is in the ledger but its file is missing");
        $def = $available[$v]['def'];
        if (empty($def['down'])) throw new RuntimeException("$v has no down()");
        $backup = $this->backup($def['tables'] ?? [], $v . '_down');
        ($def['down'])($this->db, $this);
        $this->db->prepare("DELETE FROM `{$this->ledger}` WHERE version = ?")->execute([$v]);
        return ['ok' => true, 'log' => ["$v reverted by $by" . ($backup ? " (backup: $backup)" : '')]];
        } finally {
            $this->unlock();
        }
    }

    /** One named lock per module so two Apply clicks cannot run the same migration together. */
    private function lock(): void
    {
        $name = 'medisoft_mig_' . $this->module;
        $got = $this->db->query('SELECT GET_LOCK(' . $this->db->quote($name) . ', 0)')->fetchColumn();
        if ((string) $got !== '1') {
            throw new RuntimeException('Another ' . $this->module . ' migration is already running');
        }
        $this->locked = true;
    }

    private function unlock(): void
    {
        if (!$this->locked) return;
        $name = 'medisoft_mig_' . $this->module;
        $this->db->query('SELECT RELEASE_LOCK(' . $this->db->quote($name) . ')');
        $this->locked = false;
    }

    private function record(string $v, array $mig, string $by, bool $adopted, int $ms): void
    {
        $s = $this->db->prepare("INSERT INTO `{$this->ledger}` (version, name, checksum, applied_at, applied_by, adopted, duration_ms) VALUES (?,?,?,NOW(),?,?,?)");
        $s->execute([$v, $mig['name'], $mig['checksum'], $by, $adopted ? 1 : 0, $ms]);
    }

    /** Structure + data dump of the (module) tables a migration touches, before it runs. */
    public function backup(array $tables, string $tag): ?string
    {
        $tables = array_filter($tables, fn($t) => stripos($t, $this->prefix) === 0 && $this->tableExists($t));
        if (!$tables) return null;
        [$fh, $file] = $this->openBackupFile('backup_' . date('Ymd_His') . "_{$this->module}_before_" . $tag . '.sql');
        fwrite($fh, "-- backup before {$this->module} migration $tag, " . $this->databaseName() . ', ' . date('c') . "\n");
        foreach ($tables as $t) {
            $create = $this->db->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_ASSOC);
            fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n" . $create['Create Table'] . ";\n");
            foreach ($this->db->query("SELECT * FROM `$t`", PDO::FETCH_ASSOC) as $row) {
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
