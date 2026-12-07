<?php
/* =============================================================================
   fp/db/install-billing.php - adds the billing bridge to an EXISTING FP install.
   -----------------------------------------------------------------------------
   Creates fp_method_acts + fp_billed_acts (sql/fp_billing.sql) and seeds the
   method -> act rules by act NAME against the host `acts` table. Idempotent:
   tables use CREATE TABLE IF NOT EXISTS, rules are only inserted when absent.
   Touches nothing outside the fp_ prefix. Guarded: local access only.

     status page          changes nothing, shows what is installed
     ?action=install      create the tables and seed the rules
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';   /* DB_* constants + $dbh (PDO) */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function tableExists(PDO $dbh, string $name): bool {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$name]);
    return (int)$st->fetchColumn() > 0;
}

/* Every act the seed rules refer to - reported so a facility whose
   tarification names them differently can see what did not map. */
$SEED_ACTS = [
    'Insertion of subdermal contraceptive implant',
    'Removal of subdermal contraceptive implant',
    'Insertion of intrauterine contraceptive device',
    'Removal of intrauterine contraceptive device',
    'Individual counseling/therapy session',
    'Pregnancy test',
];

echo "<h2>FP billing bridge installer</h2><pre>";
printf("Database: %s (via link.php)\n\n", $dbh->query('SELECT DATABASE()')->fetchColumn());

echo "HOST TABLES (read: acts, consommables, insurances, patients; written: orders, consommables.qtty)\n";
foreach (['acts', 'consommables', 'orders', 'insurances', 'patients'] as $t) {
    printf("  %-16s %s\n", $t, tableExists($dbh, $t) ? 'OK' : 'MISSING');
}
echo "\nFP BILLING OBJECTS\n";
foreach (['fp_method_acts', 'fp_billed_acts'] as $t) {
    printf("  %-16s %s\n", $t, tableExists($dbh, $t) ? 'present' : 'not installed');
}
echo "\nACTS THE SEED RULES EXPECT IN `acts`\n";
$find = $dbh->prepare("SELECT act_id, type FROM acts WHERE act = ? LIMIT 1");
foreach ($SEED_ACTS as $name) {
    $find->execute([$name]);
    $row = $find->fetch(PDO::FETCH_ASSOC);
    printf("  %-50s %s\n", $name, $row ? "act_id {$row['act_id']} ({$row['type']})" : 'NOT FOUND - rule skipped');
}

$action = $_GET['action'] ?? '';
if ($action === '') {
    if (tableExists($dbh, 'fp_method_acts')) {
        $n = $dbh->query("SELECT COUNT(*) FROM fp_method_acts")->fetchColumn();
        printf("\nRules installed: %d\n", $n);
    }
    echo "\nActions:\n  ?action=install   create the two fp_ tables (if missing) and seed the rules (adds only missing rules)\n</pre>";
    exit;
}
if ($action !== 'install') exit("Unknown action.</pre>");

$file = __DIR__ . '/../sql/fp_billing.sql';
if (!file_exists($file)) exit("FAIL: sql/fp_billing.sql not found.</pre>");
$lines = array_filter(array_map('rtrim', explode("\n", file_get_contents($file))), fn ($l) => !preg_match('/^\s*--/', $l));
$statements = array_filter(array_map('trim', explode(";\n", implode("\n", $lines))));

/* v2 columns on an existing install (MySQL 8: no ADD COLUMN IF NOT EXISTS) */
function columnExists(PDO $dbh, string $table, string $col): bool {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $st->execute([$table, $col]);
    return (int)$st->fetchColumn() > 0;
}
if (tableExists($dbh, 'fp_method_acts') && !columnExists($dbh, 'fp_method_acts', 'item_kind')) {
    $dbh->exec("ALTER TABLE fp_method_acts ADD COLUMN item_kind ENUM('act','consumable') NOT NULL DEFAULT 'act' AFTER role");
    echo "\nAdded fp_method_acts.item_kind\n";
}
if (tableExists($dbh, 'fp_billed_acts') && !columnExists($dbh, 'fp_billed_acts', 'item_kind')) {
    $dbh->exec("ALTER TABLE fp_billed_acts ADD COLUMN item_kind ENUM('act','consumable') NOT NULL DEFAULT 'act' AFTER order_id");
    echo "Added fp_billed_acts.item_kind\n";
}

