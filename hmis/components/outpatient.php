<?php
// medisoft/hmis/components/outpatient.php
// Section II: Outpatient Consultations (NC/AC) rendered server-side.

$month = $_POST['period'] ?? ($_GET['month'] ?? null);

$nc = ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0, 'total' => 0];
$ac = ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0, 'total' => 0];

$periodLabel = '';
if (!empty($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
	try {
		$dt = new DateTime($month . '-01');
		$periodLabel = $dt->format('F Y');
	} catch (Throwable $e) {
		$periodLabel = $month;
	}
}

try {
	require_once __DIR__ . '/../../controllers/hmis/OutpatientController.php';
	$ctrl = new OutpatientController();
	$data = $ctrl->get($month);

	$ncData = $data['outpatient']['new_cases'] ?? null;
	$acData = $data['outpatient']['old_cases'] ?? null;

	if (is_array($ncData)) {
		$nc = array_merge($nc, [
			'u5_m' => (int)($ncData['u5_m'] ?? 0),
			'u5_f' => (int)($ncData['u5_f'] ?? 0),
			'o5_m' => (int)($ncData['o5_m'] ?? 0),
			'o5_f' => (int)($ncData['o5_f'] ?? 0),
			'total' => (int)($ncData['total'] ?? 0),
		]);
	}

	if (is_array($acData)) {
		$ac = array_merge($ac, [
			'u5_m' => (int)($acData['u5_m'] ?? 0),
			'u5_f' => (int)($acData['u5_f'] ?? 0),
			'o5_m' => (int)($acData['o5_m'] ?? 0),
			'o5_f' => (int)($acData['o5_f'] ?? 0),
			'total' => (int)($acData['total'] ?? 0),
		]);
	}
} catch (Throwable $e) {
	// Keep zeros to avoid breaking report rendering.
}

function h($v) {
	return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>

<table class="hmis-outpatient">
	<thead>
		<tr class="header-row">
			<th colspan="5">
				II. Outpatient Consultations / Consultations Externes
				<?php if (!empty($periodLabel)): ?>
					<span style="font-weight: normal;">— Period: <?= h($periodLabel) ?></span>
				<?php endif; ?>
			</th>
		</tr>
		<tr>
			<td align='center' colspan="5"> A) Outpatient Morbidity summary table/ Tableau synthétique : Consultations externes </td>
			<td rowspan="5" width="45"></td>
			<td align='center'> B) Health insurance status of new cases/ Assurance maladies pour nouveaux cas </td>
			<td align='center' width="110">Total</td>
		</tr>

		<tr>
			<th rowspan="2" style="width: 40%;">Outpatient visits / Consultations Externes</th>
			<th colspan="2" style="width: 30%;">&lt; 5 years</th>
			<th colspan="2" style="width: 30%;">5 years and above</th>
			<td align='center' rowspan="4"> Insured (Mutuelle or other insurance members)/ Assurés (Mutuelle ou autres assurances) </td>
			<td align='center' rowspan="4"></td>
		</tr>
		<tr>
			<th style="width: 15%;">M</th>
			<th style="width: 15%;">F</th>
			<th style="width: 15%;">M</th>
			<th style="width: 15%;">F</th>
		</tr>
	</thead>

	<tbody>
		<tr>
			<td>New cases (NC) / Nouveaux cas</td>
			<td align="right"><?= h($nc['u5_m']) ?></td>
			<td align="right"><?= h($nc['u5_f']) ?></td>
			<td align="right"><?= h($nc['o5_m']) ?></td>
			<td align="right"><?= h($nc['o5_f']) ?></td>
		</tr>

		<tr>
			<td>Old cases (AC) / Anciens cas</td>
			<td align="right"><?= h($ac['u5_m']) ?></td>
			<td align="right"><?= h($ac['u5_f']) ?></td>
			<td align="right"><?= h($ac['o5_m']) ?></td>
			<td align="right"><?= h($ac['o5_f']) ?></td>
		</tr>

		<tr>
			<td colspan="5" style="background:#fafafa;">
				<strong>Summary:</strong>
				NC Total = <?= h($nc['total']) ?> &nbsp; | &nbsp;
				AC Total = <?= h($ac['total']) ?>
			</td>
		</tr>
	</tbody>
</table>

<div style="display: flex; gap: 20px;">
	<table style="flex: 1;">
		<tr>
			<td>C) Referrals/ Transferts</td>
			<td>Total</td>
		</tr>
		<tr>
			<td>1. Referred to other levels/ Référés aux autres niveaux</td>
			<td></td>
		</tr>
		<tr>
			<td>2. Counter referrals received/ Contres référés reçues</td>
			<td></td>
		</tr>
	</table>
	<table style="flex: 1;">
		<tr>
			<td>D) Origin of outpatients/ Origine du Malade</td>
			<td>Total</td>
		</tr>
		<tr>
			<td>1. New cases from the catchment area (zone)/ Nouveau cas de la zone de rayonnement (zone)</td>
			<td></td>
		</tr>
		<tr>
			<td>2. New cases (hors zone)/ Nouveau cas (hors zone)</td>
			<td></td>
		</tr>
	</table>
</div>