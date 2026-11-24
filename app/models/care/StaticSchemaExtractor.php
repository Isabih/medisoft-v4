<?php
require_once __DIR__ . '/SchemaRecorder.php';

/**
 * StaticSchemaExtractor — reads the tables and columns that migration files create, WITHOUT running them
 * (23 Nov 2026). For runners whose migrations cannot be replayed safely (HIV migrations execute as soon as they
 * are included; FP and NCD migrations talk to PDO directly) and for the plain .sql files of db/migrations/.
 *
 * What it reads, file by file in name order (a .sql file before the .php file of the same number):
 *   .sql  every top-level statement, plus every quoted string inside a statement (the
 *         "SET @s = IF(@c = 0, 'ALTER TABLE users ADD COLUMN ...', 'SELECT 1')" pattern);
 *   .php  every string literal (single, double, heredoc, nowdoc), literals joined by "." treated as one string;
 *         a loose "ADD COLUMN x ..." clause (the "$todo[] = ...; 'ALTER TABLE t ' . implode(', ', $todo)" pattern)
 *         is attached to the nearest "ALTER TABLE t" fragment of the same file.
 * Statements built entirely from variables cannot be read; they are simply not expected (never a false alarm).
 *
 * A table only ALTERed (created by the host database or another module) is kept as 'partial' => true: its listed
 * columns are checked, but the table itself is never created from here.
 */
class StaticSchemaExtractor
{
    /** @param string[] $files @return array{tables:array,errors:array} */
    public static function extract(array $files): array
    {
        usort($files, function ($a, $b) {          // name order; for the same number the .sql runs before the .php
            $ka = [preg_replace('/\.(sql|php)$/i', '', basename($a)), preg_match('/\.sql$/i', $a) ? 0 : 1];
            $kb = [preg_replace('/\.(sql|php)$/i', '', basename($b)), preg_match('/\.sql$/i', $b) ? 0 : 1];
            return $ka <=> $kb;
        });
        $sim = []; $errors = [];
        foreach ($files as $f) {
            try {
                $src = (string) file_get_contents($f);
                $stmts = preg_match('/\.sql$/i', $f) ? self::fromSql($src) : self::fromPhp($src);
                foreach ($stmts as $s) self::apply($sim, $s);
            } catch (Throwable $e) {
                $errors[basename($f)] = $e->getMessage();
            }
        }
        return ['tables' => $sim, 'errors' => $errors];
    }

    /** Like SchemaReplay::apply, but an ALTER on a table no file created records it as partial. */
    public static function apply(array &$sim, string $s): void
    {
        if (preg_match('/^\s*ALTER\s+TABLE\s+`?(\w+)`?\s+ADD\s+(?:COLUMN\s+)?(?!(?:PRIMARY|KEY|INDEX|UNIQUE|CONSTRAINT|FOREIGN|FULLTEXT|SPATIAL|CHECK)\b)`?\w+`?\s+\S/i', $s, $m) && !isset($sim[strtolower($m[1])])) {
            $sim[strtolower($m[1])] = ['name' => $m[1], 'columns' => [], 'create' => null, 'partial' => true];
        }
        SchemaReplay::apply($sim, $s);
    }

    /* ------------------------------------------------------------------ SQL */

    public static function fromSql(string $src): array
    {
        $src = str_replace("\r\n", "\n", $src);
        $out = [];
        foreach (self::splitSql($src) as $stmt) {
            $stmt = trim(preg_replace('/^\s*--[^\n]*$/m', '', $stmt));
            if ($stmt === '') continue;
            if (self::isDdl($stmt)) $out[] = $stmt;
            /* DDL hidden inside a quoted string ('' is an escaped quote in SQL) */
            if (preg_match_all("/'((?:[^'\\\\]|''|\\\\.)*)'/s", $stmt, $m)) {
                foreach ($m[1] as $lit) {
                    $lit = str_replace(["''", "\\'"], "'", $lit);
                    if (self::isDdl($lit)) $out[] = trim($lit);
                }
            }
        }
        return $out;
    }

