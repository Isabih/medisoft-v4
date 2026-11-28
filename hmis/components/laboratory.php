<?php
/* Section XI: Laboratory. 25 Nov 2026: filled from the lab results of the month (lab_results x acts,
   deleted and "not done" results out), each exam put on its form line by its name - the rules are in
   app/models/hmis/HmisFormModel::labRules(). Positive = result "Positive"; species and stool parasites
   are read from the result comment; a swab is a vaginal swab for a woman and a urethral swab for a man.
   The old markup repeated every label and its header did not match its cells, so the section is drawn
   again with the same lines in the same order. */
require_once __DIR__ . '/_hmis_counts.php';
$lab = hmis_section('laboratory');
$labRow = function (string $label, ?string $key, bool $posOnly = false) use ($lab) {
    $e = $key === null ? null : ($key === '_total' ? ($lab['total'] ?? []) + ['pos' => null, 'neg' => null] : ($lab['exams'][$key] ?? ['u5' => 0, 'o5' => 0, 'all' => 0, 'pos' => 0, 'neg' => 0]));
    $c = function ($v) { return $v === null ? '' : (string) (int) $v; };
    $h = '<tr><td align="left">' . $label . '</td>';
    if ($e === null) return $h . '<td></td><td></td><td></td><td></td><td></td></tr>';
    if ($posOnly) return $h . '<td></td><td></td><td></td><td>' . $c($e['pos'] ?? 0) . '</td><td></td></tr>';
    return $h . '<td>' . $c($e['u5'] ?? 0) . '</td><td>' . $c($e['o5'] ?? 0) . '</td><td><b>' . $c($e['all'] ?? 0) . '</b></td><td>' . $c($e['pos'] ?? null) . '</td><td>' . $c($e['neg'] ?? null) . '</td></tr>';
};
$labHead = function (string $label) { return '<tr><td align="left" colspan="6"><b>' . $label . '</b></td></tr>'; };
$para = $lab['para'] ?? [];
$paraRow = function (string $label, string $key) use ($para) {
    $p = $para[$key] ?? ['a0_4' => 0, 'a5_15' => 0, 'a16' => 0];
    return '<tr><td align="left">' . $label . '</td><td>' . (int) $p['a0_4'] . '</td><td>' . (int) $p['a5_15'] . '</td><td>' . (int) $p['a16'] . '</td><td><b>' . ((int) $p['a0_4'] + (int) $p['a5_15'] + (int) $p['a16']) . '</b></td></tr>';
};
?>
<!-- Laboratory Services -->
<table>
  <tr>
    <th colspan="6" class="section-title">XI. Laboratory /Laboratoire</th>
  </tr>
  <tr>
    <th rowspan="2">A.Exams/ Examens</th>
    <th colspan="3">Exams done / Examens faits</th>
    <th rowspan="2">Positives</th>
    <th rowspan="2">Negatives</th>
  </tr>
  <tr>
    <th>&lt;5yrs</th>
    <th>5yrs+</th>
    <th>total</th>
  </tr>
  <?= $labRow('1. Blood Smears Plasmodium', 'smear') ?>
  <?= $labRow('a. Blood Smears Plasmodium Falciparum', 'smear_pf', true) ?>
  <?= $labRow('b. Blood Smears Plasmodium Malaria', 'smear_pm', true) ?>
  <?= $labRow('c. Blood Smears Plasmodium Vivax', 'smear_pv', true) ?>
  <?= $labRow('d. Smears plasmodium knowlesi', 'smear_pk', true) ?>
  <?= $labRow('e. Blood Smears Plasmodium Ovale', 'smear_po', true) ?>
  <?= $labRow('2. Rapid Diagnostic Tests for Malaria/ Test rapide du paludisme', 'rdt') ?>
  <?= $labRow('3. Stools Samples TOTAL/. Examens de selles (nombre d’échantillons analysés)', 'stool') ?>
</table>

