<?php
// 25 Nov 2026: from the maternity delivery record of the month (antibiotics, PPH management, placenta, post-abortion care,
// instrumental delivery, magnesium sulfate, transfusion) and maternity_transfer - see HmisFormModel::obstetric().
require_once __DIR__ . '/_hmis_counts.php';
?>
<!-- Section VII: Obstetrical Complications -->
<table>
  <tr>
    <th colspan="4" class="section-title">VII. Obstetrical Complications/Complications obstetricales</th>
  </tr>
</table>

<table>
  <tr>
    <th>B</th>
    <th>Emergency Obstetric and Neonatal Care Interventions (Basic and Comprehensive): Les fonctions de Soins obstetricaux et neonataux d'urgence complets</th>
    <th>Number</th>
  </tr>
  <tr>
    <td>1</td>
    <td>Intravenous/Intramuscular antibiotics to manage Obstetrical Infections/ Cas ayant reçu les Antibiotiques intraveineuses/Intramusculaires pour traiter les infections puerpérales</td>
    <td><?= hmis_v(hmis_section('obstetric')[1] ?? 0) ?></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Mother received uterotonic drugs to manage PPH/ Femme ayant recu un uterotonique pour traiter l'hémorragie du post partum</td>
    <td><?= hmis_v(hmis_section('obstetric')[2] ?? 0) ?></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Manual removal of placenta/ Delivrance manuelle du placenta</td>
    <td><?= hmis_v(hmis_section('obstetric')[3] ?? 0) ?></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Post-Abortion Care (Manual vacuum aspiration)/ Soins Post-Avortement (Aspiration Manuelle ou curettage)</td>
    <td><?= hmis_v(hmis_section('obstetric')[4] ?? 0) ?></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Delivery by Vacuum extraction/ Accouchement par ventouse obstetricale</td>
    <td><?= hmis_v(hmis_section('obstetric')[5] ?? 0) ?></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Severe Pre and eclampsia cases receiving magnesium sulfate/ Cas de (pré) éclampsie qui ont reçus le sulfate de magnésium</td>
    <td><?= hmis_v(hmis_section('obstetric')[6] ?? 0) ?></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Blood transfusion for obstetrical complications /Transfusion sanguine pour complication obstétricales</td>
    <td><?= hmis_v(hmis_section('obstetric')[7] ?? 0) ?></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Women with obstetrical complications referred for emergency care to higher levels /Femmes avec complications obstetricales transferees a l'echelon supérieur</td>
    <td><?= hmis_v(hmis_section('obstetric')[8] ?? 0) ?></td>
  </tr>
</table>