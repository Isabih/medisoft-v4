<?php
// 25 Nov 2026: from the FP module (fp_consultations / fp_enrollments) with the same counting as its own
// HMIS report (fp/api/hmis.php) - HmisFormModel::familyPlanning(). PPFP does not apply to combined pills (row 2).
require_once __DIR__ . '/_hmis_counts.php';
$fp = hmis_section('familyPlanning');
$fpRow = function (string $key, string $field) use ($fp) { return hmis_v($fp['rows'][$key][$field] ?? 0); };
?>
<!-- family planning -->
<table>
  <tr>
    <th colspan="7" class="section-title">X. Family Planning / Planification Familiale</th>
  </tr>
  <tr>
    <th>A.</th>
    <th>Methods</th>
    <th>
      New acceptors in program/ Nouveaux (elles) Acceptant (es)dans le programme</th>
    <th>PPFP uptake(before dischage)/PF en postpartum avan la sortie de maternite </th>
    <th>New Users of FP methods/Nouveaux (elles) utilisateurs (trices) de la methods de FP</th>
    <th>Stopped FP Method/ Arret de la methode PF</th>
    <th>Active users at end of the month/Utilisateur/trice a la fin du mois</th>
  </tr>
  <tr>
    <td>1</td>
    <td>Oral contraceptives,progestative/contraceptifs oraux, progestatif</td>
    <td><?= $fpRow('pp', 'newAcceptors') ?></td>
    <td><?= $fpRow('pp', 'ppfp') ?></td>
    <td><?= $fpRow('pp', 'newUsers') ?></td>
    <td><?= $fpRow('pp', 'stopped') ?></td>
    <td><?= $fpRow('pp', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Oral contraceptives,combined/contraceptifs oraux,combine</td>
    <td><?= $fpRow('pc', 'newAcceptors') ?></td>
    <td><?= '' ?></td>
    <td><?= $fpRow('pc', 'newUsers') ?></td>
    <td><?= $fpRow('pc', 'stopped') ?></td>
    <td><?= $fpRow('pc', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>3</td>
    <td>injectables(depo-provera)/injectables(depo-provera)</td>
    <td><?= $fpRow('inj_depo', 'newAcceptors') ?></td>
    <td><?= $fpRow('inj_depo', 'ppfp') ?></td>
    <td><?= $fpRow('inj_depo', 'newUsers') ?></td>
    <td><?= $fpRow('inj_depo', 'stopped') ?></td>
    <td><?= $fpRow('inj_depo', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>4</td>
    <td>injectbles_DMPA-SC/injectables_DMPA-SC</td>
    <td><?= $fpRow('inj_dmpasc', 'newAcceptors') ?></td>
    <td><?= $fpRow('inj_dmpasc', 'ppfp') ?></td>
    <td><?= $fpRow('inj_dmpasc', 'newUsers') ?></td>
    <td><?= $fpRow('inj_dmpasc', 'stopped') ?></td>
    <td><?= $fpRow('inj_dmpasc', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>5</td>
    <td>injectables(norristerant)</td>
    <td><?= $fpRow('inj_nor', 'newAcceptors') ?></td>
    <td><?= $fpRow('inj_nor', 'ppfp') ?></td>
    <td><?= $fpRow('inj_nor', 'newUsers') ?></td>
    <td><?= $fpRow('inj_nor', 'stopped') ?></td>
    <td><?= $fpRow('inj_nor', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>6</td>
    <td>implants/implanon NXT</td>
    <td><?= $fpRow('imp_implanon', 'newAcceptors') ?></td>
    <td><?= $fpRow('imp_implanon', 'ppfp') ?></td>
    <td><?= $fpRow('imp_implanon', 'newUsers') ?></td>
    <td><?= $fpRow('imp_implanon', 'stopped') ?></td>
    <td><?= $fpRow('imp_implanon', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>7</td>
    <td>implants/Jadelle</td>
    <td><?= $fpRow('imp_jadelle', 'newAcceptors') ?></td>
    <td><?= $fpRow('imp_jadelle', 'ppfp') ?></td>
    <td><?= $fpRow('imp_jadelle', 'newUsers') ?></td>
    <td><?= $fpRow('imp_jadelle', 'stopped') ?></td>
    <td><?= $fpRow('imp_jadelle', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>8</td>
    <td>IUD_Copper/DIU</td>
    <td><?= $fpRow('cu', 'newAcceptors') ?></td>
    <td><?= $fpRow('cu', 'ppfp') ?></td>
    <td><?= $fpRow('cu', 'newUsers') ?></td>
    <td><?= $fpRow('cu', 'stopped') ?></td>
    <td><?= $fpRow('cu', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>9</td>
    <td>IUD_Hormonal</td>
    <td><?= $fpRow('lng', 'newAcceptors') ?></td>
    <td><?= $fpRow('lng', 'ppfp') ?></td>
    <td><?= $fpRow('lng', 'newUsers') ?></td>
    <td><?= $fpRow('lng', 'stopped') ?></td>
    <td><?= $fpRow('lng', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Male condoms/ preservatifs masculins/td>
    <td><?= $fpRow('bar_male', 'newAcceptors') ?></td>
    <td><?= $fpRow('bar_male', 'ppfp') ?></td>
    <td><?= $fpRow('bar_male', 'newUsers') ?></td>
    <td><?= $fpRow('bar_male', 'stopped') ?></td>
    <td><?= $fpRow('bar_male', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>11</td>
    <td>Female condoms/ preservatifs feminins/td>
    <td><?= $fpRow('bar_female', 'newAcceptors') ?></td>
    <td><?= $fpRow('bar_female', 'ppfp') ?></td>
    <td><?= $fpRow('bar_female', 'newUsers') ?></td>
    <td><?= $fpRow('bar_female', 'stopped') ?></td>
    <td><?= $fpRow('bar_female', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>12</td>
    <td>Cycle beads/ MJF (Collier)</td>
    <td><?= $fpRow('col', 'newAcceptors') ?></td>
    <td><?= $fpRow('col', 'ppfp') ?></td>
    <td><?= $fpRow('col', 'newUsers') ?></td>
    <td><?= $fpRow('col', 'stopped') ?></td>
    <td><?= $fpRow('col', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>13</td>
    <td>Lactational amenorrhea (LAM)/ MAMA</td>
    <td><?= $fpRow('mama', 'newAcceptors') ?></td>
    <td><?= $fpRow('mama', 'ppfp') ?></td>
    <td><?= $fpRow('mama', 'newUsers') ?></td>
    <td><?= $fpRow('mama', 'stopped') ?></td>
    <td><?= $fpRow('mama', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td>14</td>
    <td>Auto-observation</td>
    <td><?= $fpRow('mao', 'newAcceptors') ?></td>
    <td><?= $fpRow('mao', 'ppfp') ?></td>
    <td><?= $fpRow('mao', 'newUsers') ?></td>
    <td><?= $fpRow('mao', 'stopped') ?></td>
    <td><?= $fpRow('mao', 'activeEnd') ?></td>
  </tr>
  <tr>
    <td colspan="3"></td>
  </tr>
  <tr>
    <td>B</td>
    <td>Summary by age</td>
    <td>15 - 19 yrs</td>
    <td>20 - 24 yrs</td>
    <td>25 yrs and above</td>
  </tr>
  <tr>
    <td></td>
    <td>New acceptors in the program by age group (All methods)/ Nouveaux (elles) acceptant (es) dans le programme</td>
    <td><?= hmis_v($fp['ages']['15-19'] ?? 0) ?></td>
    <td><?= hmis_v($fp['ages']['20-24'] ?? 0) ?></td>
    <td><?= hmis_v($fp['ages']['25+'] ?? 0) ?></td>
  </tr>
</table>