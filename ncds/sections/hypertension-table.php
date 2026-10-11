<?php
function renderHTATTTCell($data, $m)
{
  if (!empty($data[$m]['value_4'])) {
    $unique = array_unique($data[$m]['value_4']);
    return htmlspecialchars(implode(', ', $unique));
  }
  return '<span style="color:#ccc;">-</span>';
}

function renderHTABP($data)
{
  if (
    isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
    $data['diagnosis_value'] === 4 &&
    is_numeric($data['systolic']) && is_numeric($data['diastolic'])
  ) {
    return htmlspecialchars($data['systolic'] . '/' . $data['diastolic']);
  }
  return '<span style="color:#ccc;">-</span>';
}
?>

<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
  <tr>
    <th colspan="37" style="text-align:center;">HYPERTENSION</th>
  </tr>

  <!-- Header row -->
  <tr style="font-size: small;">
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php
      $colspan = 1;
      $label = "Month $m";
      $style = 'text-align: center; font-weight: bold;';
      $bg = '';

      if ($m === 0) {
        $bg = '#e0e0e0';
      } elseif ($m % 12 === 0) {
        $colspan = 4;
        $bg = '#f0f0f0';
      } elseif ($m % 6 === 0) {
        $colspan = 2;
        $bg = '#f0f0f0';
      }

      echo "<td colspan=\"$colspan\" style=\"$style background-color: $bg;\">$label</td>";
      ?>
    <?php endfor; ?>
  </tr>

  <!-- Sub-header (TA / TTT, Labs) -->
  <tr style="font-size: small;">
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php
      if ($m === 0) {
        echo "<td>TA / TTT</td>";
      } elseif ($m % 12 === 0) {
        echo "<td>TA / TTT</td><td>Creatinine</td><td>Proteinurie</td><td>Fond d'Oeil</td>";
      } elseif ($m % 6 === 0) {
        echo "<td>TA / TTT</td><td>Proteinurie</td>";
      } else {
        echo "<td>TA / TTT</td>";
      }
      ?>
    <?php endfor; ?>
  </tr>

  <!-- Blood pressure and lab results -->
  <tr>
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php
      $pressure    = $monthlyPressure[$m] ?? [];
      $labs        = $monthlyLabResults[$m]['hypertension'] ?? [];

      $bp          = renderHTABP($pressure);
      $creatinine  = getLabValue($labs, ['creatinine', 141]);
      $proteinurie = getLabValue($labs, ['proteinurie', 167]);
      $fondOeil    = getLabValue($labs, ["fond d oeil", "fond d'oeil", 168]);

      if ($m === 0) {
        echo "<td>$bp</td>";
      } elseif ($m % 12 === 0) {
        echo "<td>$bp</td><td>$creatinine</td><td>$proteinurie</td><td>$fondOeil</td>";
      } elseif ($m % 6 === 0) {
        echo "<td>$bp</td><td>$proteinurie</td>";
      } else {
        echo "<td>$bp</td>";
      }
      ?>
    <?php endfor; ?>
  </tr>


  <!-- Final row: TTT -->
  <tr style="font-size: medium;">
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php
      if ($m === 0) {
        echo "<td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td>";
      } elseif ($m % 12 === 0) {
        echo "<td></td><td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td><td></td><td></td>";
      } elseif ($m % 6 === 0) {
        echo "<td></td><td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td>";
      } else {
        echo "<td>" . renderHTATTTCell($finalMonthlyTTT, $m) . "</td>";
      }
      ?>
    <?php endfor; ?>
  </tr>
</table>