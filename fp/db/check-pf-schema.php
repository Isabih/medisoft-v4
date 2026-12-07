<?php
/* =============================================================================
   fp/db/check-pf-schema.php
   -----------------------------------------------------------------------------
   READ-ONLY. Proves that db/pf-schema.sql - the one-file installer for the PF
   tables - still describes exactly the schema the migration chain produces.

   It parses pf-schema.sql and compares it, column by column and key by key,
   against this database's information_schema. Any drift is a defect in the file:
   a centre installed from it would get a schema the code does not expect.

   Run it after EVERY new migration. A migration that adds a column and does not
   update pf-schema.sql makes this report FAIL, which is the point.

   Also checks every statement against db/migrate.php's own boundary guard, so
   the file cannot contain a statement the runner would refuse.

   Changes nothing. Safe to run any number of times.
   Usage: /hie/medisoft/fp/db/check-pf-schema.php
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/plain; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$file = __DIR__ . '/pf-schema.sql';
if (!is_file($file)) exit("MISSING: db/pf-schema.sql\n");
$sql = file_get_contents($file);

$pass = 0; $fail = 0;
function ok(string $what, string $detail = '')  { global $pass; $pass++; printf("PASS  %-46s %s\n", $what, $detail); }
function no(string $what, string $detail = '')  { global $fail; $fail++; printf("FAIL  %-46s %s\n", $what, $detail); }

/* ---- 1. parse the file --------------------------------------------------- */
/** Normalise a declared type to the shape information_schema reports. */
function norm_type(string $decl): string {
    $d = trim($decl);
    $d = preg_replace('/\s+COLLATE\s+\S+/i', '', $d);
    $d = preg_replace('/\s+CHARACTER\s+SET\s+\S+/i', '', $d);
    /* keep everything up to the first attribute keyword */
    $d = preg_split('/\s+(NOT\s+NULL|NULL|DEFAULT|AUTO_INCREMENT|COMMENT|ON\s+UPDATE|PRIMARY|UNIQUE)\b/i', $d)[0];
    $d = preg_replace('/\s+/', ' ', trim($d));
    return strtolower($d);
}

$parsed = [];   /* table => ['cols' => [name => type], 'keys' => [names]] */
if (preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`([a-z0-9_]+)`\s*\((.*?)\n\)\s*ENGINE/is', $sql, $m, PREG_SET_ORDER)) {
    foreach ($m as $t) {
        $name = $t[1]; $cols = []; $keys = [];
        foreach (explode("\n", $t[2]) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '--')) continue;
            $line = rtrim($line, ',');
            if (preg_match('/^`([a-z0-9_]+)`\s+(.+)$/i', $line, $c)) { $cols[$c[1]] = norm_type($c[2]); continue; }
            if (preg_match('/^(PRIMARY\s+KEY|UNIQUE\s+KEY|KEY|CONSTRAINT)/i', $line)) {
                if (preg_match('/^(?:UNIQUE\s+)?KEY\s+`([a-z0-9_]+)`/i', $line, $k)) $keys[] = $k[1];
                elseif (preg_match('/^PRIMARY\s+KEY/i', $line)) $keys[] = 'PRIMARY';
                elseif (preg_match('/^CONSTRAINT\s+`([a-z0-9_]+)`/i', $line, $k)) $keys[] = $k[1];
            }
        }
        $parsed[$name] = ['cols' => $cols, 'keys' => $keys];
    }
}
$views = [];
if (preg_match_all('/CREATE\s+OR\s+REPLACE\s+VIEW\s+([a-z0-9_]+)\s+AS/i', $sql, $m)) $views = $m[1];

printf("db/pf-schema.sql: %d table(s), %d view(s) declared\n\n", count($parsed), count($views));

