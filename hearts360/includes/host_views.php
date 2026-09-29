<?php
/**
 * includes/host_views.php - create Medisoft's NCD views when a centre lacks them (2026-09-23).
 *
 * These five views are MEDISOFT objects the module reads (see db/host-views.php).
 * Rules, so this can never damage a centre's own Medisoft:
 *   - only a view that does not exist is created; an existing one is never
 *     replaced, altered or dropped;
 *   - a view is created only when every table it reads exists here (otherwise it
 *     is reported as "cannot" with the missing tables named);
 *   - no DEFINER and no schema name: the view is created in the centre's own
 *     database, owned by the account in link.php, on Windows and Linux alike;
 *   - SQL SECURITY INVOKER, so the view never grants more than the caller has.
 * The definitions below were exported from a working Medisoft (zaza_445) with
 * db/host-views.php?action=export.
 */
declare(strict_types=1);

/** name => the Medisoft tables/views it reads (checked before creating). */
function ncd_host_view_names(): array
{
    return [
        'ncd_diagnoses'        => ['ncds', 'patients', 'vitael_sign'],
        'view_ncd_clients'     => ['patients', 'clientts'],
        'view_ncd_vital_signs' => ['vital_sign', 'vitael_sign'],
        'view_ncd_lab_orders'  => ['orders', 'acts'],
        'view_ncd_medications' => ['orders', 'posologies'],
    ];
}

/** Strip what ties a definition to one server: DEFINER, ALGORITHM, schema names. */
function ncd_host_view_normalize(string $ddl, string $db): string
{
    $s = preg_replace('/^CREATE\s+(ALGORITHM\s*=\s*\w+\s+)?(DEFINER\s*=\s*\S+\s+)?(SQL\s+SECURITY\s+\w+\s+)?VIEW/i', 'CREATE SQL SECURITY INVOKER VIEW', trim($ddl));
    $s = str_replace(['`' . $db . '`.', $db . '.'], '', (string) $s);
    return (string) $s;
}

/** The bundled definitions: name => CREATE ... VIEW statement. */
function ncd_host_view_defs(): array
{
    static $defs = null;
    if ($defs === null) {
        $f = __DIR__ . '/host_views.sql.json';
        $defs = is_file($f) ? (array) json_decode((string) file_get_contents($f), true) : [];
    }
    return $defs;
}

function ncd_host_views_status(PDO $pdo): array
{
    $have = array_flip($pdo->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN));
    $defs = ncd_host_view_defs();
    $out = ['database' => (string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'views' => [], 'missing' => 0, 'creatable' => 0];
    foreach (ncd_host_view_names() as $v => $needs) {
        if (isset($have[$v])) { $out['views'][$v] = ['state' => 'present']; continue; }
        $out['missing']++;
        $lack = array_values(array_filter($needs, fn($t) => !isset($have[$t])));
        if (empty($defs[$v]))  { $out['views'][$v] = ['state' => 'cannot', 'note' => 'no bundled definition']; }
        elseif ($lack)         { $out['views'][$v] = ['state' => 'cannot', 'note' => 'Medisoft tables missing: ' . implode(', ', $lack)]; }
        else                   { $out['views'][$v] = ['state' => 'missing', 'note' => 'will be created']; $out['creatable']++; }
    }
    return $out;
}

/** Create every missing view that can be created. Never touches an existing one. */
function ncd_host_views_create(PDO $pdo): array
{
    $st = ncd_host_views_status($pdo);
    $defs = ncd_host_view_defs();
    // ncd_diagnoses first: nothing depends on the order today, but keep it stable
    foreach ($st['views'] as $v => $s) {
        if ($s['state'] !== 'missing') { continue; }
        $sql = (string) $defs[$v];
        if (!preg_match('/^CREATE SQL SECURITY INVOKER VIEW `?' . preg_quote($v, '/') . '`?\s/i', $sql)) {
            $st['views'][$v] = ['state' => 'cannot', 'note' => 'bundled definition is not a CREATE VIEW for ' . $v]; continue;
        }
        try {
            $pdo->exec($sql);
            $st['views'][$v] = ['state' => 'created', 'note' => 'created from the bundled definition'];
            error_log('[hearts360] host view created: ' . $v);
        } catch (Throwable $e) {
            $st['views'][$v] = ['state' => 'failed', 'note' => $e->getMessage()];
            error_log('[hearts360] host view ' . $v . ' not created: ' . $e->getMessage());
        }
    }
    return $st;
}

/**
 * Repair Medisoft NCD views that EXIST but cannot run here (2026-09-23).
 *
 * A database copied from another server (typically Windows -> Ubuntu) keeps its
 * views, but a view can then fail on every read:
 *   1449  the DEFINER account (e.g. 'zaza_admin'@'%') does not exist on this server
 *   1356  it references a table/column that is not here (another table-name case
 *         on Linux, a column Medisoft renamed)
 *   1049  it names the database it came from (zaza_445.patients), which does not
 *         exist here under that name
 * The worklist then comes back empty while the cards (which do not read the view)
 * still count patients. For each broken view, in this order:
 *   1. its own definition, re-created without the DEFINER and without the old
 *      database name - keeps whatever this centre's Medisoft put in it;
 *   2. otherwise the bundled definition, when its tables are here.
 * The broken definition is saved first to db/logs/host-view-<name>-<time>.sql.
 * Views that work are never touched.
 */
