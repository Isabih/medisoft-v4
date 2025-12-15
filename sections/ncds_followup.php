<!-- <div id="historyPopup" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 80%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);"> -->
<div id="ncds_followup" class="modal"
<<<<<<< HEAD
	style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

	<div class="modal-content"
		style="background-color: #fff; margin: 1% auto; padding: 5px; border: 1px solid #888; width: 93%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
		<div class="modal-content">
			<div class="modal-header">
				<div class="p-1 bd-highlight">
					<b>CODE</b>:&nbsp;<font color="salmon" size=+1><?= $data['client_id']; ?></font>
				</div>
				<div class="p-1 bd-highlight">
					<b>UPID</b>:&nbsp;<font color="black" size=+1><?= $data['upid']; ?></font>
				</div>
				<div class="p-1 bd-highlight">
					&nbsp;<b>NAME</b>&nbsp;:&nbsp;<?= strtoupper($name); ?>
				</div>

				<div class="p-1 bd-highlight">
					&nbsp;<b>AGE</b>&nbsp;:&nbsp;
					<font color=salmon size=+1>
						<?php
=======
    style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

    <div class="modal-content"
        style="background-color: #fff; margin: 1% auto; padding: 5px; border: 1px solid #888; width: 93%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <div class="modal-content">
            <div class="modal-header">
                <div class="p-1 bd-highlight">
                    <b>CODE</b>:&nbsp;<font color="salmon" size=+1><?= $data['client_id']; ?></font>
                </div>
                <div class="p-1 bd-highlight">
                    <b>UPID</b>:&nbsp;<font color="black" size=+1><?= $data['upid']; ?></font>
                </div>
                <div class="p-1 bd-highlight">
                    &nbsp;<b>NAME</b>&nbsp;:&nbsp;<?= strtoupper($name); ?>
                </div>

                <div class="p-1 bd-highlight">
                    &nbsp;<b>AGE</b>&nbsp;:&nbsp;
                    <font color=salmon size=+1>
                        <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
						if ($years < 1 && $mons < 1) {
							echo $days . ' days';
						} else if ($years < 1) {
							echo $mons . ' mons';
						} else {
							echo $years . ' yrs';
						}
						echo ' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')'
						?>&nbsp;