/* v3: medications - widen the item_kind ENUM when it lacks 'med' */
foreach (['fp_method_acts', 'fp_billed_acts'] as $t) {
    if (!tableExists($dbh, $t) || !columnExists($dbh, $t, 'item_kind')) continue;
    $st = $dbh->prepare("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = 'item_kind'");
    $st->execute([$t]);
    if (stripos((string)$st->fetchColumn(), "'med'") === false) {
        $dbh->exec("ALTER TABLE $t MODIFY COLUMN item_kind ENUM('act','consumable','med') NOT NULL DEFAULT 'act'");
        echo "Widened $t.item_kind to include 'med'\n";
    }
}

/* v5: the consultation payload carries a 'lab' row type (lab requests snapshot)
   since the lab bridge - widen fp_consultation_rows.row_type so a save with
   lab lines does not roll back on the ENUM. */
if (tableExists($dbh, 'fp_consultation_rows')) {
    $st = $dbh->query("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'fp_consultation_rows' AND column_name = 'row_type'");
    if (stripos((string)$st->fetchColumn(), "'lab'") === false) {
        $dbh->exec("ALTER TABLE fp_consultation_rows MODIFY COLUMN row_type ENUM('diagnosis','drug','consumable','exam_result','lab') NOT NULL");
        echo "Widened fp_consultation_rows.row_type to include 'lab'\n";
    }
}

$before = tableExists($dbh, 'fp_method_acts') ? (int)$dbh->query("SELECT COUNT(*) FROM fp_method_acts")->fetchColumn() : 0;
$done = 0; $failed = [];
foreach ($statements as $s) {
    if ($s === '') continue;
    if (!preg_match('/^(CREATE TABLE (IF NOT EXISTS )?fp_|INSERT INTO fp_)/i', $s)) {
        $failed[] = 'SKIPPED non-fp statement: ' . substr($s, 0, 80);
        continue;
    }
    try { $dbh->exec($s); $done++; }
    catch (PDOException $e) { $failed[] = substr($s, 0, 70) . ' ... => ' . $e->getMessage(); }
}
/* de-duplicate consumable rules that point at two price entries of the same
   item (e.g. sterile gloves 7.5 exist as #8 and #11): keep the oldest */
$dups = $dbh->exec(
    "DELETE m1 FROM fp_method_acts m1
     JOIN fp_method_acts m2 ON m2.item_kind = m1.item_kind AND m2.role = m1.role
       AND m2.matrix_key <=> m1.matrix_key AND m2.consult_type <=> m1.consult_type AND m2.note <=> m1.note
       AND m2.id < m1.id
     WHERE m1.item_kind IN ('consumable','med')");
if ($dups) echo "Removed $dups duplicate consumable/medication rule(s).\n";
$after = (int)$dbh->query("SELECT COUNT(*) FROM fp_method_acts")->fetchColumn();

printf("\nExecuted %d statements. Rules: %d before, %d after (+%d).\n", $done, $before, $after, $after - $before);
if ($failed) echo "\nPROBLEMS:\n  " . implode("\n  ", array_map('htmlspecialchars', $failed)) . "\n";

echo "\nRULES NOW IN PLACE\n";
$rows = $dbh->query(
    "SELECT m.role, m.item_kind, m.matrix_key, m.method_key, m.consult_type, m.act_id, m.auto_select,
            CASE m.item_kind WHEN 'consumable' THEN c.name_consommable WHEN 'med' THEN p.description ELSE a.act END AS label
     FROM fp_method_acts m
     LEFT JOIN acts a ON a.act_id = m.act_id AND m.item_kind = 'act'
     LEFT JOIN consommables c ON c.id = m.act_id AND m.item_kind = 'consumable'
     LEFT JOIN products p ON p.prod_id = m.act_id AND m.item_kind = 'med'
     WHERE m.active = 1 ORDER BY m.item_kind, m.role, m.matrix_key, m.method_key, m.consult_type, m.sort_order")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    printf("  %-10s %-8s %-5s %-8s %-20s -> #%-4s %-60s %s\n",
        $r['item_kind'], $r['role'], $r['matrix_key'] ?? '-', $r['method_key'] ?? '-', $r['consult_type'] ?? '(any)',
        $r['act_id'], htmlspecialchars(mb_substr((string)($r['label'] ?? 'ITEM MISSING'), 0, 60)), $r['auto_select'] ? 'pre-ticked' : 'optional');
}
echo "\nRESULT: " . ($failed ? 'INCOMPLETE - review problems above' : 'Billing bridge installed.') . "</pre>";
