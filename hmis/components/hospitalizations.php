<?php
// 25 Nov 2026: admissions of the month and deaths (discharge "Patient Died") from the IPD module (ipd_admission), by age on that day.
require_once __DIR__ . '/_hmis_counts.php';
?>
<!-- Section V: Hospitalizations -->
<table>
  <tr>
    <th colspan="4" class="section-title">V. Hospitalizations / Hospitalisations</th>
  </tr>
</table>

<table>
  <tr>
    <td></td>
    <td align='left'>J) Summary by age/ Synthèse par age</td>
    <td>Under 1 years (include neonates)</td>
    <td>1 to 4 years</td>
    <td>5 Years and above</td>
  </tr>
  <tr>
    <td>1</td>
    <td align='left'>Hospitalized/ (Admissions during the month)/Hospitalisé</td>
    <td><?= hmis_v(hmis_section('hospitalizations')['adm']['u1'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('hospitalizations')['adm']['a1_4'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('hospitalizations')['adm']['o5'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>2</td>
    <td align='left'>Deaths/ Décès</td>
    <td><?= hmis_v(hmis_section('hospitalizations')['death']['u1'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('hospitalizations')['death']['a1_4'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('hospitalizations')['death']['o5'] ?? 0) ?></td>
  </tr>
</table>