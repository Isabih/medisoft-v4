<?php
/* =============================================================================
   fp/db/check-lab-results.php
   -----------------------------------------------------------------------------
   READ-ONLY. Answers, with real data rather than by reading code:

     1. WHERE does a lab result come from? Who writes the row, into which
        table and columns, and what does each code mean?
     2. WHY does the LABORATORY card in the client peek show exams nobody
        selected in Family Planning - stool exams and urine panels from
        months ago?

   Changes nothing. Safe to run any number of times.

   Usage:  /hie/medisoft/fp/db/check-lab-results.php
           /hie/medisoft/fp/db/check-lab-results.php?patient=9594
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';
require_once __DIR__ . '/../api/site-constants.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function q(PDO $d, $sql, $p = []) { $s = $d->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function table(array $rows, $empty = 'no rows') {
    if (!$rows) { echo "<p><i>$empty</i></p>"; return; }
    echo '<table border="1" cellpadding="4" cellspacing="0" style="border-collapse:collapse;font:13px system-ui;margin:6px 0 16px">';
    echo '<tr>'; foreach (array_keys($rows[0]) as $k) echo '<th style="background:#eef2ff;text-align:left">' . h($k) . '</th>'; echo '</tr>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . h($v === null ? 'NULL' : $v) . '</td>'; echo '</tr>'; }
    echo '</table>';
}
echo '<style>body{font:14px system-ui;margin:24px;max-width:1100px}h2{margin-top:28px}code{background:#f1f5f9;padding:1px 4px}</style>';
echo '<h1>Where do laboratory results come from?</h1>';

/* ---- 1. the table itself ------------------------------------------------- */
echo '<h2>1. The table that holds a result</h2>';
table(q($dbh, "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_COMMENT
               FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'lab_results'
               ORDER BY ORDINAL_POSITION"));
$tot = q($dbh, "SELECT COUNT(*) n, MIN(date) first_row, MAX(date) last_row FROM lab_results");
table($tot);

echo '<h2>2. What pos_neg_result actually contains</h2>';
table(q($dbh, "SELECT pos_neg_result, COUNT(*) rows_with_this_value
               FROM lab_results GROUP BY pos_neg_result ORDER BY rows_with_this_value DESC LIMIT 20"));
echo '<p>FP reads it as <code>1 = Positive</code>, <code>3 = Negative</code>, <code>2 = See comment</code>; '
   . 'anything else is shown verbatim (blood groups and the like).</p>';

/* ---- 3. who writes it ---------------------------------------------------- */
echo '<h2>2b. The codes FP does NOT know</h2>';
table(q($dbh, "SELECT pos_neg_result AS code, exam AS recorded_by, comment, COUNT(*) OVER () AS total_code4
               FROM lab_results WHERE pos_neg_result NOT IN ('1','2','3') AND pos_neg_result <> ''
               ORDER BY date DESC LIMIT 12"), 'every code is 1/2/3 - nothing unknown');

echo '<h2>3. Who writes those rows</h2>';
table(q($dbh, "SELECT lab_tech, COUNT(*) rows_written, MIN(date) first_row, MAX(date) last_row
               FROM lab_results GROUP BY lab_tech ORDER BY rows_written DESC LIMIT 15"));
table(q($dbh, "SELECT service, COUNT(*) rows_written FROM lab_results GROUP BY service ORDER BY rows_written DESC LIMIT 15"));
echo '<p>services id ' . FP_SERVICE_ID . ' is Planification Familiale.</p>';

/* ---- 4. results with no FP order behind them ----------------------------- */
echo '<h2>4. Does every result trace back to a test somebody selected?</h2>';
$sum = q($dbh,
  "SELECT
     COUNT(*) AS all_results,
     SUM(CASE WHEN o.order_id IS NULL THEN 1 ELSE 0 END)  AS no_order_at_all,
     SUM(CASE WHEN o.order_id IS NOT NULL AND o.service = ? THEN 1 ELSE 0 END) AS ordered_in_fp,
     SUM(CASE WHEN o.order_id IS NOT NULL AND (o.service IS NULL OR o.service <> ?) THEN 1 ELSE 0 END) AS ordered_elsewhere
   FROM lab_results r
   LEFT JOIN orders o
     ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
    AND o.type = 'laboratoire' AND o.deleted = 0", [FP_SERVICE_ID, FP_SERVICE_ID]);
table($sum);
echo '<p><b>This is the answer to the card.</b> The peek reads earlier results straight out of '
   . '<code>lab_results</code> with no join to <code>orders</code>, so every row counted above '
   . 'in <i>no_order_at_all</i> and <i>ordered_elsewhere</i> shows up under LABORATORY even though '
   . 'nobody selected that test in Family Planning.</p>';

echo '<h3>Which services those other orders belong to</h3>';
table(q($dbh,
  "SELECT COALESCE(s.service, CONCAT('service #', o.service)) AS ordering_service, COUNT(*) AS results
   FROM lab_results r
   JOIN orders o ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
                AND o.type = 'laboratoire' AND o.deleted = 0
   LEFT JOIN services s ON s.id = o.service
   GROUP BY o.service ORDER BY results DESC LIMIT 15"));

/* ---- 5. one patient, exactly as the card sees them ----------------------- */
$pid = (int)($_GET['patient'] ?? 0);
if (!$pid) {
    $pick = q($dbh, "SELECT client_id, COUNT(*) n FROM lab_results GROUP BY client_id ORDER BY n DESC LIMIT 1");
    $pid = $pick ? (int)$pick[0]['client_id'] : 0;
}
echo '<h2>5. One client, row by row (client_id ' . h($pid) . ')</h2>';
echo '<p>Add <code>?patient=ID</code> to look at another.</p>';
table(q($dbh,
  "SELECT r.date, a.act AS exam, r.pos_neg_result AS code,
          CASE r.pos_neg_result WHEN '1' THEN 'Positive' WHEN '3' THEN 'Negative'
               WHEN '2' THEN 'See comment' ELSE CONCAT('verbatim: ', r.pos_neg_result) END AS shown_as,
          r.lab_tech, r.service AS result_service,
          o.order_id, COALESCE(s.service, '-- NO ORDER --') AS ordered_by_service
   FROM lab_results r
   JOIN acts a ON a.act_id = r.exam_id
   LEFT JOIN orders o ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
                     AND o.type = 'laboratoire' AND o.deleted = 0
   LEFT JOIN services s ON s.id = o.service
   WHERE r.client_id = ?
   ORDER BY r.date DESC, r.time DESC LIMIT 40", [$pid]));

echo '<h2>6. The FP orders for that same client</h2>';
table(q($dbh,
  "SELECT o.date, a.act AS exam, o.done, o.service, COALESCE(s.service,'?') AS service_name,
          CASE WHEN r.exam_id IS NULL THEN 'pending in lab' ELSE 'resulted' END AS state
   FROM orders o JOIN acts a ON a.act_id = o.item AND a.type='laboratoire'
   LEFT JOIN services s ON s.id = o.service
   LEFT JOIN lab_results r ON r.client_id=o.client_id AND r.exam_id=o.item AND r.date=o.date
   WHERE o.client_id = ? AND o.type='laboratoire' AND o.deleted=0
   ORDER BY o.date DESC LIMIT 40", [$pid]), 'this client has no lab order at all');
/* ---- 6b. what the comments actually contain ------------------------------ */
echo '<h2>6b. What is actually in the comment column</h2>';
table(q($dbh, "SELECT pos_neg_result AS code, COUNT(*) AS rows_total,
                      SUM(CASE WHEN comment IS NULL OR TRIM(comment)='' THEN 1 ELSE 0 END) AS comment_empty,
                      SUM(CASE WHEN TRIM(comment) IN ('Positive','Negative','Indeterminate','Not Done') THEN 1 ELSE 0 END) AS comment_just_repeats_the_label,
                      MAX(CHAR_LENGTH(comment)) AS longest_comment
               FROM lab_results GROUP BY pos_neg_result ORDER BY rows_total DESC"));

echo '<h3>Sample of real comments on code-2 rows (the "See comment" ones)</h3>';
table(q($dbh, "SELECT a.act AS exam, r.comment, CHAR_LENGTH(r.comment) AS len, r.date
               FROM lab_results r JOIN acts a ON a.act_id = r.exam_id
               WHERE r.pos_neg_result = '2' AND r.comment IS NOT NULL AND TRIM(r.comment) <> ''
                 AND TRIM(r.comment) NOT IN ('Positive','Negative','Indeterminate','Not Done')
               ORDER BY CHAR_LENGTH(r.comment) DESC LIMIT 12"),
      'every code-2 row has an empty comment or one that just repeats the label');

echo '<h3>Length distribution of useful comments</h3>';
table(q($dbh, "SELECT CASE WHEN CHAR_LENGTH(comment) <= 20 THEN 'a. 1-20 chars'
                           WHEN CHAR_LENGTH(comment) <= 40 THEN 'b. 21-40'
                           WHEN CHAR_LENGTH(comment) <= 80 THEN 'c. 41-80'
                           ELSE 'd. over 80' END AS bucket,
                      COUNT(*) AS rows_in_bucket
               FROM lab_results
               WHERE comment IS NOT NULL AND TRIM(comment) <> ''
                 AND TRIM(comment) NOT IN ('Positive','Negative','Indeterminate','Not Done')
               GROUP BY bucket ORDER BY bucket"));

/* ---- 7. the NEW queries, run verbatim ------------------------------------ */
echo '<h2>7. What the LABORATORY card shows now (the fixed queries, run verbatim)</h2>';
echo '<p>These are the exact statements now in <code>api/overview.php</code>, with the join to '
   . '<code>orders</code> on <code>service = ' . FP_SERVICE_ID . '</code> that limits the card to '
   . 'exams selected in Family Planning.</p>';

echo '<h3>Today, for client ' . h($pid) . '</h3>';
table(q($dbh,
  "SELECT a.act AS exam, o.done, r.pos_neg_result AS code
   FROM orders o JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
   LEFT JOIN lab_results r ON r.client_id = o.client_id AND r.exam_id = o.item AND r.date = o.date
   WHERE o.client_id = ? AND o.date = ? AND o.type = 'laboratoire' AND o.deleted = 0
     AND o.service = ?
   ORDER BY o.order_id", [$pid, date('Y-m-d'), FP_SERVICE_ID]),
  'nothing selected in FP for this client today - the card shows no "today" rows');

echo '<h3>Earlier, for client ' . h($pid) . '</h3>';
table(q($dbh,
  "SELECT r.date, a.act AS exam, r.pos_neg_result AS code
   FROM lab_results r
   JOIN acts a ON a.act_id = r.exam_id AND a.type = 'laboratoire'
   JOIN orders o ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
                AND o.type = 'laboratoire' AND o.deleted = 0 AND o.service = ?
   WHERE r.client_id = ? AND r.date < ?
   ORDER BY r.date DESC LIMIT 4", [FP_SERVICE_ID, $pid, date('Y-m-d')]),
  'no FP-selected exam has a result for this client - the card is empty, which is the point');

echo '<h3>What the OLD query would have shown for the same client</h3>';
table(q($dbh,
  "SELECT r.date, a.act AS exam, COALESCE(s.service,'-- no order --') AS really_ordered_by
   FROM lab_results r JOIN acts a ON a.act_id = r.exam_id AND a.type = 'laboratoire'
   LEFT JOIN orders o ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
                     AND o.type='laboratoire' AND o.deleted=0
   LEFT JOIN services s ON s.id = o.service
   WHERE r.client_id = ? AND r.date < ? ORDER BY r.date DESC LIMIT 4", [$pid, date('Y-m-d')]));

echo '<h3>Across the whole database</h3>';
table(q($dbh,
  "SELECT
     (SELECT COUNT(*) FROM lab_results) AS rows_the_old_card_could_show,
     (SELECT COUNT(*) FROM lab_results r
        JOIN orders o ON o.client_id=r.client_id AND o.item=r.exam_id AND o.date=r.date
                     AND o.type='laboratoire' AND o.deleted=0 AND o.service=?) AS rows_the_new_card_can_show",
  [FP_SERVICE_ID]));

echo '<p style="margin-top:24px;color:#64748b">Read-only. Nothing was written.</p>';
