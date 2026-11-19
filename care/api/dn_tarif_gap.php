<?php
/**
 * Dental tariff gap (spec §2.2, §6 phase 1, D1). READ ONLY.
 * Compares the host act catalogue (acts.act) with eBuzima's 56 Dentistry procedure names
 * (care/config/dn-catalogue.json), normalised (case, accents, documented misspellings), exact match.
 *   GET            → {status, present:[{no, procedure, acts:[{act_id, act, speciality, ta..te, insured}]}], missing:[{no, procedure}], counts}
 *   GET ?format=csv → the same as a CSV file for management.
 * Prices of matched acts are the host's own, passed through; a missing procedure has NO price — the
 * module never invents one (management prices it from the national tariff).
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/dental/DentalRules.php';

try {
    $acts = $dbh->query('SELECT act_id, act, speciality, type, ta, tb, tc, td, te, insured FROM acts')->fetchAll(PDO::FETCH_ASSOC);
    $gap = DentalRules::tariffGap($acts);
} catch (Throwable $e) {
    hz_fail('Could not read the act catalogue: nothing to compare', 500);
}
$counts = ['catalogue' => count(DentalRules::catalogue()['tariff_gap']['procedures']), 'present' => count($gap['present']), 'missing' => count($gap['missing'])];

if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dental-tariff-gap-' . date('Y-m-d') . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");   // Excel reads UTF-8
    fputcsv($f, ['No', 'eBuzima procedure (Dentistry)', 'Status', 'Medisoft act id', 'Medisoft act', 'Speciality', 'ta', 'tb', 'tc', 'td', 'te']);
    foreach ($gap['present'] as $p) foreach ($p['acts'] as $a) {
        fputcsv($f, [$p['no'], $p['procedure'], 'in Medisoft', $a['act_id'], $a['act'], $a['speciality'], $a['ta'], $a['tb'], $a['tc'], $a['td'], $a['te']]);
    }
    foreach ($gap['missing'] as $m) fputcsv($f, [$m['no'], $m['procedure'], 'MISSING - to be priced by management', '', '', '', '', '', '', '', '']);
    fclose($f);
    exit;
}
hz_ok($gap + ['counts' => $counts, 'source' => DentalRules::catalogue()['tariff_gap']['_source']]);
