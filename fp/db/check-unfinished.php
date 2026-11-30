<?php
/* =============================================================================
   fp/db/check-unfinished.php
   -----------------------------------------------------------------------------
   READ-ONLY. Runs the same logic as api/unfinished.php against the real
   database, so the SQL is proved against the real schema without a signed-in
   session - and so the centre can see how many consultations are sitting
   half-finished right now.

   Changes nothing. Safe to run any number of times.
   ============================================================================= */
error_reporting(E_ALL); ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }
require_once __DIR__ . '/../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function tbl(PDO $dbh, string $t): bool {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables
                          WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$t]);
    return (int)$st->fetchColumn() > 0;
}

$SOURCES = [
    'fp_enrollments'         => ['Client details / method', 'enrolled_date IS NULL'],
    'fp_obstetric_history'   => ['Obstetric history',       ''],
    'fp_clinical_screening'  => ['Clinical screening',      ''],
    'fp_eligibility_working' => ['Eligibility matrix',      ''],
    'fp_lab_requests'        => ['Lab request',             ''],
    'fp_followups'           => ['Follow-up visit',         'consultation_id IS NULL'],
];

echo '<h2>FP - consultations started and never completed</h2><pre>';

echo "\n1. the six places started work can live\n";
$DATED = ['fp_eligibility_working', 'fp_lab_requests'];
$parts = [];
$dated = [];
foreach ($SOURCES as $table => [$label, $extra]) {
    if (!tbl($dbh, $table)) { printf("   %-24s TABLE MISSING\n", $table); continue; }
    $isDated = in_array($table, $DATED, true);
    $sql = $isDated
        ? "SELECT patient_id, visit_date, MAX(updated_at) AS last_at FROM $table"
        : "SELECT patient_id, MAX(updated_at) AS last_at FROM $table";
    if ($extra !== '') $sql .= " WHERE $extra";
    $sql .= $isDated ? ' GROUP BY patient_id, visit_date' : ' GROUP BY patient_id';
    try {
        $rows = $dbh->query($sql)->fetchAll();
        printf("   %-24s %-32s %d row group(s)%s\n", $table, $extra ?: '(all rows)',
               count($rows), $isDated ? ' [dated]' : '');
        foreach ($rows as $r) {
            $pid = (int)$r['patient_id'];
            if ($pid <= 0) continue;
            $at = (string)$r['last_at'];
            if (!isset($parts[$pid][$label]) || $at > $parts[$pid][$label]) $parts[$pid][$label] = $at;
            if ($isDated) $dated[$pid][] = ['vd' => (string)$r['visit_date'], 'at' => $at];
        }
    } catch (Throwable $e) {
        printf("   %-24s QUERY FAILED: %s\n", $table, $e->getMessage());
    }
}

if (!$parts) { echo "\n   Nothing started anywhere - no unfinished consultations.\n</pre>"; exit; }

echo "\n2. when each of those clients was last COMPLETED\n";
$ids = array_keys($parts);
$in  = implode(',', array_fill(0, count($ids), '?'));
$st = $dbh->prepare("SELECT patient_id, MAX(COALESCE(completed_at, created_at)) AS done_at
                       FROM fp_consultations
                      WHERE status = 'completed' AND patient_id IN ($in)
                      GROUP BY patient_id");
$st->execute($ids);
$done = [];
foreach ($st->fetchAll() as $r) $done[(int)$r['patient_id']] = (string)$r['done_at'];
printf("   %d of %d have a completed consultation on record\n", count($done), count($ids));

echo "\n3. still open - work with no completion since\n";
$open = 0;
foreach ($parts as $pid => $bits) {
    $last  = max(array_values($bits));
    $since = $done[$pid] ?? '';
    if ($since !== '' && $since >= $last) continue;
    $shown = [];
    foreach ($bits as $label => $at) if ($at > $since) $shown[] = $label;
    $visitDate = null;
    foreach ($dated[$pid] ?? [] as $d) {
        if ($d['at'] <= $since) continue;
        if ($visitDate === null || $d['vd'] > $visitDate) $visitDate = $d['vd'];
    }
    $src = $visitDate !== null ? 'dated row' : 'day of last edit';
    if ($visitDate === null) $visitDate = substr($last, 0, 10);
    $nm = $dbh->prepare("SELECT given_name, family_name, beneficiary FROM patients WHERE patient_id = ? LIMIT 1");
    $nm->execute([$pid]);
    $p = $nm->fetch() ?: [];
    $name = trim(($p['given_name'] ?? '') . ' ' . ($p['family_name'] ?? '')) ?: ($p['beneficiary'] ?? '?');
    printf("   #%-6s %-28s reopen on %s (%-16s)  last %s\n      %s\n",
           $pid, mb_substr($name, 0, 28), $visitDate, $src, $last, implode(', ', $shown));
    $open++;
}
printf("\n   %d unfinished consultation(s).\n", $open);

echo "\n</pre>";
