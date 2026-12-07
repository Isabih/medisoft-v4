<?php
require_once __DIR__ . '/ModuleMigrationModel.php';
require_once __DIR__ . '/../maternity/MigrationModel.php';

/**
 * Schema replay for Settings → Database Migrations (23 Nov 2026).
 *
 * Works out, for one module, EVERY table and column its migrations produce, without touching the database:
 * each migration's up() is replayed in version order against a simulated, empty database. exec() records the
 * statement instead of running it, and updates the simulation (CREATE TABLE, ALTER TABLE ADD / DROP / CHANGE /
 * RENAME COLUMN, RENAME TABLE, DROP TABLE), so tableExists() / columns() / columnExists() answer what the
 * earlier migrations would have built. Statements that are not DDL (INSERT seeds, UPDATE ...) are recorded but
 * never replayed by the healer.
 *
 * Result of SchemaReplay::run(): ['tables' => [lower-case table => ['name' => exact name, 'columns' => [col => definition], 'create' => SQL]],
 *                                  'errors' => [version => message]]
 */
trait SchemaSimulation
{
    /** @var array<string,array{columns:array<string,string>,create:string}> */
    public array $sim = [];
    public array $recorded = [];

    public function exec(string $sql): void
    {
        $this->guard($sql);                    // same boundary rules as a real run
        $this->recorded[] = $sql;
        SchemaReplay::apply($this->sim, $sql);
    }
    public function tableExists(string $t): bool { return isset($this->sim[strtolower($t)]); }
    public function columns(string $t): array { return array_keys($this->sim[strtolower($t)]['columns'] ?? []); }
    public function columnExists(string $t, string $c): bool
    {
        foreach ($this->columns($t) as $x) if (strcasecmp($x, $c) === 0) return true;
        return false;
    }
    public function columnType(string $t, string $c): ?string
    {
        foreach ($this->sim[strtolower($t)]['columns'] ?? [] as $x => $d) if (strcasecmp($x, $c) === 0) return strtok($d, ' ');
        return null;
    }
    public function indexExists(string $t, string $name): bool { return false; }
}

class ModuleSchemaRecorder extends ModuleMigrationModel { use SchemaSimulation; }
class MaternitySchemaRecorder extends MigrationModel { use SchemaSimulation; }

class SchemaReplay
{
    /** Replays every migration file of a module. $module: a ModuleMigrationModel::MODULES id or 'maternity'. */
    public static function run(PDO $db, string $module): array
    {
        $rec = $module === 'maternity' ? new MaternitySchemaRecorder($db) : new ModuleSchemaRecorder($db, $module);
        $errors = [];
        foreach ($rec->available() as $v => $mig) {
            try {
                ($mig['def']['up'])($db, $rec);
            } catch (Throwable $e) {
                $errors[$v] = $e->getMessage();
            }
        }
        return ['tables' => $rec->sim, 'errors' => $errors];
    }

