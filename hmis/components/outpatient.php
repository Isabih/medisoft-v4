<?php
// 25 Nov 2026: B (insured new cases), C1 (referrals) and D (zone / hors zone) are filled from
// app/models/hmis/HmisFormModel.php::outpatient(); C2 counter-referrals have no record in Medisoft.
require_once __DIR__ . '/_hmis_counts.php';
// Pull selected period from the manager form (POST) or allow direct ?month=YYYY-MM usage (GET)
$month = $_POST['period'] ?? ($_GET['month'] ?? null);

// Default safe values
$nc = ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0];
$ac = ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0];

try {
	require_once __DIR__ . '/../../app/models/hmis/HmisModel.php';
	$model = new HmisModel();

	// These are the public methods your OutpatientController is calling
	if (method_exists($model, 'getOutpatientNcAgeSexBreakdown')) {
		$nc = $model->getOutpatientNcAgeSexBreakdown($month);
	}

	// Old cases (AC) method name may vary depending on what you created
	if (method_exists($model, 'getOutpatientAcAgeSexBreakdown')) {
		$ac = $model->getOutpatientAcAgeSexBreakdown($month);
	} elseif (method_exists($model, 'getOutpatientOldAgeSexBreakdown')) {
		$ac = $model->getOutpatientOldAgeSexBreakdown($month);
	}
} catch (Throwable $e) {
	// Keep zeros if anything fails (report must still render)
}

function n($v): int
{
	return is_numeric($v) ? (int)$v : 0;
}
?>

<!-- Section II: Outpatient Consultations -->
<table>
	<tr class="header-row">
		<th colspan="8">II. Outpatient Consultations / Consultations Externes</th>
	</tr>
	<tr>
		<td align='center' colspan="5"> A) Outpatient Morbidity summary table/ Tableau synthétique : Consultations externes </td>
		<td rowspan="5" width="45"></td>
		<td align='center'> B) Health insurance status of new cases/ Assurance maladies pour nouveaux cas </td>
		<td align='center' width="110">Total</td>
	</tr>
	<tr>
		<td align='center' rowspan="2">Outpatient visits/ Consultations Externes</td>
		<td align='center' colspan="2" width="110">&lt;5 yr</td>
		<td align='center' colspan="2">5 year and above</td>
		<td align='center' rowspan="4"> Insured (Mutuelle or other insurance members)/ Assurés (Mutuelle ou autres assurances) </td>
		<td align='center' rowspan="4"><?= hmis_v(hmis_section('outpatient')['insured'] ?? 0) ?></td>
	</tr>
	<tr>
		<td align='center'>M</td>
		<td align='center'>F</td>
		<td align='center'>M</td>
		<td align='center'>F</td>
	</tr>

	<!-- NEW CASES (NC) — indicator 2 -->
	<tr>
		<td align='center'>New cases (NC)/ Nouveaux cas</td>
		<td align="center"><?php echo n($nc['u5_m'] ?? 0); ?></td>
		<td align="center"><?php echo n($nc['u5_f'] ?? 0); ?></td>
		<td align="center"><?php echo n($nc['o5_m'] ?? 0); ?></td>
		<td align="center"><?php echo n($nc['o5_f'] ?? 0); ?></td>
	</tr>

	<!-- OLD CASES (AC) — indicator 3 -->
	<tr>
		<td align='center'>Old cases/ Anciens cas</td>
		<td align="center"><?php echo n($ac['u5_m'] ?? 0); ?></td>
		<td align="center"><?php echo n($ac['u5_f'] ?? 0); ?></td>
		<td align="center"><?php echo n($ac['o5_m'] ?? 0); ?></td>
		<td align="center"><?php echo n($ac['o5_f'] ?? 0); ?></td>
	</tr>
</table>

<div style="display: flex; gap: 20px;">
	<table style="flex: 1;">
		<tr>
			<td>C) Referrals/ Transferts</td>
			<td>Total</td>
		</tr>
		<tr>
			<td>1. Referred to other levels/ Référés aux autres niveaux</td>
			<td><?= hmis_v(hmis_section('outpatient')['referred'] ?? 0) ?></td>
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
			<td><?= hmis_v(hmis_section('outpatient')['zone'] ?? 0) ?></td>
		</tr>
		<tr>
			<td>2. New cases (hors zone)/ Nouveau cas (hors zone)</td>
			<td><?= hmis_v(hmis_section('outpatient')['hors_zone'] ?? 0) ?></td>
		</tr>
	</table>
</div>