function ncd_host_view_broken(PDO $pdo, string $v): ?string
{
    // WHERE 0=1: MySQL still resolves the definer, the tables and the columns (so a
    // broken view fails exactly as a real read would), but reads no row - cheap
    // enough to run on every NCDs open (2026-09-23)
    try { $pdo->query('SELECT 1 FROM `' . $v . '` WHERE 0 = 1')->fetchAll(); return null; }
    catch (PDOException $e) {
        $code = (int) ($e->errorInfo[1] ?? 0);
        return in_array($code, [1449, 1356, 1049, 1146, 1054, 1267, 1270, 1271], true) ? $e->getMessage() : null;
    }
}

function ncd_host_views_repair(PDO $pdo): array
{
    $out = [];
    $db = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $have = array_flip($pdo->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN));
    $defs = ncd_host_view_defs();
    foreach (ncd_host_view_names() as $v => $needs) {
        if (!isset($have[$v])) { continue; }                       // missing ones: ncd_host_views_create()
        $why = ncd_host_view_broken($pdo, $v);
        if ($why === null) { continue; }
        $orig = '';
        try { $orig = (string) ($pdo->query('SHOW CREATE VIEW `' . $v . '`')->fetch(PDO::FETCH_NUM)[1] ?? ''); } catch (Throwable $e) {}
        if ($orig === '') {
            // SHOW CREATE VIEW itself fails on a view that names a database that is
            // not here (1049); the stored text is still in information_schema
            try {
                $st = $pdo->prepare('SELECT view_definition FROM information_schema.views WHERE table_schema = DATABASE() AND table_name = ?');
                $st->execute([$v]);
                $def = trim((string) $st->fetchColumn());
                if ($def !== '') { $orig = 'CREATE SQL SECURITY INVOKER VIEW `' . $v . '` AS ' . $def; }
            } catch (Throwable $e) {}
        }
        if ($orig !== '') {
            $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'logs';
            if (is_dir($dir) && is_writable($dir)) { @file_put_contents($dir . DIRECTORY_SEPARATOR . 'host-view-' . $v . '-' . date('Ymd-His') . '.sql', "-- broken: $why\n$orig;\n"); }
        }
        $candidates = [];
        if ($orig !== '') {
            // the centre's own view, minus what tied it to the old server
            $own = ncd_host_view_normalize($orig, $db);
            $own = preg_replace('/`[A-Za-z0-9_]+`\.(`(?:' . implode('|', array_map('preg_quote', array_keys($have))) . ')`)/', '$1', $own);  // any other old database name in front of a table that is here
            $candidates['own definition'] = $own;
        }
        $lack = array_filter($needs, fn($t) => !isset($have[$t]));
        if (!empty($defs[$v]) && !$lack) { $candidates['bundled definition'] = (string) $defs[$v]; }
        $done = false;
        foreach ($candidates as $label => $sql) {
            $sql = preg_replace('/^CREATE SQL SECURITY INVOKER VIEW/i', 'CREATE OR REPLACE SQL SECURITY INVOKER VIEW', trim($sql));
            try {
                $pdo->exec($sql);
                if (ncd_host_view_broken($pdo, $v) === null) {
                    $out[$v] = ['state' => 'repaired', 'note' => "re-created from its $label (was: $why)"];
                    error_log("[hearts360] host view $v repaired from its $label - it failed with: $why");
                    $done = true; break;
                }
            } catch (Throwable $e) { /* try the next candidate */ }
        }
        if (!$done) {
            if ($orig !== '') { try { $pdo->exec(preg_replace('/^CREATE\s/i', 'CREATE OR REPLACE ', $orig)); } catch (Throwable $e) {} }   // put it back as it was
            $out[$v] = ['state' => 'broken', 'note' => $why];
            error_log("[hearts360] host view $v is broken and could not be repaired automatically: $why");
        }
    }
    return $out;
}

/** Is this database error a broken or missing Medisoft NCD view? (used by safe_endpoint to self-heal) */
function ncd_is_host_view_error(PDOException $e): bool
{
    $code = (int) ($e->errorInfo[1] ?? 0);
    if (!in_array($code, [1449, 1356, 1049, 1146], true)) { return false; }
    $m = $e->getMessage();
    foreach (array_keys(ncd_host_view_names()) as $v) { if (stripos($m, $v) !== false) { return true; } }
    if ($code === 1146) { return false; }   // some other table: see ncd_is_module_table_error()
    // "definer does not exist" and "unknown database" do not name the view; the
    // repair only touches views that really fail, so trying is harmless
    return $code === 1449 || $code === 1049;
}

/** A module table (ncd_...) that is not there: "Table 'db.ncd_x' doesn't exist" (1146). */
function ncd_is_module_table_error(PDOException $e): ?string
{
    if ((int) ($e->errorInfo[1] ?? 0) !== 1146) { return null; }
    if (!preg_match("/Table '(?:[^'.]+\\.)?(ncd_[A-Za-z0-9_]+)' doesn't exist/i", $e->getMessage(), $m)) { return null; }
    return in_array(strtolower($m[1]), ['ncd_diagnoses'], true) ? null : $m[1];   // ncd_diagnoses is Medisoft's
}