    /** Updates the simulated schema with one statement. */
    public static function apply(array &$sim, string $sql): void
    {
        $s = trim(preg_replace('#/\*.*?\*/#s', ' ', $sql));
        $s = preg_replace('/^\s*--[^\n]*$/m', '', $s);

        if (preg_match('/^CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?\s*\((.*)\)([^)]*)$/is', $s, $m)) {
            $t = strtolower($m[2]);
            if (isset($sim[$t]) && $m[1] !== '') return;                  // IF NOT EXISTS on an existing table
            $cols = [];
            foreach (self::splitTop($m[3]) as $part) {
                $part = trim($part);
                if ($part === '' || preg_match('/^(PRIMARY|KEY|INDEX|UNIQUE|CONSTRAINT|FOREIGN|FULLTEXT|SPATIAL|CHECK)\b/i', $part)) continue;
                if (preg_match('/^`?(\w+)`?\s+(.+)$/s', $part, $c)) $cols[$c[1]] = self::clean($c[2]);
            }
            $sim[$t] = ['name' => $m[2], 'columns' => $cols, 'create' => $s];   // key lower-case for lookups; 'name' = exact case (Linux MySQL is case-sensitive)
            return;
        }
        if (preg_match('/^ALTER\s+TABLE\s+`?(\w+)`?\s+(.*)$/is', $s, $m)) {
            $t = strtolower($m[1]);
            if (!isset($sim[$t])) return;
            foreach (self::splitTop($m[2]) as $cl) {
                $cl = trim($cl);
                if (preg_match('/^ADD\s+(?:COLUMN\s+)?(?!(?:PRIMARY|KEY|INDEX|UNIQUE|CONSTRAINT|FOREIGN|FULLTEXT|SPATIAL|CHECK)\b)`?(\w+)`?\s+(.+)$/is', $cl, $c)) {
                    $sim[$t]['columns'][$c[1]] = self::clean($c[2]);
                } elseif (preg_match('/^DROP\s+(?:COLUMN\s+)?(?!(?:PRIMARY|KEY|INDEX|FOREIGN|CONSTRAINT|CHECK)\b)`?(\w+)`?\s*$/i', $cl, $c)) {
                    self::unsetCol($sim[$t]['columns'], $c[1]);
                } elseif (preg_match('/^RENAME\s+COLUMN\s+`?(\w+)`?\s+TO\s+`?(\w+)`?/i', $cl, $c)) {
                    $d = self::getCol($sim[$t]['columns'], $c[1]);
                    self::unsetCol($sim[$t]['columns'], $c[1]);
                    $sim[$t]['columns'][$c[2]] = $d ?? 'TEXT NULL';
                } elseif (preg_match('/^CHANGE\s+(?:COLUMN\s+)?`?(\w+)`?\s+`?(\w+)`?\s+(.+)$/is', $cl, $c)) {
                    self::unsetCol($sim[$t]['columns'], $c[1]);
                    $sim[$t]['columns'][$c[2]] = self::clean($c[3]);
                } elseif (preg_match('/^MODIFY\s+(?:COLUMN\s+)?`?(\w+)`?\s+(.+)$/is', $cl, $c)) {
                    self::unsetCol($sim[$t]['columns'], $c[1]);
                    $sim[$t]['columns'][$c[1]] = self::clean($c[2]);
                } elseif (preg_match('/^RENAME\s+(?:TO|AS)?\s*`?(\w+)`?\s*$/i', $cl, $c)) {
                    $sim[strtolower($c[1])] = $sim[$t]; $sim[strtolower($c[1])]['name'] = $c[1]; unset($sim[$t]); $t = strtolower($c[1]);
                }
            }
            return;
        }
        if (preg_match('/^RENAME\s+TABLE\s+(.+)$/is', $s, $m)) {
            foreach (self::splitTop($m[1]) as $pair) {
                if (preg_match('/`?(\w+)`?\s+TO\s+`?(\w+)`?/i', $pair, $c) && isset($sim[strtolower($c[1])])) {
                    $sim[strtolower($c[2])] = $sim[strtolower($c[1])]; $sim[strtolower($c[2])]['name'] = $c[2]; unset($sim[strtolower($c[1])]);
                }
            }
            return;
        }
        if (preg_match('/^DROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?(.+)$/is', $s, $m)) {
            foreach (self::splitTop($m[1]) as $t) unset($sim[strtolower(trim($t, " `\t\n"))]);
        }
    }

    /** Column definition without a trailing position clause (AFTER x / FIRST): positions do not matter here. */
    public static function clean(string $def): string
    {
        $def = trim(preg_replace('/\s+(AFTER\s+`?\w+`?|FIRST)\s*$/i', '', trim($def)));
        return preg_replace('/\s+/', ' ', $def);
    }

    /** Splits on commas that are not inside parentheses or quotes. */
    public static function splitTop(string $s): array
    {
        $out = []; $buf = ''; $depth = 0; $q = null; $n = strlen($s);
        for ($i = 0; $i < $n; $i++) {
            $ch = $s[$i];
            if ($q !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $i + 1 < $n) { $buf .= $s[++$i]; continue; }
                if ($ch === $q) $q = null;
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === '`') { $q = $ch; $buf .= $ch; continue; }
            if ($ch === '(') $depth++;
            if ($ch === ')') $depth--;
            if ($ch === ',' && $depth === 0) { $out[] = $buf; $buf = ''; continue; }
            $buf .= $ch;
        }
        if (trim($buf) !== '') $out[] = $buf;
        return $out;
    }

    private static function getCol(array $cols, string $c): ?string
    {
        foreach ($cols as $k => $d) if (strcasecmp($k, $c) === 0) return $d;
        return null;
    }
    private static function unsetCol(array &$cols, string $c): void
    {
        foreach (array_keys($cols) as $k) if (strcasecmp($k, $c) === 0) unset($cols[$k]);
    }
}
