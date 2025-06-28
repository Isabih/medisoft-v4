<?php
// asthma-table.php
session_start();
include '../link.php';
?>
<?php
if ($client_id) {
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
			AND m19.value = 1
			AND m19.mois BETWEEN 0 AND 36
		ORDER BY m19.mois
	");
	mysqli_stmt_bind_param($stmt, 's', $client_id);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_bind_result($stmt, $mois, $value, $prodId, $ncds);

	while (mysqli_stmt_fetch($stmt)) {
		$m = (int)$mois;
		if (!isset($finalMonthlyTTT[$m]['value_1'])) {
			$finalMonthlyTTT[$m]['value_1'] = [
				'group_66_198' => [],
				'add_plus_3' => false
			];
		}
		if (in_array($prodId, [66, 198])) {
			$finalMonthlyTTT[$m]['value_1']['group_66_198'][$prodId][] = $ncds;
		} else {
			$finalMonthlyTTT[$m]['value_1']['add_plus_3'] = true;
		}
	}
	mysqli_stmt_close($stmt);
}
?>
<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
    <tr>
        <th colspan="37" style="text-align:center;">ASTHMA<?php $como = 1; ?></th>
    </tr>
    <tr style="font-size: small;">
        <?php for ($m = 0; $m <= 36; $m++): ?>
        <td style="text-align: center; font-weight: bold;">
            <?php
				$monthLabel = $m == 0 ? 'Month 0' : "Month $m";
				echo htmlspecialchars($monthLabel);
				?>
        </td>
        <?php endfor; ?>
    </tr>
    <tr style="font-size: small;">
        <?php for ($m = 0; $m <= 36; $m++): ?>
        <td>Asthma classification <br> /TTT</td>
        <?php endfor; ?>
    </tr>
    <tr style="font-size: medium;">
    <tr>
        <?php
		for ($m = 0; $m <= 36; $m++) {
			$value = $monthlyVitalsByMois[$m] ?? '';
			echo "<td>" . (!empty($value) ? htmlspecialchars($value) : '&nbsp;') . "</td>";
		}
		?>
    </tr>
	<tr>
    <?php 
    for ($m = 0; $m <= 36; $m++):
        $pressureData = $monthlyPressure[$m] ?? [];

        if (
            isset($pressureData['diagnosis_value']) && $pressureData['diagnosis_value'] == 1 &&
            !empty($pressureData['systolic']) && !empty($pressureData['diastolic'])
        ) {
            $display = htmlspecialchars($pressureData['systolic'] . '/' . $pressureData['diastolic']);
        } else {
            $display = '<span style="color:#ccc;">-</span>';
        }
    ?>
        <td><?= $display ?></td>
    <?php endfor; ?>
</tr>

    <tr style="font-size: medium;">
        <?php for ($m = 0; $m <= 36; $m++): ?>
        <td>
            <?php
				$cellText = '';

				// group_66_198 entries (prod_id => array of ncds)
				if (!empty($finalMonthlyTTT[$m]['value_1']['group_66_198'])) {
					foreach ($finalMonthlyTTT[$m]['value_1']['group_66_198'] as $prodId => $ncdsArr) {
						$uniqueNcds = array_unique($ncdsArr);
						$cellText .= implode(', ', $uniqueNcds) . ' ';
					}
				}

				// Add +3 if flagged
				if (!empty($finalMonthlyTTT[$m]['value_1']['add_plus_3'])) {
					$cellText .= '+3';
				}

				echo htmlspecialchars(trim($cellText)) ?: '<span style="color:#ccc;">-</span>';
				?>
        </td>
        <?php endfor; ?>
    </tr>

</table>