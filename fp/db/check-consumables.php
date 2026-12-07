<?php
/* =============================================================================
   fp/db/check-consumables.php
   -----------------------------------------------------------------------------
   READ-ONLY. What is really in `consommables`, so the Consumables section can
   bind to real columns instead of guessed ones - in particular whether the
   table carries anything that belongs in the form's "UOM" box.

   Changes nothing. Safe to run any number of times.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

echo '<h2>FP - what is really in consommables?</h2><pre>';

echo "\n1. columns\n";
foreach ($dbh->query(
    "SELECT COLUMN_NAME AS c, COLUMN_TYPE AS t, IS_NULLABLE AS n
       FROM information_schema.columns
      WHERE table_schema = DATABASE() AND table_name = 'consommables'
      ORDER BY ORDINAL_POSITION")->fetchAll() as $c) {
    printf("   %-22s %s%s\n", $c['c'], $c['t'], $c['n'] === 'NO' ? ' NOT NULL' : '');
}

echo "\n2. how many, and what `type` actually holds\n";
printf("   rows: %s\n", $dbh->query("SELECT COUNT(*) FROM consommables")->fetchColumn());
foreach ($dbh->query(
    "SELECT type, COUNT(*) AS n FROM consommables GROUP BY type ORDER BY n DESC LIMIT 15")->fetchAll() as $r) {
    printf("   type = %-28s %s row(s)\n", '"' . $r['type'] . '"', $r['n']);
}

echo "\n3. ten real rows - does `code` or `full_desc` carry anything?\n";
foreach ($dbh->query(
    "SELECT id, name_consommable, code, full_desc, type, unit_price, qtty, insured
       FROM consommables ORDER BY name_consommable LIMIT 10")->fetchAll() as $r) {
    printf("   #%-4s code=%-12s %-38s full_desc=%-22s price=%-8s stock=%s\n",
        $r['id'], '"' . (string)$r['code'] . '"',
        mb_substr((string)$r['name_consommable'], 0, 38),
        '"' . mb_substr((string)$r['full_desc'], 0, 20) . '"',
        $r['unit_price'], $r['qtty']);
}
$nCode = $dbh->query("SELECT COUNT(*) FROM consommables WHERE TRIM(code) <> ''")->fetchColumn();
$nDesc = $dbh->query("SELECT COUNT(*) FROM consommables WHERE TRIM(full_desc) <> ''")->fetchColumn();
printf("\n   rows with a code: %s   rows with a full_desc: %s\n", $nCode, $nDesc);

echo "\n4. anything matching \"env\" (what the nurse was typing)\n";
$st = $dbh->prepare("SELECT id, name_consommable, type, unit_price, qtty FROM consommables WHERE name_consommable LIKE ? ORDER BY name_consommable LIMIT 10");
$st->execute(['%env%']);
$rows = $st->fetchAll();
if (!$rows) echo "   (no match)\n";
foreach ($rows as $r) {
    printf("   #%-5s %-42s type=%-14s price=%-9s stock=%s\n",
        $r['id'], mb_substr((string)$r['name_consommable'], 0, 42), (string)$r['type'], $r['unit_price'], $r['qtty']);
}

echo "\n</pre>";
