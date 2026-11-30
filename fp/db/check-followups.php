<?php
/* =============================================================================
   fp/db/check-followups.php
   -----------------------------------------------------------------------------
   READ-ONLY. Does the "Add follow-up visit" modal reach the database, and which
   of its twenty fields have a column to land in?

   Changes nothing. Safe to run any number of times.
   ============================================================================= */
error_reporting(E_ALL); ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }
require_once __DIR__ . '/../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

echo '<h2>FP - the follow-up visit modal vs the database</h2><pre>';

echo "\n1. fp_followups columns\n";
$cols = $dbh->query(
    "SELECT COLUMN_NAME AS c, COLUMN_TYPE AS t, IS_NULLABLE AS n
       FROM information_schema.columns
      WHERE table_schema = DATABASE() AND table_name = 'fp_followups'
      ORDER BY ORDINAL_POSITION")->fetchAll();
foreach ($cols as $c) printf("   %-22s %s%s\n", $c['c'], $c['t'], $c['n'] === 'NO' ? ' NOT NULL' : '');
$have = array_column($cols, 'c');

echo "\n2. the modal's fields, and where each one lands\n";
$fields = [
    'fu-visit-date'     => ['Visiting date',        'visit_date'],
    'fua-visit-type'    => ['Consultation type',    'visit_type'],
    'fua-practitioner'  => ['Practitioner (code)',  'practitioner_code'],
    'fua-complaints'    => ['Chief complaints',     'complaints'],
    'fu-prac-name'      => ['Practitioner name',    'practitioner'],
    'fu-next-appt'      => ['Next appointment',     'next_appt'],
    'fu-weight'         => ['Weight',               'weight_kg'],
    'fua-liver'         => ['Liver',                'exam_liver'],
    'fua-breasts'       => ['Breasts',              'exam_breasts'],
    'fu-bp-sys'         => ['BP systolic',          'bp_sys'],
    'fu-bp-dia'         => ['BP diastolic',         'bp_dia'],
    'fua-legs'          => ['Legs',                 'exam_legs'],
    'fu-vulva'          => ['Vulva',                'gyn_exam'],
    'fu-cervical'       => ['Cervical',             'gyn_exam'],
    'fu-uterus'         => ['Uterus',               'gyn_exam'],
    'fu-gyn-others'     => ['Gyn others',           'gyn_exam'],
    'fu-observations'   => ['Observations',         'observations'],
    'fua-conclusion'    => ['Conclusion',           'conclusion'],
    'fua-prev-method'   => ['Previous method',      'previous_method'],
    'fu-method-prov'    => ['Method provided',      'method_provided'],
    'fua-method-period' => ['Method period',        'method_period'],
];
$missing = 0;
foreach ($fields as $id => [$label, $col]) {
    $ok = in_array($col, $have, true);
    if (!$ok) $missing++;
    printf("   %-18s %-22s -> %-20s %s\n", $id, $label, $col, $ok ? 'column exists' : 'NO COLUMN');
}
printf("\n   %d of %d fields have nowhere to go.\n", $missing, count($fields));

echo "\n3. how many follow-up rows exist, and when they were written\n";
printf("   rows: %s\n", $dbh->query("SELECT COUNT(*) FROM fp_followups")->fetchColumn());
printf("   rows with a consultation_id: %s\n",
    $dbh->query("SELECT COUNT(*) FROM fp_followups WHERE consultation_id IS NOT NULL")->fetchColumn());
foreach ($dbh->query("SELECT * FROM fp_followups ORDER BY id DESC LIMIT 5")->fetchAll() as $r) {
    $bits = [];
    foreach ($r as $k => $v) if ($v !== null && $v !== '') $bits[] = "$k=" . mb_substr((string)$v, 0, 24);
    echo '   ' . implode('  ', $bits) . "\n";
}

echo "\n</pre>";
