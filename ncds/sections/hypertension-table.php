<?php
// diabetes-table.php
session_start();
include '../link.php';
?>
<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
							<tr>
								<th colspan="18" style="text-align:center;">HYPERTANSION</th>
							</tr>
							<tr style="font-size: small;">
								<!-- <td>Mois 0 <br> Month 0 </td> -->
								<td>Mois 1 <br> Month 1 </td>
								<td>Mois 2 <br> Month 2 </td>
								<td>Mois 3 <br> Month 3 </td>
								<td>Mois 4 <br> Month 4 </td>
								<td>Mois 5 <br> Month 5 </td>
								<td colspan="2" style="background: #EFEFEF;">Mois 6 <br> Month 6 </td>
								<td>Mois 7 <br> Month 7 </td>
								<td>Mois 8 <br> Month 8 </td>
								<td>Mois 9 <br> Month 9 </td>
								<td>Mois 10 <br> Month 10 </td>
								<td>Mois 11 <br> Month 11 </td>
								<td colspan="4" style="text-align: center; background: #EFEFEF;">Mois 12 <br> Month 12
								</td>
							</tr>
							<tr style="font-size: small;">
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA/TTT</td>
								<td>Proteinurie</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA <br> /TTT</td>
								<td>TA/TTT</td>
								<td>Creatinine</td>
								<td>Proteinurie</td>
								<td>Fond d'Oeil</td>
							</tr>
							<tr style="font-size: medium;">
								<!-- <td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td> -->
								<?php for ($m = 1; $m <= 6; $m++): ?>
									<td>
										<?php
											$sys = $monthlyPressure[$m]['Systolic'] ?? null;
											$dia = $monthlyPressure[$m]['Diastolic'] ?? null;
											$hasSpecialTight3 = isset($monthlyPressure[$m]['Special Tight 4']);

											if ($hasSpecialTight3 && ($sys || $dia)) {
												echo ($sys ?? '?') . '/' . ($dia ?? '?');
											} else {
												echo '&nbsp;';
											}
										?>
									</td>
								<?php endfor; ?>




								<td rowspan="2"></td>
								<?php for ($m = 7; $m <= 12; $m++): ?>
									<td>
										<?php
										$sys = $monthlyPressure[$m]['Systolic'] ?? null;
										$dia = $monthlyPressure[$m]['Diastolic'] ?? null;

										if ($sys || $dia) {
											echo ($sys ?? '?') . '/' . ($dia ?? '?');
										} else {
											echo '&nbsp;';
										}
										?>
									</td>
								<?php endfor; ?>
								<td rowspan="2">&nbsp;</td>
								<td rowspan="2">&nbsp;</td>
								<td rowspan="2"></td>
							</tr>
							<tr style="font-size: medium;">
								  <?php for ($m = 1; $m <= 12; $m++): ?>
										<td>

											<?= !empty($finalMonthlyTTT[$m]['value_4']) ? htmlspecialchars(implode(', ', array_unique($finalMonthlyTTT[$m]['value_4']))) : ''; ?>

										</td>
								  <?php endfor; ?>
							</tr>

						</table>