<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
	<tr>
		<th colspan="18" style="text-align:center;">DIABETE</th>
	</tr>
	<tr style="font-size: small;">
		<td>Mois 0 <br> Month 0 </td>
		<td>Mois 1 <br> Month 1 </td>
		<td>Mois 2 <br> Month 2 </td>
		<td colspan="2" style="background: #EFEFEF; text-align: center;">Mois 3 <br> Month 3 </td>
		<td>Mois 4 <br> Month 4 </td>
		<td>Mois 5 <br> Month 5 </td>
		<td colspan="3" style="background: #EFEFEF; text-align: center;">Mois 6 <br> Month 6 </td>
		<td>Mois 7 <br> Month 7 </td>
		<td>Mois 8 <br> Month 8 </td>
		<td colspan="2" style="background: #EFEFEF; text-align: center;">Mois 9 <br> Month 9 </td>
		<td>Mois 10 <br> Month 10 </td>
		<td>Mois 11 <br> Month 11 </td>
		<td colspan="5" style="text-align: center; background: #EFEFEF;">Mois 12 <br> Month 12
		</td>
	</tr>
	<tr style="font-size: small;">
		<td>BG <br> /TTT</td>
		<td>BG <br> /TTT</td>
		<td>BG <br> /TTT</td>
		<td>HbA1C</td>
		<td>BG <br> /TTT</td>
		<td>BG <br> /TTT</td>
		<td>BG <br> /TTT</td>
		<td>HbA1C</td>
		<td>TA/TRR</td>
		<td>Proteinurie</td>
		<td>BG <br> /TTT</td>
		<td>BG <br> /TTT</td>
		<td>BG/TTT</td>
		<td>BG <br> /TTT</td>
		<td>BG <br> /TTT</td>
		<td>BG <br> /TTT</td>
		<td>BG/TTT</td>
		<td>Creatinine</td>
		<td>Proteinurie</td>
		<td>Fond d'Oeil</td>
		<td>Creatinine</td>
	</tr>
	<tr style="font-size: medium;">
		<td><?= $vitals['systolic'].'/'.$vitals['diastolic'] ?? 'N/A'; ?></td>
		<td><?= $vitals['systolic'].'/'.$vitals['diastolic'] ?? 'N/A'; ?></td>
		<td><?= $vitals['systolic'].'/'.$vitals['diastolic'] ?? 'N/A'; ?></td>
		<td><?= $vitals['systolic'].'/'.$vitals['diastolic'] ?? 'N/A'; ?></td>
		<td rowspan="2"></td>
		<td><?= $vitals['systolic'].'/'.$vitals['diastolic'] ?? 'N/A'; ?></td>
		<td><?= $vitals['systolic'].'/'.$vitals['diastolic'] ?? 'N/A'; ?></td>
		<td><?= $vitals['systolic'].'/'.$vitals['diastolic'] ?? 'N/A'; ?></td>
		<td rowspan="2">&nbsp;</td>
		<td rowspan="2"></td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td rowspan="2"></td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td rowspan="2">&nbsp;</td>
		<td rowspan="2">&nbsp;</td>
		<td rowspan="2"></td>
	</tr>
	<tr style="font-size: medium;">
		<td><?= '1A' ?? 'N/A'; ?> </td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
		<td rowspan="2">&nbsp;</td>
		<td rowspan="2">&nbsp;</td>
	</tr>

</table>