<?php
// diabetes-table.php
session_start();
include '../link.php';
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

	<tr style="font-size: medium;">
		<?php for ($m = 0; $m <= 36; $m++): ?>
			<td>
				<?php
				$entries = $finalMonthlyTTT[$m]['value_1'] ?? [];
				echo htmlspecialchars(implode(', ', array_unique($entries)));
				?>
			</td>
		<?php endfor; ?>

</table>