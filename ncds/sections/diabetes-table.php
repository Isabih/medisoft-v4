<?php
// diabetes-table.php
session_start();
include '../link.php';

function renderTTTCell($data, $m) {
    if (!empty($data[$m]['value_2'])) {
        $unique = array_unique($data[$m]['value_2']);
        return htmlspecialchars(implode(', ', $unique));
    }
    return '<span style="color:#ccc;">-</span>';
}

function renderBP($data) {
    if (
        isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
        $data['diagnosis_value'] === 2 &&
        is_numeric($data['systolic']) && is_numeric($data['diastolic'])
    ) {
        return htmlspecialchars($data['systolic'] . '/' . $data['diastolic']);
    }
    return '<span style="color:#ccc;">-</span>';
}

$finalMonthlyTTT = [];

if (!empty($client_id)) {
    $stmt = mysqli_prepare($link, "
        SELECT m19.mois, m19.value, CAST(m26.ttt AS UNSIGNED), p.ncds
        FROM ncds m19
        LEFT JOIN ncds m26 ON m19.client_id = m26.client_id AND m26.vitael_id = 26
        LEFT JOIN products p ON CAST(m26.ttt AS UNSIGNED) = p.prod_id
        WHERE m19.client_id = ?
          AND m19.vitael_id = 19
          AND m19.value = 2
          AND m19.mois BETWEEN 0 AND 36
        ORDER BY m19.mois
    ");
    mysqli_stmt_bind_param($stmt, 's', $client_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $mois, $value, $prodId, $ncds);

    while (mysqli_stmt_fetch($stmt)) {
        $m = (int)$mois;
        if ($ncds) {
            $finalMonthlyTTT[$m]['value_2'][] = $ncds;
        }
    }
    mysqli_stmt_close($stmt);
}
?>

<?php
// ✅ Helper function to safely get lab values by exam name or ID
function getLabValue(array $labs, array $keys): string {
    foreach ($keys as $key) {
        if (isset($labs[$key])) {
            error_log("🧪 Found lab result for key '$key': " . print_r($labs[$key], true));
            return htmlspecialchars($labs[$key]);
        } else {
            error_log("❌ Missing lab result for key '$key'");
        }
    }
    error_log("⚠️ No matching lab keys found. Returning '-'");
    return '-';
}
?>



<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
  <tr><th colspan="37" style="text-align:center;">DIABETES</th></tr>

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
            $colspan = 5; $bg = '#f0f0f0';
        } elseif ($m % 6 === 0) {
            $colspan = 3; $bg = '#f0f0f0';
        } elseif ($m % 3 === 0) {
            $colspan = 2; $bg = '#f0f0f0';
        }

        echo "<td colspan=\"$colspan\" style=\"$style background-color: $bg;\">$label</td>";
      ?>
    <?php endfor; ?>
  </tr>

  <!-- Sub-header (BG / TTT, HbA1C, etc.) -->
  <tr style="font-size: small;">
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php
        if ($m === 0) {
            echo "<td>BG <br>/ TTT</td>";
        } elseif ($m % 12 === 0) {
            echo "<td>BG <br>/ TTT</td><td>HbA1C</td><td>Creatinine</td><td>Proteinurie</td><td>Fond d'Oeil</td>";
        } elseif ($m % 6 === 0) {
            echo "<td>HbA1C</td><td>BG <br>/ TTT</td><td>Proteinurie</td>";
        } elseif ($m % 3 === 0) {
            echo "<td>HbA1C</td><td>BG <br>/ TTT</td>";
        } else {
            echo "<td>BG <br>/ TTT</td>";
        }
      ?>
    <?php endfor; ?>
  </tr>

  <!-- Blood pressure and lab results -->
  <tr>
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php
        $pressure = $monthlyPressure[$m] ?? [];

        // ✅ Get lab results specifically for 'diabetes' diagnosis
        $allLabs = $monthlyLabResults[$m] ?? [];
        $labs = isset($allLabs['diabetes']) && is_array($allLabs['diabetes'])
            ? $allLabs['diabetes']
            : $allLabs;
        //      if ($m === 3) {
        //     echo '<pre style="background:#ffe;">';
        //     echo "🧪 DEBUG Month 3, monthlyLabResults[3]:\n";
        //     var_dump($monthlyLabResults[3]);
        //     echo "🧪 Labs in use for Month 3:\n";
        //     var_dump($labs);
        //     echo '</pre>';
        // }

        $hba1c       = getLabValue($labs, ['hemoglobin', 151]);
        // $hba1c       = getLabValue($labs, ['HBA1C', 169, 'hba1c']);
        $creatinine  = getLabValue($labs, ['creatinine', 141]);
        $proteinurie = getLabValue($labs, ['proteinuries', 167]);
        $fondOeil    = getLabValue($labs, ["fond d oeil", 168]);

        $bp = renderBP($pressure);

        if ($m === 0) {
            echo "<td>$bp</td>";
        } elseif ($m % 12 === 0) {
            echo "<td>$bp</td><td>$hba1c</td><td>$creatinine</td><td>$proteinurie</td><td>$fondOeil</td>";
        } elseif ($m % 6 === 0) {
            echo "<td>$hba1c</td><td>$bp</td><td>$proteinurie</td>";
        } elseif ($m % 3 === 0) {
            echo "<td>$hba1c</td><td>$bp</td>";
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
            echo "<td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td>";
        } elseif ($m % 12 === 0) {
            echo "<td></td><td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td><td></td><td></td><td></td>";
        } elseif ($m % 6 === 0) {
            echo "<td></td><td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td><td></td>";
        } elseif ($m % 3 === 0) {
            echo "<td></td><td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td>";
        } else {
            echo "<td>" . renderTTTCell($finalMonthlyTTT, $m) . "</td>";
        }
      ?>
    <?php endfor; ?>
  </tr>
</table>

