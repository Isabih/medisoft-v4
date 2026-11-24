<center>
  <div style="background-color:#FFF; position:inherit; width:95%; height:<?= $divHeight ?>px; border:1px solid #000; margin-left:-5px; font-size: <?= $fontSize ?>;">
    <!-- =========================== DIAGNOSIS/DIAGNOSTIC ============================= -->
    <div style="background-color:#CCC;text-align:left;"><strong>DIAGNOSIS/DIAGNOSTIC</strong></div>

    <?php if (!empty($primaryDiagnosesText)): ?>
      <b><i>First</i></b>
      <font color="blue">-<?= htmlspecialchars($primaryDiagnosesText) ?></font>
    <?php else: ?>
      <font color="red">No diagnoses available.</font>
    <?php endif; ?>
    <?php if (!empty($secondaryDiagnosesText)): ?>
      <br>
      <b><i>Second</i></b>
      <font color="blue">-<?= htmlspecialchars($secondaryDiagnosesText) ?></font>
    <?php else: ?>
      <p>&nbsp;</p>
    <?php endif; ?>

    <!-- =========================== END OF DIAGNOSIS/DIAGNOSTIC ============================= -->

    <!--------------------------- MEDICAL ORDERS/ORDONNANCES MÉDICALES ---------------------------- -->
    <?php
    $sections = [
      "consultation" => "Consultation",
      "laboratory" => "Laboratory",
      "hospitalisation" => "Hospitalisation",
      "consumables" => "Consumables",
      "medicines" => "Medicines",
      "ambulance" => "Ambulance",
      "other" => "Other"
    ];
    ?>

    <table border="1">
      <tr style="border:2px solid #000;">
        <th colspan="2" style="width:75%">Description</th>
        <th>Quantity/Days Quantité/Jour</th>
        <th>Unit cost/ Coût unitaire</th>
        <th>Total cost/ Coût total</th>
      </tr>

      <?php renderBillingSection($billingDetails, 'consultation', 'Consultation'); ?>

      <?php renderBillingSection($billingDetails, 'laboratory', 'Laboratory tests / Examens de laboratoire'); ?>

      <?php renderBillingSection($billingDetails, 'hospitalisation', 'Hospitalization / Hospitalisation '); ?>

      <?php renderBillingSection($billingDetails, 'consumables', 'Medical procedures & consumables/Actes & consommables médicaux'); ?>

      <?php renderBillingSection($billingDetails, 'medicines', 'Medicines/Médicaments (Form/Forme & dosage)'); ?>

      <?php renderBillingSection($billingDetails, 'ambulance', 'Ambulance'); ?>

      <?php renderBillingSection($billingDetails, 'other', 'Other/Autre (to specify/à spécifier)'); ?>

      <tr>
        <td colspan="2" style="border:2px solid #000; width:45%"><strong>Total Amount (100%)</strong></td>
        <td style="border:2px solid #000;"><strong><?= number_format($tot_frw, 2) ?> Frw</strong></td>
        <td colspan="2" rowspan="3" style="vertical-align: middle; text-align: center"><b> Date: </b><font size = 1><?= date('Y-m-d', strtotime($date)) ?> </font></td>
      </tr>

      <tr>
        <td colspan="2" style="border:2px solid #000;">Patient Contribution<?= !empty($musaBilling['percentage_mode']) ? ' (' . (int) $musaBilling['patient_share'] . '%)' : '' ?></td>
        <td style="border:2px solid #000;"><?= number_format($tm_frw, 2) ?> Frw</td>
      </tr>

      <tr>
        <td colspan="2" style="border:2px solid #000;">RSSB Amount</td>
        <td style="border:2px solid #000;"><?= number_format($balance, 2) ?> Frw</td>
      </tr>
    </table>
    <?php
      include 'footer.php';
    ?>
    <!--------------------------- END OF MEDICAL ORDERS/ORDONNANCES MÉDICALES ---------------------------- -->
  </div>
</center>

<?php
function renderBillingSection($billingDetails, $key, $label)
{
  $items = $billingDetails[$key] ?? [];
  $rowCount = count($items);

  // If no items, we still want one row for total
  $rowspan = ($rowCount > 0) ? $rowCount + 1 : 1;

  $sectionTotal = 0;
  $i = 0;

  if ($rowCount > 0) {

    foreach ($items as $item) {
      $i++;
      $sectionTotal += $item['total'];

      echo "<tr>";

      if ($i === 1) {
        echo '<td rowspan="' . $rowspan . '" style="vertical-align: top; width:25%;">';
        if ($key === 'hospitalisation') {
          echo '<strong>' . htmlspecialchars($label) . '</strong> <br>  ' ;

          echo 'From/Du ';
          if (!empty($item['entry_date'])) {
            echo ':<b><u>&nbsp;' . $item['entry_date'] . '</u></b>';
          } else {
            echo ': ...................';
          }
          echo '<br> To/Au &nbsp;&nbsp;&nbsp;&nbsp;';

          if (!empty($item['exit_date'])) {
            echo ':<b><u>&nbsp;' . $item['exit_date'] . '</u></b>';
          } else {
            echo ': ...................';
          }
        }elseif ($key === 'ambulance') {
          echo '<strong>' . htmlspecialchars($label) . '</strong> <br>  ' ;
          if (!empty($item['ambulance_date'])) {
            echo ':<b><u>&nbsp;' . $item['ambulance_date'] . '</u></b>';
          } else {
            echo 'Date: ...................';
          }
        }else {
          echo '<strong>' . htmlspecialchars($label) . '</strong>';
          
        }
        echo '</td>';
      }

      echo '<td><b>' . $i . '- ' . htmlspecialchars($item['description']) . '</b>';
      if (!empty($item['lab_result'])) echo '&nbsp;<b>(' . $item['lab_result'] .' )</b>';
      /* 24 Nov 2026: posology in brackets, then the treatment duration in red, e.g. "(1-0-1 · twice a day) 5 days" */
      $hz_pos = trim((string) ($item['posologie'] ?? ''));
      $hz_dur = trim((string) ($item['duration'] ?? ''));
      if ($hz_pos !== '') echo '&nbsp;<b>(' . htmlspecialchars($hz_pos) . ')</b>';
      if ($hz_dur !== '') echo '&nbsp;<b style="color:#d00000;">' . htmlspecialchars($hz_dur) . '</b>';
      echo '</td>';
      echo '<td><b>' . $item['quantity'] . '</b></td>';
      echo '<td><b>' . number_format($item['unit_cost'], 2) . ' Frw</b></td>';
      echo '<td><b>' . number_format($item['total'], 2) . ' Frw</b></td>';
      echo "</tr>";
    }
  } else {

    // No items → still show label and empty row
    echo '<tr>
      <td rowspan="1" style="vertical-align: top;">
        <strong>' . htmlspecialchars($label) . '</strong>
      </td>
      <td><b>-</b></td>
      <td><b>0</b></td>
      <td><b>0.00 Frw</b></td>
      <td><b>0.00 Frw</b></td>
    </tr>';
  }

  // Subtotal row (always shown)
  echo '<tr>';
      if ($i === 0) {
        echo '<td rowspan="1" style="vertical-align: top;"> &nbsp;</td>';
      }
  echo '<td colspan="3" style="text-align:right;">
    <strong>- </strong>
    </td>
    <td style="border-top:2px solid #000;">
      <strong>' . number_format($sectionTotal, 2) . ' Frw</strong>
    </td>
  </tr>';
}
?>