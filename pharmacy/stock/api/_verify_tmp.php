<?php
/* TEMPORARY read-only cross-check: recomputes the Overview figures with independent SQL.
   Delete after use. Session-guarded; SELECT only. */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo '{"ok":false}'; exit; }
ob_start(); require_once __DIR__ . '/../../../link.php'; ob_end_clean();
$q = function ($sql) use ($link) { $r = mysqli_query($link, $sql); if (!$r) return ['sql_error' => mysqli_error($link)]; $rows = []; while ($x = mysqli_fetch_assoc($r)) $rows[] = $x; return $rows; };
$today = date('Y-m-d'); $d30 = date('Y-m-d', strtotime('-30 days')); $d60 = date('Y-m-d', strtotime('-60 days')); $d90 = date('Y-m-d', strtotime('-90 days'));
$out = [
  'db'                  => $q("SELECT DATABASE() AS db")[0]['db'],
  'products_count'      => $q("SELECT COUNT(*) n FROM products")[0]['n'],
  'counter_value'       => $q("SELECT ROUND(SUM(qtty*unit_price)) v FROM products WHERE qtty>0")[0]['v'],
  'counter_zero'        => $q("SELECT COUNT(*) n FROM products WHERE qtty<=0")[0]['n'],
  'counter_low_default' => $q("SELECT COUNT(*) n FROM products WHERE qtty>0 AND qtty<=IF(urg_qty>0,urg_qty,3)")[0]['n'],
  'stock_rows'          => $q("SELECT COUNT(*) n, COUNT(DISTINCT prod_id) p FROM stock")[0],
  'orders_med_by_done'  => $q("SELECT done, COUNT(*) n, SUM(quantity) units FROM orders WHERE type='med' GROUP BY done"),
  'last_dispense_done2' => $q("SELECT MAX(date) d FROM orders WHERE type='med' AND done=2")[0]['d'],
  'last_order_any'      => $q("SELECT MAX(date) d FROM orders")[0]['d'],
  'disp30'              => $q("SELECT COALESCE(SUM(quantity),0) units, COUNT(DISTINCT client_id) patients, ROUND(COALESCE(SUM(quantity*unityp),0)) value FROM orders WHERE type='med' AND done=2 AND date>='$d30'")[0],
  'disp_prev30'         => $q("SELECT COALESCE(SUM(quantity),0) units FROM orders WHERE type='med' AND done=2 AND date>='$d60' AND date<'$d30'")[0]['units'],
  'monthly_done2'       => $q("SELECT DATE_FORMAT(date,'%Y-%m') ym, SUM(quantity) units FROM orders WHERE type='med' AND done=2 AND date>=DATE_FORMAT(DATE_SUB('$today', INTERVAL 5 MONTH),'%Y-%m-01') GROUP BY ym ORDER BY ym"),
  'monthly_all_med'     => $q("SELECT DATE_FORMAT(date,'%Y-%m') ym, SUM(quantity) units FROM orders WHERE type='med' AND date>=DATE_FORMAT(DATE_SUB('$today', INTERVAL 5 MONTH),'%Y-%m-01') GROUP BY ym ORDER BY ym"),
  'active_90d'          => $q("SELECT COUNT(DISTINCT item) n FROM orders WHERE type='med' AND done=2 AND date>='$d90' AND item IN (SELECT prod_id FROM products)")[0]['n'],
  'cover_sample'        => $q("SELECT p.prod_id, p.description, p.qtty, SUM(o.quantity) u90, ROUND(SUM(o.quantity)/90,2) daily, FLOOR(p.qtty/(SUM(o.quantity)/90)) days FROM orders o JOIN products p ON p.prod_id=o.item WHERE o.type='med' AND o.done=2 AND o.date>='$d90' GROUP BY p.prod_id ORDER BY days ASC LIMIT 5"),
  'pending_req'         => $q("SELECT COUNT(DISTINCT req_number) n FROM req_code WHERE confirm_dist=1 AND confirmed=0")[0]['n'],
  'req_list_rows'       => $q("SELECT COUNT(DISTINCT req_number) n FROM req_code WHERE confirm_dist=1")[0]['n'],
  'losses_rows'         => $q("SELECT COUNT(*) n FROM stock WHERE from_to='Loss'")[0]['n'],
];
echo json_encode(['ok' => true, 'data' => $out]);
