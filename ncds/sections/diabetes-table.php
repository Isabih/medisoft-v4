<?php
// diabetes-table.php
session_start();
include '../link.php';

$client_id = $_GET['client_id'] ?? '';
// Prepare an array for calendar-month BG values (1 = Jan, …, 12 = Dec)
$bgByMonth = array_fill(1, 12, '');
if ($client_id) {
  $stmt = mysqli_prepare($link, "
        SELECT `date`, `value` FROM ncds WHERE client_id = ?  AND vitael_id = 13  ORDER BY `date` ASC ");
  mysqli_stmt_bind_param($stmt, 's', $client_id);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_bind_result($stmt, $dDate, $dValue);
  while (mysqli_stmt_fetch($stmt)) {
    $m = (int)date('n', strtotime($dDate));  // month 1–12
    $bgByMonth[$m] = $dValue;                // keep latest per month
  }
  mysqli_stmt_close($stmt);
}
?>
<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
    <tr>
        <th colspan="18" style="text-align:center;">DIABETE</th>
    </tr>
    <tr style="font-size: small;">
        <td>Mois 0 <br> Month 0 </td>
        <td>Mois 1 <br> Month 1 </td>
        <td>Mois 2 <br> Month 2 </td>
        <td colspan="2" style="background: #EFEFEF; text-align: center;">Mois 3 <br> Month 3 </td>
        <td>Mois 4 <br> Month 4 </td>
        <td>Mois 5 <br> Month 5 </td>
        <td colspan="3" style="background: #EFEFEF; text-align: center;">Mois 6 <br> Month 6 </td>
        <td>Mois 7 <br> Month 7 </td>
        <td>Mois 8 <br> Month 8 </td>
        <td colspan="2" style="background: #EFEFEF; text-align: center;">Mois 9 <br> Month 9 </td>
        <td>Mois 10 <br> Month 10 </td>
        <td>Mois 11 <br> Month 11 </td>
        <td colspan="5" style="text-align: center; background: #EFEFEF;">Mois 12 <br> Month 12</td>
    </tr>
    <tr style="font-size: small;">
        <td>BG <br> /TTT</td>
        <td>BG <br> /TTT</td>
        <td>BG <br> /TTT</td>
        <td>HbA1C</td>
        <td>BG <br> /TTT</td>
        <td>BG <br> /TTT</td>
        <td>BG <br> /TTT</td>
        <td>HbA1C</td>
        <td>TA/TRR</td>
        <td>Proteinurie</td>
        <td>BG <br> /TTT</td>
        <td>BG <br> /TTT</td>
        <td>HbA1C</td>
        <td>BG <br> /TTT</td>
        <td>BG <br> /TTT</td>
        <td>BG <br> /TTT</td>
        <td>BG/TTT</td>
        <td>Creatinine</td>
        <td>Proteinurie</td>
        <td>Fond d'Oeil</td>
        <td>Creatinine</td>
    </tr>
    <tr style="font-size: medium;">
        <!-- Only BG columns populated; others left empty -->
        <td><?= htmlspecialchars($bgByMonth[1]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[2]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[3]) ?></td>
        <!-- <td></td> -->
        <td rowspan="2">
            <?php
      echo isset($labResults[17][3])
        ? htmlspecialchars($labResults[17][3])
        : 'No Result';
      ?>
        </td>


        <td><?= htmlspecialchars($bgByMonth[4]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[5]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[6]) ?></td>
        <td rowspan="2">
            <?php
      echo isset($labResults[17][6])
        ? htmlspecialchars($labResults[17][6])
        : 'No Result';
      ?>
        </td>
        <td></td>
        <td></td>
        <td><?= htmlspecialchars($bgByMonth[7]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[8]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[9]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[9]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[10]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[11]) ?></td>
        <td><?= htmlspecialchars($bgByMonth[12]) ?></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
    </tr>
    <tr style="font-size: medium;">
        <?php for ($m = 1; $m <= 12; $m++): ?>
        <td>
            <?= !empty($monthlyTTT[$m]['value_2']) ? htmlspecialchars(implode(', ', $monthlyTTT[$m]['value_2'])) : ''; ?>
        </td>
        <?php endfor; ?>







    </tr>
</table>