<<<<<<< HEAD
				</div>
				<div class="p-1 bd-highlight">
					&nbsp;<b>Sex:</b>&nbsp;:&nbsp;<?= $gender ?>
				</div>
				<div class="p-1 bd-highlight d-none d-md-block">
					&nbsp;<b>(<?= $data['insurance']; ?></b>:&nbsp;- <?= $data['famille']; ?>&nbsp;)
				</div>
				<div class="p-1 bd-highlight d-none d-md-block">
					<b>CATEGORY</b>:&nbsp;<font color="salmon" size=+1><?= $cate ?? ''; ?></font>
				</div>
				<div class="p-1 bd-highlight">
					&nbsp;<b>Chef de Famille</b>&nbsp;:&nbsp;<?= strtoupper($data['chef']); ?>
				</div>
				<div class="p-1 bd-highlight">
					&nbsp;<b>PHONE</b>&nbsp;:&nbsp;<?= strtoupper($data['tel']); ?>
				</div>
				<button type="button" class="close" onclick="closePopupNCDs()">
					<span class="close text-danger text-align-right border border-danger rounded"
						style=" float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
				</button>
			</div>
			<div class="modal-body" style="font-size:22px;">
				<div class="row mx-1">
					<div class="col-md-4 col-lg-11 text-sm bg-light mb-3 border border-light rounded bg-name">
						<div class="row">
							<div class="col-md-3 border border-warning rounded m-1" style="font-size:16px;">
								<div class="p-1 bd-highlight">
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Date d'admission</b>&nbsp;:&nbsp;<?= $date; ?>
								</div>
								<?php require_once __DIR__ . '/vitals.php';
								?>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Mode d'admission</b>&nbsp;:&nbsp; <?= $vitals['Mode'] ?? 'N/A'; ?></td>

								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Date d'enrolement</b>&nbsp;:&nbsp;<?= $date; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>District</b>&nbsp;:&nbsp;<?= strtoupper($data['district']); ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Sector</b>&nbsp;:&nbsp;<?= strtoupper($data['sector']); ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Cell</b>&nbsp;:&nbsp;<?= strtoupper($data['cell']); ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Village</b>&nbsp;:&nbsp;<?= strtoupper($data['village']); ?>
								</div>
							</div>
							<fieldset class="col-md-5 border border-warning rounded m-1" style="font-size:16px;">
								<legend class="text-info" style="font-size:medium;">Status du patient au debut de
									Treatement</legend>
								<div class="d-flex">
									<div class="mr-4" style="width: 50%;">
										<div class="p-1 bd-highlight">
											&nbsp;<b>Comorbidity</b>&nbsp;:&nbsp;<?= 'Gastric'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>Poids</b>&nbsp;:&nbsp;<?= $vitals['Poids'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>BMI</b>&nbsp;:&nbsp;<?= $vitals['BMI'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>Height</b>&nbsp;:&nbsp;<?= $vitals['Height'] ?? 'N/A'; ?>
										</div>
=======
                </div>
                <div class="p-1 bd-highlight">
                    &nbsp;<b>Sex:</b>&nbsp;:&nbsp;<?= $gender ?>
                </div>
                <div class="p-1 bd-highlight d-none d-md-block">
                    &nbsp;<b>(<?= $data['insurance']; ?></b>:&nbsp;- <?= $data['famille']; ?>&nbsp;)
                </div>
                <div class="p-1 bd-highlight d-none d-md-block">
                    <b>CATEGORY</b>:&nbsp;<font color="salmon" size=+1><?= $cate ?? ''; ?></font>
                </div>
                <div class="p-1 bd-highlight">
                    &nbsp;<b>Chef de Famille</b>&nbsp;:&nbsp;<?= strtoupper($data['chef']); ?>
                </div>
                <div class="p-1 bd-highlight">
                    &nbsp;<b>PHONE</b>&nbsp;:&nbsp;<?= strtoupper($data['tel']); ?>
                </div>
                <button type="button" class="close" onclick="closePopupNCDs()">
                    <span class="close text-danger text-align-right border border-danger rounded"
                        style=" float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="font-size:22px;">
                <div class="row mx-1">
                    <div class="col-md-4 col-lg-11 text-sm bg-light mb-3 border border-light rounded bg-name">
                        <div class="row">
                            <div class="col-md-3 border border-warning rounded m-1" style="font-size:16px;">
                                <div class="p-1 bd-highlight">
                                </div>
                                <div class="p-1 bd-highlight">
                                    &nbsp;<b>Date d'admission</b>&nbsp;:&nbsp;<?= $date; ?>
                                </div>
                                <?php require_once __DIR__ . '/vitals.php';
								?>
                                <div class="p-1 bd-highlight">
                                    &nbsp;<b>Mode d'admission</b>&nbsp;:&nbsp; <?= $vitals['Mode'] ?? 'N/A'; ?></td>

                                </div>
                                <div class="p-1 bd-highlight">
                                    &nbsp;<b>Date d'enrolement</b>&nbsp;:&nbsp;<?= $date; ?>
                                </div>
                                <div class="p-1 bd-highlight">
                                    &nbsp;<b>District</b>&nbsp;:&nbsp;<?= strtoupper($data['district']); ?>
                                </div>
                                <div class="p-1 bd-highlight">
                                    &nbsp;<b>Sector</b>&nbsp;:&nbsp;<?= strtoupper($data['sector']); ?>
                                </div>
                                <div class="p-1 bd-highlight">
                                    &nbsp;<b>Cell</b>&nbsp;:&nbsp;<?= strtoupper($data['cell']); ?>
                                </div>
                                <div class="p-1 bd-highlight">
                                    &nbsp;<b>Village</b>&nbsp;:&nbsp;<?= strtoupper($data['village']); ?>
                                </div>
                            </div>
                            <fieldset class="col-md-5 border border-warning rounded m-1" style="font-size:16px;">
                                <legend class="text-info" style="font-size:medium;">Status du patient au debut de
                                    Treatement</legend>
                                <div class="d-flex">
                                    <div class="mr-4" style="width: 50%;">
                                        <div class="p-1 bd-highlight">
                                            &nbsp;<b>Comorbidity</b>&nbsp;:&nbsp;<?= 'Gastric'; ?>
                                        </div>
                                        <div class="p-1 bd-highlight">
                                            &nbsp;<b>Poids</b>&nbsp;:&nbsp;<?= $vitals['Poids'] ?? 'N/A'; ?>
                                        </div>
                                        <div class="p-1 bd-highlight">
                                            &nbsp;<b>BMI</b>&nbsp;:&nbsp;<?= $vitals['BMI'] ?? 'N/A'; ?>
                                        </div>
                                        <div class="p-1 bd-highlight">
                                            &nbsp;<b>Height</b>&nbsp;:&nbsp;<?= $vitals['Height'] ?? 'N/A'; ?>
                                        </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

										<div class="p-1 bd-highlight">
											<b>TA (Pressure/Rate)</b> :
											<span style="border-bottom: 1px solid #000;">
												<?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?>
											</span> <br>
											<?= $vitals['Rate'] ?? 'N/A'; ?> bpm
										</div>

<<<<<<< HEAD
									</div>
=======
                                    </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b


									<div class="ml-4" style="width: 50%;">
										<div class="p-1 bd-highlight">
											&nbsp;<b>CREATININE</b>&nbsp;:&nbsp;
											<?= $labResults[296] ?? 'Not Done'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>Proteinuries</b>&nbsp;:&nbsp;
											<?= $labResults[243] ?? 'Not Done'; ?>
										</div>
										<div class="p-1 bd-highlight d-flex flex-row">
											&nbsp;<b>HIV status</b>&nbsp;:
											<div>
												&nbsp;<span style="border-bottom: 1px solid #000;">
													<?= $labResults[119] ?? 'Not Done'; ?>
												</span><br>
												<?= $date; ?>
											</div>
										</div>
									</div>

								</div>
							</fieldset>
							<fieldset class="col-md-4 border border-warning rounded m-1" style="font-size:16px;">
								<legend class="text-info" style="font-size:medium;">Treatment</legend>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Date de debut du 1er Treatment</b>&nbsp;:&nbsp;<?= '2024-03-28'; //$date; 
																																					?>
								</div>
								<h4 class="p-2 bold">Substitution</h4>
								<div class="p-1 bd-highlight">

									&nbsp;<b>1ere: Raison</b> (<font color=blue>
										<?= $vitals['Raison'] ?? 'N/A'; ?>
									</font>
									),&nbsp;&nbsp;<b>Date</b>:&nbsp;&nbsp;<?= '2025-03-28'; //$date; 
																												?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>2ere: Raison</b> (<font color=blue>-</font>
									),&nbsp;&nbsp;<b>Date</b>:&nbsp;&nbsp;<?= '-'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>3ere: Raison</b> (<font color=blue>-</font>
									),&nbsp;&nbsp;<b>Date</b>:&nbsp;&nbsp;<?= '-'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>4ere: Raison</b> (<font color=blue>-</font>
									),&nbsp;&nbsp;<b>Date</b>:&nbsp;&nbsp;<?= '-'; ?>
								</div>
							</fieldset>
						</div>
					</div>
					<nav>
						<div class="nav nav-tabs mx-4" id="nav-tab" role="tablist">
							<button class="nav-link border border-info mr-1 active custom-hover" id="nav-diabete-tab"
								data-bs-toggle="tab" data-bs-target="#nav-diabete" type="button" role="tab"
								aria-controls="nav-diabete" aria-selected="true"
								style=" border-radius:5px;width:auto; background-color:oldlace; color: #000;">
								<?= substr('DIABETE', 0, 7); ?></button>&nbsp;

<<<<<<< HEAD
							<button class="nav-link border border-info mr-1  custom-hover" id="nav-asthma-tab"
								data-bs-toggle="tab" data-bs-target="#nav-asthma" type="button" role="tab"
								aria-controls="nav-asthma" aria-selected="false"
								style=" border-radius:5px;width:auto; background-color:oldlace; color: #000;">
								<?= substr('ASTHMA', 0, 8); ?></button>&nbsp;

							<button class="nav-link border border-info mr-1" id="nav-heart-failure-tab"
								data-bs-toggle="tab" data-bs-target="#nav-heart-failure" type="button" role="tab"
								aria-controls="nav-heart-failure" aria-selected="false"
								style=" border-radius:5px;width:auto; background-color:oldlace; color: #000;">
								<?= substr('HEART FAILURE', 0, 13); ?></button>&nbsp;
=======
                            <button class="nav-link border border-info mr-1  custom-hover" id="nav-asthma-tab"
                                data-bs-toggle="tab" data-bs-target="#nav-asthma" type="button" role="tab"
                                aria-controls="nav-asthma" aria-selected="false"
                                style=" border-radius:5px;width:auto; background-color:oldlace; color: #000;">
                                <?= substr('ASTHMA', 0, 8); ?></button>&nbsp;

                            <button class="nav-link border border-info mr-1" id="nav-heart-failure-tab"
                                data-bs-toggle="tab" data-bs-target="#nav-heart-failure" type="button" role="tab"
                                aria-controls="nav-heart-failure" aria-selected="false"
                                style=" border-radius:5px;width:auto; background-color:oldlace; color: #000;">
                                <?= substr('HEART FAILURE', 0, 13); ?></button>&nbsp;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

							<button class="nav-link border border-info mr-1" id="nav-hypertansion-tab"
								data-bs-toggle="tab" data-bs-target="#nav-hypertansion" type="button" role="tab"
								aria-controls="nav-hypertansion" aria-selected="false"
								style=" border-radius:5px;width:auto; background-color:oldlace; color: #000;">
								<?= substr('HYPERTENSION', 0, 12); ?></button>&nbsp;&nbsp;&nbsp;

<<<<<<< HEAD
							&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
							<button class="btn btn-secondary m-1"
								onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2022</button>
							<button class="btn btn-secondary m-1"
								onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2023</button>
							<button class="btn btn-secondary m-1"
								onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2024</button>
							<button class="btn btn-info m-1"
								onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2025</button>


					</nav>
				</div>
=======
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <button class="btn btn-secondary m-1"
                                onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2022</button>
                            <button class="btn btn-secondary m-1"
                                onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2023</button>
                            <button class="btn btn-secondary m-1"
                                onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2024</button>
                            <button class="btn btn-info m-1"
                                onclick="showNCDSFollowup('<?= $code ?>', '<?= $period ?>', '<?= $use_id ?>', '<?= $name ?>', '<?= $cat ?>')">2025</button>


                    </nav>
                </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

				<br>
				<div class="tab-content mx-4 rounded border border-secondary shadow-sm" id="nav-tabContent"
					style="height: 300px; background:#d0e4fe;">
					<div class="tab-pane fade show active mx-2 m-3" id="nav-diabete" role="tabpanel"
						aria-labelledby="nav-diabete-tab">
						<div class="col-md-12">
							<?php include __DIR__ . '/diabetes-table.php' ?>
						</div>
					</div>
					<div class="tab-pane fade mx-2 m-3" id="nav-asthma" role="tabpanel"
						aria-labelledby="nav-asthma-tab">
						<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
							<tr>
								<th colspan="18" style="text-align:center;">ASTHMA</th>
							</tr>
							<tr style="font-size: small;">
								<td>Mois 0 <br> Month 0 </td>
								<td>Mois 1 <br> Month 1 </td>
								<td>Mois 2 <br> Month 2 </td>
								<td>Mois 3 <br> Month 3 </td>
								<td>Mois 4 <br> Month 4 </td>
								<td>Mois 5 <br> Month 5 </td>
								<td>Mois 6 <br> Month 6 </td>
								<td>Mois 7 <br> Month 7 </td>
								<td>Mois 8 <br> Month 8 </td>
								<td>Mois 9 <br> Month 9 </td>
								<td>Mois 10 <br> Month 10 </td>
								<td>Mois 11 <br> Month 11 </td>
								<td>Mois 12 <br> Month 12</td>
							</tr>
							<tr style="font-size: small;">
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br>/TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br> /TTT</td>
								<td>Asthma classification <br>/TTT</td>
							</tr>
							<tr style="font-size: medium;">
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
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
								<td>&nbsp;</td>
							</tr>

<<<<<<< HEAD
						</table>
					</div>
					<div class="tab-pane fade mx-2 m-3" id="nav-heart-failure" role="tabpanel"
						aria-labelledby="nav-heart-failure-tab">
						<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
							<tr>
								<th colspan="18" style="text-align:center;">HEART FAILURE</th>
							</tr>
							<tr style="font-size: small;">
								<td>Mois 0 <br> Month 0 </td>
								<td>Mois 1 <br> Month 1 </td>
								<td>Mois 2 <br> Month 2 </td>
								<td>Mois 3 <br> Month 3 </td>
								<td>Mois 4 <br> Month 4 </td>
								<td>Mois 5 <br> Month 5 </td>
								<td colspan="2" style="background: #EFEFEF; text-align: center;">Mois 6 <br> Month 6 </td>
								<td>Mois 7 <br> Month 7 </td>
								<td>Mois 8 <br> Month 8 </td>
								<td>Mois 9 <br> Month 9 </td>
								<td>Mois 10 <br> Month 10 </td>
								<td>Mois 11 <br> Month 11 </td>
								<td colspan="3" style="text-align: center; background: #EFEFEF;">Mois 12 <br> Month 12
								</td>
							</tr>
							<tr style="font-size: small;">
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA<br>/TTT</td>
								<td>Proteinurie</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>TA/NYHA <br> /TTT</td>
								<td>Creatinine</td>
								<td>Proteinurie</td>
							</tr>
							<tr style="font-size: medium;">
								<td><?= $vitals['Pressure'] ?? 'N/A'; ?></td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td rowspan="2"></td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td rowspan="2">&nbsp;</td>
								<td rowspan="2">&nbsp;</td>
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
								<td>&nbsp;</td>
							</tr>

						</table>
					</div>
					<div class="tab-pane fade mx-2 m-3" id="nav-hypertansion" role="tabpanel"
						aria-labelledby="nav-hypertansion-tab">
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
=======
                        </table>
                    </div>
                    <div class="tab-pane fade mx-2 m-3" id="nav-heart-failure" role="tabpanel"
                        aria-labelledby="nav-heart-failure-tab">
                        <table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
                            <tr>
                                <th colspan="18" style="text-align:center;">HEART FAILURE</th>
                            </tr>
                            <tr style="font-size: small;">
                                <td>Mois 0 <br> Month 0 </td>
                                <td>Mois 1 <br> Month 1 </td>
                                <td>Mois 2 <br> Month 2 </td>
                                <td>Mois 3 <br> Month 3 </td>
                                <td>Mois 4 <br> Month 4 </td>
                                <td>Mois 5 <br> Month 5 </td>
                                <td colspan="2" style="background: #EFEFEF; text-align: center;">Mois 6 <br> Month 6
                                </td>
                                <td>Mois 7 <br> Month 7 </td>
                                <td>Mois 8 <br> Month 8 </td>
                                <td>Mois 9 <br> Month 9 </td>
                                <td>Mois 10 <br> Month 10 </td>
                                <td>Mois 11 <br> Month 11 </td>
                                <td colspan="3" style="text-align: center; background: #EFEFEF;">Mois 12 <br> Month 12
                                </td>
                            </tr>
                            <tr style="font-size: small;">
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA<br>/TTT</td>
                                <td>Proteinurie</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>TA/NYHA <br> /TTT</td>
                                <td>Creatinine</td>
                                <td>Proteinurie</td>
                            </tr>
                            <tr style="font-size: medium;">
                                <td><?= $vitals['Pressure'] ?? 'N/A'; ?></td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td rowspan="2"></td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td rowspan="2">&nbsp;</td>
                                <td rowspan="2">&nbsp;</td>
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
                                <td>&nbsp;</td>
                            </tr>

                        </table>
                    </div>
                    <div class="tab-pane fade mx-2 m-3" id="nav-hypertansion" role="tabpanel"
                        aria-labelledby="nav-hypertansion-tab">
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
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td>
								<td><?= $vitals['systolic'] . '/' . $vitals['diastolic'] ?? 'N/A'; ?></td> -->
<<<<<<< HEAD
								<?php for ($m = 1; $m <= 6; $m++): ?>
									<td>
										<?php
=======
                                <?php for ($m = 1; $m <= 6; $m++): ?>
                                <td>
                                    <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
										$sys = $monthlyPressure[$m]['Systolic'] ?? null;
										$dia = $monthlyPressure[$m]['Diastolic'] ?? null;

										if ($sys || $dia) {
											echo ($sys ?? '?') . '/' . ($dia ?? '?');
										} else {
											echo '&nbsp;';
										}
										?>
<<<<<<< HEAD
									</td>
								<?php endfor; ?>
=======
                                </td>
                                <?php endfor; ?>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b




<<<<<<< HEAD
								<td rowspan="2"></td>
								<?php for ($m = 7; $m <= 12; $m++): ?>
									<td>
										<?php
=======
                                <td rowspan="2"></td>
                                <?php for ($m = 7; $m <= 12; $m++): ?>
                                <td>
                                    <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
										$sys = $monthlyPressure[$m]['Systolic'] ?? null;
										$dia = $monthlyPressure[$m]['Diastolic'] ?? null;

										if ($sys || $dia) {
											echo ($sys ?? '?') . '/' . ($dia ?? '?');
										} else {
											echo '&nbsp;';
										}
										?>
<<<<<<< HEAD
									</td>
								<?php endfor; ?>
								<td rowspan="2">&nbsp;</td>
								<td rowspan="2">&nbsp;</td>
								<td rowspan="2"></td>
							</tr>
							<tr style="font-size: medium;">
								<td><?= '6A' ?? 'N/A'; ?> </td>
								<td><?= '6A' ?? 'N/A'; ?> </td>
								<td><?= '6A' ?? 'N/A'; ?> </td>
								<td><?= '1A,6A' ?? 'N/A'; ?> </td>
								<td><?= '1A,6A' ?? 'N/A'; ?> </td>
								<td></td>
								<td></td>
								<td></td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
								<td>&nbsp;</td>
							</tr>

						</table>
					</div>

				</div>
			</div>

		</div>
	</div>
=======
                                </td>
                                <?php endfor; ?>
                                <td rowspan="2">&nbsp;</td>
                                <td rowspan="2">&nbsp;</td>
                                <td rowspan="2"></td>
                            </tr>
                            <tr style="font-size: medium;">
                                <td><?= '6A' ?? 'N/A'; ?> </td>
                                <td><?= '6A' ?? 'N/A'; ?> </td>
                                <td><?= '6A' ?? 'N/A'; ?> </td>
                                <td><?= '1A,6A' ?? 'N/A'; ?> </td>
                                <td><?= '1A,6A' ?? 'N/A'; ?> </td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                            </tr>

                        </table>
                    </div>

                </div>
            </div>

        </div>
    </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
</div>


<script src="../app/rhie/js/popup.js"></script>