<?php
// diabetes-table.php
session_start();
include '../link.php';

if ($client_id) {
  $finalMonthlyTTT = [];

  $stmt = mysqli_prepare($link, "
        SELECT 
          m19.mois,
          m19.value,
          CAST(m26.ttt AS UNSIGNED),
          p.ncds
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

  // Bind all four result variables!
  mysqli_stmt_bind_result($stmt, $mois, $value, $prodId, $ncds);

  while (mysqli_stmt_fetch($stmt)) {
    $m = (int)$mois;
    if (!isset($finalMonthlyTTT[$m]['value_2'])) {
      $finalMonthlyTTT[$m]['value_2'] = [];
    }
    if ($ncds) {
      $finalMonthlyTTT[$m]['value_2'][] = $ncds;
    }
  }
  mysqli_stmt_close($stmt);
}
?>

<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
  <tr>
    <th colspan="37" style="text-align:center;">DIABETES</th>
  </tr>
  <tr style="font-size: small;">
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php if ($m === 0): ?>
        <td style="text-align: center; font-weight: bold; background-color: #e0e0e0;">Month 0</td>
      <?php elseif ($m % 12 === 0): ?>
        <td colspan="5" style="text-align: center; font-weight: bold; background-color: #f0f0f0;">
          Month <?= $m ?>
        </td>
      <?php elseif ($m % 6 === 0): ?>
        <td colspan="3" style="text-align: center; font-weight: bold; background-color: #f0f0f0;">
          Month <?= $m ?>
        </td>
      <?php elseif ($m % 3 === 0): ?>
        <td colspan="2" style="text-align: center; font-weight: bold; background-color: #f0f0f0;">
          Month <?= $m ?>
        </td>
      <?php else: ?>
        <td style="text-align: center; font-weight: bold;">
          Month <?= $m ?>
        </td>
      <?php endif; ?>
    <?php endfor; ?>
  </tr>

  <tr style="font-size: small;">
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php if ($m === 0): ?>
        <td>BG <br>/ TTT</td>
      <?php elseif ($m % 12 === 0): ?>
        <td>BG <br>/ TTT</td>
        <td>HbA1C</td>
        <td>Creatinine</td>
        <td>Proteinurie</td>
        <td>Fond d'Oeil </td>
      <?php elseif ($m % 6 === 0): ?>
        <td>HbA1C</td>
        <td>BG <br>/ TTT</td>
        <td>Proteinurie</td>
      <?php elseif ($m % 3 === 0): ?>
        <td>HbA1C</td>
        <td>BG <br>/ TTT</td>
      <?php else: ?>
        <td>BG <br>/ TTT</td>
      <?php endif; ?>
    <?php endfor; ?>
  </tr>

  <tr>
  <tr>
    <?php
    for ($m = 0; $m <= 36; $m++) {
      $data = $monthlyPressure[$m] ?? [];
      if ($m === 0) {
        if (
          isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
          $data['diagnosis_value'] === 2 &&
          is_numeric($data['systolic']) && is_numeric($data['diastolic'])
        ) {
          echo '<td>' . htmlspecialchars($data['systolic'] . '/' . $data['diastolic']) . '</td>';
        } else {
          echo '<td><span style="color:#ccc;">-</span></td>';
        }
      } elseif ($m % 12 === 0) {
        if (
          isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
          $data['diagnosis_value'] === 2 &&
          is_numeric($data['systolic']) && is_numeric($data['diastolic'])
        ) {
          echo '<td>' . htmlspecialchars($data['systolic'] . '/' . $data['diastolic']) . '</td>';
        } else {
          echo '<td><span style="color:#ccc;">-</span></td>';
        }
        echo '<td>' . htmlspecialchars($data['hba1c'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($data['creatinine'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($data['proteinurie'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($data['fond_oeil'] ?? '-') . '</td>';
      } elseif ($m % 6 === 0) {
        echo '<td>' . htmlspecialchars($data['hba1c'] ?? '-') . '</td>';
        if (
          isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
          $data['diagnosis_value'] === 2 &&
          is_numeric($data['systolic']) && is_numeric($data['diastolic'])
        ) {
          echo '<td>' . htmlspecialchars($data['systolic'] . '/' . $data['diastolic']) . '</td>';
        } else {
          echo '<td><span style="color:#ccc;">-</span></td>';
        }
        echo '<td>' . htmlspecialchars($data['proteinurie'] ?? '-') . '</td>';
      } elseif ($m % 3 === 0) {
        echo '<td>' . htmlspecialchars($data['hba1c'] ?? '-') . '</td>';
        if (
          isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
          $data['diagnosis_value'] === 2 &&
          is_numeric($data['systolic']) && is_numeric($data['diastolic'])
        ) {
          echo '<td>' . htmlspecialchars($data['systolic'] . '/' . $data['diastolic']) . '</td>';
        } else {
          echo '<td><span style="color:#ccc;">-</span></td>';
        }
      } else {
        if (
          isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
          $data['diagnosis_value'] === 2 &&
          is_numeric($data['systolic']) && is_numeric($data['diastolic'])
        ) {
          echo '<td>' . htmlspecialchars($data['systolic'] . '/' . $data['diastolic']) . '</td>';
        } else {
          echo '<td><span style="color:#ccc;">-</span></td>';
        }
      }
    }
    ?>
  </tr>
  <tr style="font-size: medium;">
    <?php for ($m = 0; $m <= 36; $m++): ?>
      <?php if ($m === 0): ?>
        <td>
          <?php
          if (!empty($finalMonthlyTTT[$m]['value_2'])) {
            $uniqueNcds = array_unique($finalMonthlyTTT[$m]['value_2']);
            echo htmlspecialchars(implode(', ', $uniqueNcds));
          } else {
            echo '<span style="color:#ccc;">-</span>';
          }
          ?>
        </td>
      <?php elseif ($m % 12 === 0): ?>
        <td>
          <?php
          if (!empty($finalMonthlyTTT[$m]['value_2'])) {
            $uniqueNcds = array_unique($finalMonthlyTTT[$m]['value_2']);
            echo htmlspecialchars(implode(', ', $uniqueNcds));
          } else {
            echo '<span style="color:#ccc;">-</span>';
          }
          ?>
        </td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      <?php elseif ($m % 6 === 0): ?>
        <td>
          <?php
          if (!empty($finalMonthlyTTT[$m]['value_2'])) {
            $uniqueNcds = array_unique($finalMonthlyTTT[$m]['value_2']);
            echo htmlspecialchars(implode(', ', $uniqueNcds));
          } else {
            echo '<span style="color:#ccc;">-</span>';
          }
          ?>
        </td>
        <td></td>
        <td></td>
      <?php elseif ($m % 3 === 0): ?>
        <td>
          <?php
          if (!empty($finalMonthlyTTT[$m]['value_2'])) {
            $uniqueNcds = array_unique($finalMonthlyTTT[$m]['value_2']);
            echo htmlspecialchars(implode(', ', $uniqueNcds));
          } else {
            echo '<span style="color:#ccc;">-</span>';
          }
          ?>
        </td>
        <td></td>
      <?php else: ?>
        <td>
          <?php
          if (!empty($finalMonthlyTTT[$m]['value_2'])) {
            $uniqueNcds = array_unique($finalMonthlyTTT[$m]['value_2']);
            echo htmlspecialchars(implode(', ', $uniqueNcds));
          } else {
            echo '<span style="color:#ccc;">-</span>';
          }
          ?>
        </td>
      <?php endif; ?>

    <?php endfor; ?>
  </tr>
</table>