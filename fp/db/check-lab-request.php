<?php
/* =============================================================================
   fp/db/check-lab-request.php
   -----------------------------------------------------------------------------
   READ-ONLY. Answers, with real data rather than by reading code:

     when the nurse fills in Priority, Sample type and Notes for lab and presses
     "Request & bill", does any of it reach the laboratory?

   A lab request IS an invoice line: orders.type = 'laboratoire'. So the
   question is whether the orders table has anywhere to put a priority, a
   sample type or a note - and whether anything is in fact written there.

   Changes nothing. Safe to run any number of times.

   Usage:  /hie/medisoft/fp/db/check-lab-request.php
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

/* Only from this machine, like the other db/ scripts. */
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';   /* DB_* + $dbh (PDO) */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

echo '<h2>FP - does the lab ever see Priority / Sample type / Notes?</h2><pre>';

/* ---- 1. the orders table, as it really is ---- */
echo "\n1. orders columns (a lab request is a row here)\n";
$cols = $dbh->query(
    "SELECT COLUMN_NAME AS c, COLUMN_TYPE AS t, IS_NULLABLE AS n
       FROM information_schema.columns
      WHERE table_schema = DATABASE() AND table_name = 'orders'
      ORDER BY ORDINAL_POSITION")->fetchAll();
foreach ($cols as $c) printf("   %-22s %s%s\n", $c['c'], $c['t'], $c['n'] === 'NO' ? ' NOT NULL' : '');

$names = array_column($cols, 'c');
echo "\n   somewhere for a note?      " .
     (array_intersect(['comment','comments','note','notes','observation','remarks'], $names)
        ? 'YES: ' . implode(', ', array_intersect(['comment','comments','note','notes','observation','remarks'], $names))
        : 'NO - orders has no free-text column') . "\n";
echo "   somewhere for a priority?  " .
     (array_intersect(['priority','urgency','urgent'], $names)
        ? 'YES: ' . implode(', ', array_intersect(['priority','urgency','urgent'], $names))
        : 'NO') . "\n";
echo "   somewhere for a sample?    " .
     (array_intersect(['sample','sample_type','specimen'], $names)
        ? 'YES: ' . implode(', ', array_intersect(['sample','sample_type','specimen'], $names))
        : 'NO') . "\n";

/* ---- 2. the FP module's own per-visit lab rows ---- */
echo "\n2. fp_consultation_rows columns (the module's own record of a request)\n";
$cols2 = $dbh->query(
    "SELECT COLUMN_NAME AS c, COLUMN_TYPE AS t
       FROM information_schema.columns
      WHERE table_schema = DATABASE() AND table_name = 'fp_consultation_rows'
      ORDER BY ORDINAL_POSITION")->fetchAll();
foreach ($cols2 as $c) printf("   %-22s %s\n", $c['c'], $c['t']);

/* ---- 3. what a real lab line looks like today ---- */
echo "\n3. the five most recent laboratoire orders\n";
$rows = $dbh->query(
    "SELECT * FROM orders WHERE type = 'laboratoire' ORDER BY order_id DESC LIMIT 5")->fetchAll();
if (!$rows) {
    echo "   (none yet)\n";
} else {
    foreach ($rows as $r) {
        $bits = [];
        foreach ($r as $k => $v) if ($v !== null && $v !== '') $bits[] = "$k=" . mb_substr((string)$v, 0, 30);
        echo '   ' . implode('  ', $bits) . "\n";
    }
}

/* ---- 4. lab_results, where a result comes back ---- */
echo "\n4. lab_results columns (where the lab writes back)\n";
$cols3 = $dbh->query(
    "SELECT COLUMN_NAME AS c, COLUMN_TYPE AS t
       FROM information_schema.columns
      WHERE table_schema = DATABASE() AND table_name = 'lab_results'
      ORDER BY ORDINAL_POSITION")->fetchAll();
foreach ($cols3 as $c) printf("   %-22s %s\n", $c['c'], $c['t']);

echo "\n</pre>";
