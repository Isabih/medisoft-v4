<?php
require 'includes/bootstrap.php';
require_once 'includes/ncd_orders_bridge.php';
$pdo = db();
header('Content-Type: text/plain; charset=utf-8');

echo "LAB TESTS -> Medisoft orders\n" . str_repeat('-', 40) . "\n";
$q = $pdo->query('SELECT COUNT(*) as c, medisoft_note FROM ncd_lab_order_tests WHERE medisoft_order_id IS NULL GROUP BY medisoft_note');
foreach ($q->fetchAll() as $r) {
  echo $r['c'] . ' - ' . ($r['medisoft_note'] ?: '(no note)') . "\n";
}
$q2 = $pdo->query('SELECT COUNT(*) as c FROM ncd_lab_order_tests WHERE medisoft_order_id IS NOT NULL');
echo $q2->fetchColumn() . " successfully pushed to medisoft\n";

echo "\nMEDICATIONS -> Medisoft orders\n" . str_repeat('-', 40) . "\n";
try {
  $q3 = $pdo->query('SELECT COUNT(*) as c, medisoft_note FROM ncd_prescriptions
                      WHERE (medisoft_order_id IS NULL OR medisoft_order_id = 0)
                        AND voided_at IS NULL AND status NOT IN ("draft","cancelled")
                      GROUP BY medisoft_note ORDER BY c DESC');
  foreach ($q3->fetchAll() as $r) {
    echo $r['c'] . ' - ' . ($r['medisoft_note'] ?: '(no note - never attempted)') . "\n";
  }
  $q4 = $pdo->query('SELECT COUNT(*) as c FROM ncd_prescriptions WHERE medisoft_order_id IS NOT NULL AND medisoft_order_id > 0');
  echo $q4->fetchColumn() . " successfully pushed to medisoft\n";
} catch (Throwable $e) {
  echo "prescriptions: " . $e->getMessage() . "\n";
}

echo "\nUNPUSHED PRESCRIPTION ROWS (latest 25)\n" . str_repeat('-', 40) . "\n";
try {
  $rows = $pdo->query('SELECT id, patient_id, medication_id, drug_name, dose, quantity, instructions, status, medisoft_note, created_at
                         FROM ncd_prescriptions
                        WHERE (medisoft_order_id IS NULL OR medisoft_order_id = 0)
                          AND voided_at IS NULL AND status NOT IN ("draft","cancelled")
                        ORDER BY id DESC LIMIT 25')->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $r) {
    echo sprintf("#%-6s pat=%-6s medid=%-6s %-28s dose=%-14s form=%-12s qty=%-10s poso=%-10s note=%s\n",
      $r['id'], $r['patient_id'], $r['medication_id'] ?? '-', substr((string)$r['drug_name'],0,28),
      substr((string)$r['dose'],0,14), '', substr((string)$r['quantity'],0,10),
      substr((string)$r['instructions'],0,10), $r['medisoft_note'] ?: '(none)');
  }
} catch (Throwable $e) { echo $e->getMessage() . "\n"; }

echo "\nMEDISOFT PRODUCTS matching the failing ingredients\n" . str_repeat('-', 40) . "\n";
$m = ncd_medisoft_conn();
if (!$m) { echo "medisoft connect failed\n"; }
else {
  foreach (['salbutamol','beclomet','ventolin','becloforte','budesonid','ipratrop','formoterol','seretide','inhaler','puff'] as $needle) {
    $esc = mysqli_real_escape_string($m, $needle);
    $q = mysqli_query($m, "SELECT prod_id, description, unit_price, insured FROM " . MEDISOFT_DB . ".products WHERE LOWER(description) LIKE '%$esc%' ORDER BY description LIMIT 25");
    $n = 0;
    echo "\n[" . $needle . "]\n";
    while ($q && ($row = mysqli_fetch_assoc($q))) {
      $n++;
      echo sprintf("   %-8s %-55s price=%-10s insured=%s\n", $row['prod_id'], $row['description'], $row['unit_price'], $row['insured']);
    }
    if (!$n) echo "   (no product)\n";
  }
}

echo "\nLOCAL medication_catalog rows for these ingredients\n" . str_repeat('-', 40) . "\n";
try {
  $st = $pdo->query("SELECT id, name, default_dose, prod_id FROM ncd_medication_catalog
                      WHERE LOWER(name) LIKE '%salbutamol%' OR LOWER(name) LIKE '%beclomet%'
                      ORDER BY name LIMIT 30");
  $any = false;
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $any = true;
    echo sprintf("   id=%-6s %-34s dose=%-14s prod_id=%s\n", $r['id'], $r['name'], $r['default_dose'] ?? '-', $r['prod_id'] ?? 'NULL');
  }
  if (!$any) echo "   (none)\n";
} catch (Throwable $e) { echo $e->getMessage() . "\n"; }

echo "\nncd_product_map rows for these ingredients\n" . str_repeat('-', 40) . "\n";
try {
  $st = $pdo->query("SELECT * FROM ncd_product_map
                      WHERE LOWER(COALESCE(medisoft_name,'')) LIKE '%salbutamol%' OR LOWER(COALESCE(medication_name,'')) LIKE '%salbutamol%'
                         OR LOWER(COALESCE(medisoft_name,'')) LIKE '%beclomet%' OR LOWER(COALESCE(medication_name,'')) LIKE '%beclomet%'
                      LIMIT 30");
  $any = false;
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $any = true; echo '   ' . json_encode($r) . "\n"; }
  if (!$any) echo "   (none)\n";
} catch (Throwable $e) { echo $e->getMessage() . "\n"; }

echo "\nTODAY'S PRESCRIPTIONS (local) — duplicate check\n" . str_repeat('-', 40) . "\n";
try {
  $st = $pdo->query("SELECT id, patient_id, encounter_id, medication_id, drug_name, dose, quantity, instructions, status,
                            medisoft_order_id, medisoft_note, created_at, voided_at
                       FROM ncd_prescriptions
                      WHERE DATE(created_at) = CURDATE()
                      ORDER BY patient_id, drug_name, id");
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    echo sprintf("   rx#%-6s pat=%-6s enc=%-6s %-26s dose=%-10s qty=%-10s ord=%-8s %s%s\n",
      $r['id'], $r['patient_id'], $r['encounter_id'] ?? '-', substr((string)$r['drug_name'],0,26),
      substr((string)$r['dose'],0,10), substr((string)$r['quantity'],0,10),
      $r['medisoft_order_id'] ?: '-', $r['voided_at'] ? 'VOIDED ' : '', $r['medisoft_note'] ?: '');
  }
} catch (Throwable $e) { echo $e->getMessage() . "\n"; }

echo "\nTODAY'S MEDISOFT ORDERS for NCD service (10) — duplicate check\n" . str_repeat('-', 40) . "\n";
if ($m) {
  $q = mysqli_query($m, "SELECT o.order_id, o.client_id, o.item, o.quantity, o.date, o.deleted, p.description
                           FROM " . MEDISOFT_DB . ".orders o
                           LEFT JOIN " . MEDISOFT_DB . ".products p ON p.prod_id = o.item
                          WHERE DATE(o.date) = CURDATE() AND o.service = 10 AND o.type = 'med'
                          ORDER BY o.client_id, p.description, o.order_id");
  $n = 0; $seen = [];
  while ($q && ($row = mysqli_fetch_assoc($q))) {
    $n++;
    $key = $row['client_id'] . '|' . $row['item'] . '|' . (int)$row['deleted'];
    $seen[$key] = ($seen[$key] ?? 0) + 1;
    echo sprintf("   ord=%-8s client=%-8s item=%-7s %-42s qty=%-8s del=%-3s\n",
      $row['order_id'], $row['client_id'], $row['item'], substr((string)$row['description'],0,42), $row['quantity'], $row['deleted']);
  }
  if (!$n) echo "   (none today)\n";
  echo "\n   DUPLICATES (same client + product, still active today):\n";
  $anyDup = false;
  foreach ($seen as $key => $count) {
    [$cl, $it, $del] = explode('|', $key);
    if ((int)$del === 0 && $count > 1) { $anyDup = true; echo "      client=$cl product=$it  x$count\n"; }
  }
  if (!$anyDup) echo "      (none)\n";
}


/* The ?retry=1 push was removed: this file is reachable without a login, and a
   page that writes real pharmacy orders should not be. Prescriptions that never
   reached Medisoft are retried automatically by rx_retry_unpushed() whenever the
   nurse saves or sends medication for that visit. */