<table>
  <tr>
    <th rowspan="2">Of which</th>
    <th colspan="4">Positif / Age group</th>
  </tr>
  <tr>
    <th>0–4 Yrs</th>
    <th>5–15 Yrs</th>
    <th>16+ Yrs</th>
    <th>total</th>
  </tr>
  <?= $paraRow('3.1 Ascaris', 'ascaris') ?>
  <?= $paraRow('3.2 Trichuris (Tricocephale)', 'trichuris') ?>
  <?= $paraRow('3.3 Ankylostoma (hookworms)', 'hookworm') ?>
  <?= $paraRow('3.4 Schistosoma in stool Positive', 'schisto') ?>
  <?= $paraRow('3.5 Taenia (solium and saginata)', 'taenia') ?>
  <?= $paraRow('3.6 Entamoeba histolytica', 'entamoeba') ?>
  <?= $paraRow('3.7 Giardia lamblia or intestinalis', 'giardia') ?>
  <?= $paraRow('3.8 Enterobius vermicularis (Oxyure)', 'enterobius') ?>
  <?= $paraRow('3.9 Strongyloides stercolaris (Angillule)', 'strongy') ?>
  <?= $paraRow('3.10 Trichomonas intestinalis', 'trichomonas') ?>
  <?= $paraRow('3.11 Other parasites in stools/ Autres parasites intestinaux', 'other') ?>
</table>

<table>
  <tr>
    <th rowspan="2">Exams/ Examens</th>
    <th colspan="3">Exams done / Examens faits</th>
    <th rowspan="2">Positives</th>
    <th rowspan="2">Negatives</th>
  </tr>
  <tr>
    <th>&lt;5yrs</th>
    <th>5yrs+</th>
    <th>total</th>
  </tr>
  <?= $labHead('4. urine') ?>
  <?= $labRow('4.1. Sugar/ Sucre', 'urine_sug') ?>
  <?= $labRow('4.2. Albumin/ Albumine', 'urine_alb') ?>
  <?= $labRow('4.3. Pregnancy test/ Test de grossesse', 'urine_preg') ?>
  <?= $labHead('5. Bacteriology/ Bactériologie') ?>
  <?= $labHead('5.1.Vaginal swab/ Ecouvillon vaginal') ?>
  <?= $labRow('5.1.a Fresh/ Frais', 'swab_fresh_vag') ?>
  <?= $labRow('5.1.b Gram/ Gram', 'swab_gram_vag') ?>
  <?= $labRow('5.1.c Of which diplococcus gram (-)/don’t diplococcus gram (-)', 'diplo_vag', true) ?>
  <?= $labHead('5.2. Urethral swab/ Ecouvillon urétral') ?>
  <?= $labRow('5.2.a Fresh/ Frais', 'swab_fresh_ureth') ?>
  <?= $labRow('5.2.b Gram/ Gram', 'swab_gram_ureth') ?>
  <?= $labRow('5.2.c Of which diplococcus gram (-)/don’t diplococcus gram (-)', 'diplo_ureth', true) ?>
  <?= $labHead('5.3 Urine') ?>
  <?= $labRow('5.3.a Fresh/ Frais', 'urine_fresh') ?>
  <?= $labRow('5.3.b Gram/ Gram', 'urine_gram') ?>
  <?= $labRow('5.3.c Of which diplococcus gram (-)/don’t diplococcus gram (-)', 'diplo_urine', true) ?>
  <?= $labHead('6. Blood/ Sang') ?>
  <?= $labRow('6.1. RPR', 'rpr') ?>
  <?= $labRow('6.2. HIV final result/ HIV résultat final', 'hiv') ?>
  <?= $labRow('6.3. ESR/VS', 'esr') ?>
  <?= $labRow('6.4. Full Blood Count (FBC/NFS)', 'fbc') ?>
  <?= $labRow('6.5. ALAT(GPT)', 'alat') ?>
  <?= $labRow('6.6. Creatinine', 'creat') ?>
  <?= $labRow('6.7. Blood glucose', 'glucose') ?>
  <?= $labRow('6.8. Amylase', 'amylase') ?>
  <?= $labRow('6.9. CD4', 'cd4') ?>
  <?= $labRow('6.10. Pregnancy test/ Test de grossesse', 'blood_preg') ?>
  <?= $labRow('6.11. CRAG (Serum Cryptococcal Antigen)', 'crag') ?>
  <?= $labRow('6.12. HBV (Hepatitis B Virus)', 'hbv') ?>
  <?= $labRow('6.13. HCV (Hepatitis C Virus)', 'hcv') ?>
  <?= $labRow('7. Cerebro Spinal fluid / Liquide cérebro spinale', 'csf') ?>
  <?= $labRow('8. Other Lab tests/ Autres tests de laboratoires', 'other') ?>
  <?= $labRow('<b>9. Total Test Conducted in Laboratory</b>', '_total') ?>
  <?= $labRow('10.Total Test Conducted in laboratory specific to an outbreak', 'outbreak') ?>
</table>
