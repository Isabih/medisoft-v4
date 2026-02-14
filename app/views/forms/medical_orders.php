<center>
  <div style="background-color:#FFF; position:inherit; width:95%; height:437px; border:1px solid #000; margin-left:-5px; font-size: <?= $fontSize ?>;">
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
      -<?= htmlspecialchars($secondaryDiagnosesText) ?>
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
      "ambulance" => "Ambulance"
    ];
    ?>

    <table border="1">
      <tr style="border:2px solid #000;">
        <th colspan="2" style="width:75%">Description</th>
        <th>Quantity/Days Quantité/Jour</th>
        <th>Unit cost/ Coût unitaire</th>
        <th>Total cost/ Coût total</th>
      </tr>

      <?php foreach ($sections as $key => $label): ?>
        <?php if (!empty($billingDetails[$key])): ?>

          <?php
          $items = $billingDetails[$key];
          $rowCount = count($items);
          $sectionTotal = 0;
          $i = 0;
          ?>

          <?php foreach ($items as $item):
            $i++;
            $sectionTotal += $item['total'];
          ?>
            <tr>

              <?php if ($i === 1): ?>
                <td rowspan="<?= $rowCount + 1 ?>"
                  style="vertical-align: top;">
                  <strong><?= htmlspecialchars($label) ?></strong>
                </td>
              <?php endif; ?>

              <td><?= $i . "- " . htmlspecialchars($item['description']) ?></td>
              <td><?= $item['quantity'] ?></td>
              <td><?= number_format($item['unit_cost'], 2) ?> Frw</td>
              <td><?= number_format($item['total'], 2) ?> Frw</td>

            </tr>
          <?php endforeach; ?>

          <!-- SECTION TOTAL ROW -->
          <tr>
            <td colspan="3" style="text-align:right;">
              <strong>Total <?= htmlspecialchars($label) ?></strong>
            </td>
            <td style="border-top:2px solid #000;">
              <strong><?= number_format($sectionTotal, 2) ?> Frw</strong>
            </td>
          </tr>

        <?php endif; ?>
      <?php endforeach; ?>



      <tr>
        <td colspan="3"><strong>Total Amount (100%)</strong></td>
        <td><strong><?= number_format($billingDetails['totals']['gross_total'], 2) ?> Frw</strong></td>
      </tr>

      <tr>
        <td colspan="3">Patient Contribution</td>
        <td><?= number_format($billingDetails['totals']['ticket_moderateur'], 2) ?> Frw</td>
      </tr>

      <tr>
        <td colspan="3">RSSB Amount</td>
        <td><?= number_format($billingDetails['totals']['rssb_amount'], 2) ?> Frw</td>
      </tr>
    </table>

    <!--------------------------- END OF MEDICAL ORDERS/ORDONNANCES MÉDICALES ---------------------------- -->
  </div>
</center>