<?php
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
            AND m19.value = 3
            AND m19.mois BETWEEN 0 AND 36
          ORDER BY m19.mois
      ");
    mysqli_stmt_bind_param($stmt, 's', $client_id);
    mysqli_stmt_execute($stmt);

    mysqli_stmt_bind_result($stmt, $mois, $value, $prodId, $ncds);

    while (mysqli_stmt_fetch($stmt)) {
        $m = (int)$mois;
        if (!isset($finalMonthlyTTT[$m]['value_3'])) {
            $finalMonthlyTTT[$m]['value_3'] = [];
        }
        if ($ncds) {
            $finalMonthlyTTT[$m]['value_3'][] = $ncds;
        }
    }
    mysqli_stmt_close($stmt);
}
?>
<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">

    <tr>
        <th colspan="37" style="text-align:center;">HEART FAILURE</th>
    </tr>
    <tr style="font-size: small;">
        <?php for ($m = 0; $m <= 36; $m++): ?>
        <td style="text-align: center; font-weight: bold;">
            <?= $m === 0 ? 'Month 0' : "Month $m" ?>
        </td>
        <?php endfor; ?>
    </tr>
    <tr style="font-size: small;">
        <?php for ($m = 0; $m <= 36; $m++): ?>
        <td>HEART FAILURE TTT</td>
        <?php endfor; ?>
    </tr>
   <tr>
		<?php
			for ($m = 0; $m <= 36; $m++) {
				$data = $monthlyPressure[$m] ?? [];

				if (
					isset($data['diagnosis_value'], $data['systolic'], $data['diastolic']) &&
					$data['diagnosis_value'] === 3 &&
					is_numeric($data['systolic']) && is_numeric($data['diastolic'])
				) {
					echo '<td>' . htmlspecialchars($data['systolic'] . '/' . $data['diastolic']) . '</td>';
				} else {
					echo '<td><span style="color:#ccc;">-</span></td>';
				}
			}
        ?>


        <td></td>	
</tr>
    <tr style="font-size: medium;">
        <?php for ($m = 0; $m <= 36; $m++): ?>
        <td>
            <?php
                if (!empty($finalMonthlyTTT[$m]['value_3'])) {
                    $uniqueNcds = array_unique($finalMonthlyTTT[$m]['value_3']);
                    echo htmlspecialchars(implode(', ', $uniqueNcds));
                } else {
                    echo '<span style="color:#ccc;">-</span>';
                }
                ?>
        </td>
        <?php endfor; ?>
    </tr>

</table>