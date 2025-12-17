<?php
$nc = $data['outpatient']['new_cases'] ?? [];
$ac = $data['outpatient']['old_cases'] ?? [];

$val = function ($arr, $key) {
    return htmlspecialchars((string)($arr[$key] ?? 0), ENT_QUOTES, 'UTF-8');
};
?>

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
		<td align='center' rowspan="4"></td>
	</tr>
	<tr>
		<td align='center'>M</td>
		<td align='center'>F</td>
		<td align='center'>M</td>
		<td align='center'>F</td>
	</tr>

	<tr>
		<td align='center'>New cases (NC)/ Nouveaux cas</td>
		<td align='center'><?= $val($nc, 'u5_m') ?></td>
		<td align='center'><?= $val($nc, 'u5_f') ?></td>
		<td align='center'><?= $val($nc, 'o5_m') ?></td>
		<td align='center'><?= $val($nc, 'o5_f') ?></td>
	</tr>

	<tr>
		<td align='center'>Old cases/ Anciens cas</td>
		<td align='center'><?= $val($ac, 'u5_m') ?></td>
		<td align='center'><?= $val($ac, 'u5_f') ?></td>
		<td align='center'><?= $val($ac, 'o5_m') ?></td>
		<td align='center'><?= $val($ac, 'o5_f') ?></td>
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