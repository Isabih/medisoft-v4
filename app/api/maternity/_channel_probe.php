<?php
/** TEMPORARY read-only probe for the full-channel live test (28 Sep 2026): the host rows a
 *  maternity encounter produces. Login + localhost only. Delete (410) after the test.
 *  GET ?client_id=N[&date=YYYY-MM-DD]  -> orders / posologies / encounters / lab_results /
 *  receipts for that client and day, plus stock snapshots for the products / consumables named. */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../api_auth_guard.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); echo '{"ok":false,"error":"localhost only"}'; exit; }
require_once __DIR__ . '/../../../link2.php';
$db = (new Database())->connect(); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$cid = (int) ($_GET['client_id'] ?? 0); $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');
$q = function ($sql, $p = []) use ($db) { try { $s = $db->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { return ['error' => $e->getMessage()]; } };
$cols = fn($t) => array_column($q("SELECT COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION", [$t]), 'c');
$out = ['client_id' => $cid, 'date' => $date];
foreach (['insurances','lab_results','receipts','posologies','encounters','clientts','products','consommables','acts'] as $t) $out['cols'][$t] = $cols($t);
$out['patient'] = $q("SELECT p.patient_id, p.insurance_id, ip.insu_id, i.*, ip.categorie, ip.percentage FROM patients p LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id LEFT JOIN insurances i ON i.id = ip.insu_id WHERE p.patient_id = ?", [$cid]);
$out['queue'] = $q("SELECT * FROM clientts WHERE client_id = ? AND date = ?", [$cid, $date]);
$out['orders_cols'] = $cols('orders');
$out['orders'] = $q("SELECT o.*, a.act, a.type act_type, pr.description product, c.name_consommable consumable FROM orders o LEFT JOIN acts a ON o.type IN ('soins','laboratoire','consultation','TM') AND a.act_id = o.item LEFT JOIN products pr ON o.type = 'med' AND pr.prod_id = o.item LEFT JOIN consommables c ON o.type = 'consommable' AND c.id = o.item WHERE o.client_id = ? AND o.date = ? ORDER BY o.order_id", [$cid, $date]);
$out['posologies'] = $q("SELECT * FROM posologies WHERE client_id = ? ORDER BY 1 DESC LIMIT 10", [$cid]);
$out['encounters'] = $q("SELECT * FROM encounters WHERE client_id = ? ORDER BY 1 DESC LIMIT 10", [$cid]);
$out['lab_results'] = $q("SELECT * FROM lab_results WHERE client_id = ? ORDER BY 1 DESC LIMIT 10", [$cid]);
$out['receipts'] = $q("SELECT r.* FROM receipts r JOIN orders o ON o.order_id = r.order_id WHERE o.client_id = ? AND o.date = ?", [$cid, $date]);
$ids = ['med' => [], 'consommable' => []];
if (is_array($out['orders'])) foreach ($out['orders'] as $o) if (isset($o['type'], $ids[$o['type']])) $ids[$o['type']][] = (int) $o['item'];
$out['products_stock'] = $ids['med'] ? $q("SELECT prod_id, description, unit_price, qtty FROM products WHERE prod_id IN (" . implode(',', $ids['med']) . ")") : [];
$out['consumables_stock'] = $ids['consommable'] ? $q("SELECT id, name_consommable, unit_price, qtty FROM consommables WHERE id IN (" . implode(',', $ids['consommable']) . ")") : [];
$out['maternity_discharge'] = $q("SELECT * FROM maternity_discharge WHERE client_id = ? ORDER BY id DESC LIMIT 3", [$cid]);
echo json_encode($out, JSON_PRETTY_PRINT);