    /** Splits on ; outside quotes and comments; understands DELIMITER. */
    public static function splitSql(string $src): array
    {
        $out = []; $buf = ''; $q = null; $n = strlen($src); $delim = ';';
        for ($i = 0; $i < $n; $i++) {
            $ch = $src[$i];
            if ($q === null && ($i === 0 || $src[$i - 1] === "\n") && preg_match('/\GDELIMITER\s+(\S+)/Ai', $src, $dm, 0, $i)) {
                $delim = $dm[1]; $i += strlen($dm[0]) - 1; continue;
            }
            if ($q !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $i + 1 < $n) { $buf .= $src[++$i]; continue; }
                if ($ch === $q) { if ($i + 1 < $n && $src[$i + 1] === $q) { $buf .= $src[++$i]; continue; } $q = null; }
                continue;
            }
            if ($ch === '-' && substr($src, $i, 2) === '--') { $e = strpos($src, "\n", $i); $i = $e === false ? $n : $e; $buf .= "\n"; continue; }
            if ($ch === '#') { $e = strpos($src, "\n", $i); $i = $e === false ? $n : $e; $buf .= "\n"; continue; }
            if ($ch === '/' && substr($src, $i, 2) === '/*') { $e = strpos($src, '*/', $i + 2); $i = $e === false ? $n : $e + 1; continue; }
            if ($ch === "'" || $ch === '"' || $ch === '`') { $q = $ch; $buf .= $ch; continue; }
            if (substr($src, $i, strlen($delim)) === $delim) { $out[] = $buf; $buf = ''; $i += strlen($delim) - 1; continue; }
            $buf .= $ch;
        }
        if (trim($buf) !== '') $out[] = $buf;
        return $out;
    }

    /* ------------------------------------------------------------------ PHP */

    public static function fromPhp(string $src): array
    {
        $src = str_replace("\r\n", "\n", $src);
        $lits = [];                                   // joined string literals, in source order
        $cur = null; $dot = false;
        $flush = function () use (&$cur, &$lits) { if ($cur !== null) { $lits[] = $cur; $cur = null; } };
        $add = function (string $v) use (&$cur, &$dot, $flush) { if ($dot && $cur !== null) $cur .= $v; else { $flush(); $cur = $v; } $dot = false; };
        $VAR = "\x01";                               // an interpolated variable: never a valid table / column name
        $mode = null; $buf = '';                      // null | 'q' (inside "...") | 'h' (inside a heredoc)
        foreach (token_get_all($src) as $t) {
            $id = is_array($t) ? $t[0] : null; $text = is_array($t) ? $t[1] : $t;
            if ($mode === 'q') {
                if ($t === '"') { $mode = null; $add($buf); continue; }
                $buf .= $id === T_ENCAPSED_AND_WHITESPACE ? stripcslashes($text) : $VAR;
                continue;
            }
            if ($mode === 'h') {
                if ($id === T_END_HEREDOC) { $mode = null; $add($buf); continue; }
                $buf .= $id === T_ENCAPSED_AND_WHITESPACE ? $text : $VAR;
                continue;
            }
            if ($t === '"') { $mode = 'q'; $buf = ''; continue; }
            if ($id === T_START_HEREDOC) { $mode = 'h'; $buf = ''; continue; }
            if ($id === T_CONSTANT_ENCAPSED_STRING) { $add(self::decodePhpString($text)); continue; }
            if ($id === T_WHITESPACE || $id === T_COMMENT || $id === T_DOC_COMMENT) continue;
            if ($t === '.') { $dot = true; continue; }
            $flush(); $dot = false;
        }
        $flush();

        $out = []; $fragments = []; $loose = [];
        foreach ($lits as $i => $l) {
            $l = trim($l);
            if ($l === '') continue;
            if (preg_match('/^ALTER\s+TABLE\s+`?(\w+)`?\s*$/i', $l, $m)) { $fragments[$i] = $m[1]; continue; }
            if (preg_match('/^ADD\s+(?:COLUMN\s+)?(?!(?:PRIMARY|KEY|INDEX|UNIQUE|CONSTRAINT|FOREIGN|FULLTEXT|SPATIAL|CHECK)\b)`?\w+`?\s+\S/i', $l)) { $loose[$i] = $l; continue; }
            foreach (preg_match('/;\s*\S/', $l) ? self::splitSql($l) : [$l] as $s) {
                $s = trim($s);
                if (self::isDdl($s)) $out[] = $s;
            }
        }
        foreach ($loose as $i => $clause) {
            $best = null; $dist = PHP_INT_MAX;
            foreach ($fragments as $j => $tbl) { $d = abs($j - $i) + ($j < $i ? 0.5 : 0); if ($d < $dist) { $dist = $d; $best = $tbl; } }
            if ($best !== null) $out[] = "ALTER TABLE `$best` $clause";
        }
        return $out;
    }

    private static function decodePhpString(string $tok): string
    {
        $q = $tok[0]; $body = substr($tok, 1, -1);
        if ($q === "'") return str_replace(["\\\\", "\\'"], ["\\", "'"], $body);
        return stripcslashes($body);
    }

    private static function isDdl(string $s): bool
    {
        return (bool) preg_match('/^\s*(CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?`?\w+`?\s*\(|ALTER\s+TABLE\s+`?\w+`?\s+(ADD|DROP|CHANGE|MODIFY|RENAME)\b|RENAME\s+TABLE\b|DROP\s+TABLE\b)/i', $s);
    }
}
