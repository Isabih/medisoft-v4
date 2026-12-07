<?php
// 25 Nov 2026: from the CPoN grid of the maternity module (maternity_cpon): visit N counts when its
// "Consultation Date" falls in the month; Hb, MUAC and iron/folic acid are read on that visit - HmisFormModel::postnatal().
require_once __DIR__ . '/_hmis_counts.php';
?>
<!-- Section VIII: Postnatal Care -->
<table>
  <tr>
    <th colspan="4" class="section-title">VIII. Postnatal care</th>
  </tr>
  <tr>
    <th></th>
    <th></th>
    <th>Mother</th>
    <th>Newborn</th>
  </tr>
  <tr>
    <td>1</td>
    <td>PNC1 visit at 24th Hour of birth / CPoN1 endéans 24 heures</td>
    <td><?= hmis_v(hmis_section('postnatal')[1]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[1]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Mothers screened for anemia during PNC 1 Visit Mères depistées pour anémie pendant la CPoN 1</td>
    <td><?= hmis_v(hmis_section('postnatal')[2]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[2]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Mothers received Iron/Folic Acid during PNC1 Visit/ Meres ayant t reçu le fer/acide folique pendant la CPoN1</td>
    <td><?= hmis_v(hmis_section('postnatal')[3]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[3]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>4</td>
    <td>PNC 2 visits at 3rd Day after birth /CPoN 2 au 3eme jour après la naissance</td>
    <td><?= hmis_v(hmis_section('postnatal')[4]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[4]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>5</td>
    <td>PNC 3 visits between 7th and 14th Day after birth /CPoN3 entre le 7eme et le 14-eme jour après la naissance</td>
    <td><?= hmis_v(hmis_section('postnatal')[5]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[5]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>6</td>
    <td>PNC 4 Visit at 6 weeks (42 days) after birth/CPoN4 a 6 semaines (42-eme jour) après la naissance</td>
    <td><?= hmis_v(hmis_section('postnatal')[6]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[6]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Mothers screened by MUAC for malnutrition during PNC4 Visit / Les mères depistées pour malnutrition avec MUAC pendant la CPoN 4</td>
    <td><?= hmis_v(hmis_section('postnatal')[7]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[7]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Mothers malnourished (MUAC < 21 cm) during PNC4 Visit/ Les mères depistées malnourries pendant la CPoN 4(MUAC < 21 cm)</td>
    <td><?= hmis_v(hmis_section('postnatal')[8]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[8]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>9</td>
    <td>Mothers screened for anemia during PNC 4 Visit/Les mères depistées pour anémie pendant la CPoN4</td>
    <td><?= hmis_v(hmis_section('postnatal')[9]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[9]['newborn'] ?? 0) ?></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Mother with anemia (Hb<9.5 Gr/Dl) detected during PNC Visits (PNC1 and PNC4) /Les mères detectées anemiques durant les CPoN 1 et CPoN4 )</td>
    <td><?= hmis_v(hmis_section('postnatal')[10]['mother'] ?? 0) ?></td>
    <td><?= hmis_v(hmis_section('postnatal')[10]['newborn'] ?? 0) ?></td>
  </tr>
</table>