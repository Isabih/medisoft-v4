<?php
include(__DIR__ . '/link.php');
$code = $_REQUEST['codec']; ?>
<table width="98%" border="1" style="font-size:15px; border-collapse: collapse;" bgcolor="#FFFFFF" cellspacing="0"
	cellpadding="0">
	<tr bgcolor="#CCCCCC">
		<td>BENEFICARY</td>
		<td>CODE</td>
		<td>INSURANCE CODE </td>
		<td colspan="">&nbsp;</td>
		<?php

		$i = 0;
		$defper = "SELECT p.patient_id, p.beneficiary, p.insurance_code
		FROM patients p
		INNER JOIN upid_patients u ON p.patient_id = u.patient_id
		WHERE p.insurance_code LIKE '%$code%'
		GROUP BY p.patient_id, p.beneficiary, p.insurance_code
		ORDER BY p.patient_id DESC
		LIMIT 20 ";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			$id = $defrowper['patient_id'];
			$insuranceCode = $defrowper['insurance_code'];

			$i++;
			if ($i % 2 == 0)
				echo '<tr bgcolor="#D9FFD9">';
			else
				echo '<tr>';
			echo '<td>' . $defrowper['beneficiary'] . '</td>';
			echo '<td>' . $id . '</td>';
			echo '<td>' . $defrowper['insurance_code'] . '</td>';
			echo '<td>';
			echo '<a href="app/controllers/ExistingFamilleController.php?client_id=' . $id . '&service=1&date=' . date('Y-m-d') . '">';
			echo '<span class="btn bg-success text-white m-1 px-2 py-1 rounded">Ok</span>';
			echo '</a>';
			echo '</td>';

			echo '</tr>';
		}
		?>
</table>