<?php
/* =============================================================================
   fp/db/check-unbill.php - READ-ONLY. What would the invoice-line delete do?
   -----------------------------------------------------------------------------
   The Orders & billing panel can now take a line back off Medisoft's invoice.
   That is a write to `orders`, the host's own table, so the guards matter more
   than the happy path. This page runs the EXACT lookup api/billing.php runs
   before deleting, against real rows, and shows which lines it would accept,
   which it would refuse, and why.

   Writes nothing. Deletes nothing. Safe to run any number of times.
   Usage: /hie/medisoft/fp/db/check-unbill.php
   ============================================================================= */
error_reporting(E_ALL); ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }
require_once __DIR__ . '/../../link.php';
require_once __DIR__ . '/../api/site-constants.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function table(array $rows, $empty = 'no rows') {
    if (!$rows) { echo "<p><i>$empty</i></p>"; return; }
    echo '<table border="1" cellpadding="4" cellspacing="0" style="border-collapse:collapse;font:13px system-ui;margin:6px 0 16px">';
    echo '<tr>'; foreach (array_keys($rows[0]) as $k) echo '<th style="background:#eef2ff;text-align:left">' . h($k) . '</th>'; echo '</tr>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . h($v === null ? 'NULL' : $v) . '</td>'; echo '</tr>'; }
    echo '</table>';
}
echo '<style>body{font:14px system-ui;margin:24px;max-width:1150px}code{background:#f1f5f9;padding:1px 4px}</style>';
echo '<h1>Invoice-line delete: what would happen</h1>';
echo '<p>PF service id is <code>' . FP_SERVICE_ID . '</code>. A line is deletable from FP only if <code>orders.service</code> equals it.</p>';

echo '<h2>1. The guard, run over every lab/act/consumable line of the last 30 days</h2>';
echo '<p>This is the same SELECT <code>api/billing.php</code> runs, plus the decision it would reach.</p>';
table($dbh->query(
  "SELECT o.order_id, o.date, o.type,
          COALESCE(a.act, c.name_consommable, p.description, CONCAT('#', o.item)) AS label,
          o.quantity, o.deleted,
          COALESCE(s.service, CONCAT('service #', o.service)) AS billed_by,
          CASE WHEN o.deleted = 1            THEN 'refused: already off the invoice'
               WHEN o.service <> " . FP_SERVICE_ID . " THEN 'refused: billed by another service'
               ELSE 'WOULD DELETE (soft) + return stock if consumable/med' END AS decision
   FROM orders o
   LEFT JOIN acts a         ON a.act_id  = o.item AND a.type = o.type
   LEFT JOIN consommables c ON c.id      = o.item AND o.type = 'consommable'
   LEFT JOIN products p     ON p.prod_id = o.item AND o.type = 'med'
   LEFT JOIN services s     ON s.id      = o.service
   WHERE o.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
   ORDER BY o.order_id DESC LIMIT 25")->fetchAll());

echo '<h2>2. How many lines each service owns (last 30 days)</h2>';
table($dbh->query(
  "SELECT COALESCE(s.service, CONCAT('service #', o.service)) AS billed_by, COUNT(*) AS lines_,
          SUM(o.deleted = 1) AS already_deleted,
          CASE WHEN o.service = " . FP_SERVICE_ID . " THEN 'deletable from FP' ELSE 'protected' END AS status
   FROM orders o LEFT JOIN services s ON s.id = o.service
   WHERE o.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
   GROUP BY o.service ORDER BY lines_ DESC")->fetchAll());

echo '<h2>3. The audit log can record it</h2>';
$col = $dbh->query("SELECT COLUMN_TYPE FROM information_schema.columns
                    WHERE table_schema = DATABASE() AND table_name = 'fp_billed_acts' AND column_name = 'outcome'")->fetchColumn();
echo '<p><code>fp_billed_acts.outcome</code> is <code>' . h($col) . '</code> &mdash; '
   . (stripos((string)$col, "'deleted'") !== false
      ? '<b style="color:#1e7e34">accepts \'deleted\'</b> (migration 016 applied).'
      : '<b style="color:#c82333">does NOT accept \'deleted\' &mdash; run migration 016 first.</b>') . '</p>';
table($dbh->query("SELECT outcome, COUNT(*) AS rows_ FROM fp_billed_acts GROUP BY outcome ORDER BY rows_ DESC")->fetchAll());

echo '<h2>4. Stock that would be returned</h2>';
echo '<p>Deleting a consumable or drug line gives the quantity back, exactly as the host does '
   . '(<code>app/models/Orders.php</code>). Acts have no stock.</p>';
table($dbh->query(
  "SELECT o.order_id, o.type, COALESCE(c.name_consommable, p.description) AS item, o.quantity AS would_return,
          COALESCE(c.qtty, p.qtty) AS stock_now
   FROM orders o
   LEFT JOIN consommables c ON c.id = o.item AND o.type = 'consommable'
   LEFT JOIN products p     ON p.prod_id = o.item AND o.type = 'med'
   WHERE o.service = " . FP_SERVICE_ID . " AND o.deleted = 0 AND o.type IN ('consommable','med')
   ORDER BY o.order_id DESC LIMIT 10")->fetchAll(), 'no FP consumable or drug lines on the invoice right now');

echo '<p style="margin-top:24px;color:#64748b">Read-only. Nothing was written.</p>';