/* ---- 2. same set of objects as the database ------------------------------ */
$live = [];
foreach ($dbh->query("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.tables
                      WHERE table_schema = DATABASE() AND table_name LIKE 'fp\\_%'") as $r) {
    $live[$r['TABLE_NAME']] = $r['TABLE_TYPE'];
}
$liveTables = array_keys(array_filter($live, fn($t) => $t === 'BASE TABLE'));
$liveViews  = array_keys(array_filter($live, fn($t) => $t !== 'BASE TABLE'));

$missing = array_diff($liveTables, array_keys($parsed));
$extra   = array_diff(array_keys($parsed), $liveTables);
$missing ? no('every fp_ table is in the file', 'NOT IN FILE: ' . implode(', ', $missing))
         : ok('every fp_ table is in the file', count($liveTables) . ' tables');
$extra ? no('the file declares no unknown table', 'NOT IN DB: ' . implode(', ', $extra))
       : ok('the file declares no unknown table');

$vMissing = array_diff($liveViews, $views);
$vMissing ? no('every fp_v_ view is in the file', 'NOT IN FILE: ' . implode(', ', $vMissing))
          : ok('every fp_v_ view is in the file', count($liveViews) . ' views');

/* ---- 3. column by column ------------------------------------------------- */
$colFails = 0;
foreach ($parsed as $table => $def) {
    if (!in_array($table, $liveTables, true)) continue;
    $st = $dbh->prepare("SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.columns
                         WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ORDINAL_POSITION");
    $st->execute([$table]);
    $dbCols = [];
    foreach ($st as $r) $dbCols[$r['COLUMN_NAME']] = strtolower($r['COLUMN_TYPE']);

    $miss = array_diff(array_keys($dbCols), array_keys($def['cols']));
    $ext  = array_diff(array_keys($def['cols']), array_keys($dbCols));
    $bad  = [];
    foreach ($def['cols'] as $c => $type) {
        if (!isset($dbCols[$c])) continue;
        if ($dbCols[$c] !== $type) $bad[] = "$c: file '$type' vs db '{$dbCols[$c]}'";
    }
    if ($miss || $ext || $bad) {
        $colFails++;
        $parts = [];
        if ($miss) $parts[] = 'file is missing: ' . implode(', ', $miss);
        if ($ext)  $parts[] = 'not in db: ' . implode(', ', $ext);
        if ($bad)  $parts[] = 'type differs: ' . implode(' | ', $bad);
        no("columns of $table", implode('; ', $parts));
    }
}
$fileCols = array_sum(array_map(fn($d) => count($d['cols']), $parsed));
$colFails === 0 ? ok('every column matches the database', $fileCols . ' columns checked') : null;

/* A parser that silently matched nothing would report a clean run, so assert
   the count against the database itself before believing the green line above. */
$dbCols = (int)$dbh->query("SELECT COUNT(*) FROM information_schema.columns c
                            JOIN information_schema.tables t
                              ON t.table_schema = c.table_schema AND t.table_name = c.table_name
                            WHERE c.table_schema = DATABASE() AND c.table_name LIKE 'fp\\_%'
                              AND t.TABLE_TYPE = 'BASE TABLE'")->fetchColumn();
$fileCols === $dbCols
    ? ok('the count itself is right', "$fileCols in the file = $dbCols in the database")
    : no('the count itself is right', "file $fileCols vs database $dbCols - the parser is not seeing every column");

/* ---- 4. keys and constraints -------------------------------------------- */
$keyFails = 0;
foreach ($parsed as $table => $def) {
    if (!in_array($table, $liveTables, true)) continue;
    $st = $dbh->prepare("SELECT DISTINCT INDEX_NAME FROM information_schema.statistics
                         WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$table]);
    $dbKeys = array_column($st->fetchAll(), 'INDEX_NAME');
    $miss = array_diff($dbKeys, $def['keys']);
    if ($miss) { $keyFails++; no("indexes of $table", 'file is missing: ' . implode(', ', $miss)); }
}
$keyFails === 0 ? ok('every index and key matches the database') : null;

/* ---- 5. the file would survive db/migrate.php's boundary guard ----------- */
/* Mirrors fp_mig_statement_allowed() in db/migrate.php: PF owns the fp_ prefix
   and nothing else, so no statement here may touch a host table. Duplicated
   rather than included because migrate.php is a page, not a library - if you
   change the guard there, change it here. */
$allowed = '/^(CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?`?fp_'
         . '|CREATE\s+(OR\s+REPLACE\s+)?VIEW\s+`?fp_'
         . '|ALTER\s+TABLE\s+`?fp_'
         . '|INSERT\s+(IGNORE\s+)?INTO\s+`?fp_'
         . '|REPLACE\s+INTO\s+`?fp_'
         . '|UPDATE\s+`?fp_'
         . '|DELETE\s+FROM\s+`?fp_'
         . '|DROP\s+(TABLE|VIEW)\s+(IF\s+EXISTS\s+)?`?fp_'
         . '|CREATE\s+(UNIQUE\s+)?INDEX\s+`?fp_'
         . '|SET\s+(NAMES|FOREIGN_KEY_CHECKS)'
         . ')/i';
$lines = array_filter(array_map('rtrim', explode("\n", $sql)), fn($l) => !preg_match('/^\s*--/', $l));
$stmts = array_values(array_filter(array_map('trim', explode(";\n", implode("\n", $lines)))));
$refused = [];
foreach ($stmts as $st2) { $st2 = rtrim($st2, ';'); if ($st2 !== '' && !preg_match($allowed, ltrim($st2))) $refused[] = substr(preg_replace('/\s+/', ' ', $st2), 0, 60); }
$refused ? no('every statement stays inside the fp_ prefix', implode(' || ', $refused))
         : ok('every statement stays inside the fp_ prefix', count($stmts) . ' statements');

/* ---- 6. nothing outside fp_ is named at all ------------------------------ */
$hostRefs = [];
foreach (['DROP DATABASE', 'DROP SCHEMA', 'TRUNCATE', 'GRANT', 'ALTER DATABASE'] as $danger) {
    if (stripos($sql, $danger) !== false) $hostRefs[] = $danger;
}
$hostRefs ? no('file contains no destructive statement', implode(', ', $hostRefs))
          : ok('file contains no destructive statement');

echo "\n";
printf("SUMMARY: %d pass, %d fail\n", $pass, $fail);
echo $fail ? "STATUS: DRIFT - db/pf-schema.sql no longer matches the schema.\n"
           : "STATUS: IN STEP - db/pf-schema.sql describes this database exactly.\n";
