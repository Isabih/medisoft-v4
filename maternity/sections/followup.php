<!-- <div id="historyPopup" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 80%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);"> -->
<div id="ncds_followup" class="modal"
	style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%;
	 height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

	<div class="modal-content"
		style="background-color: #fff; margin: 1% auto; padding: 5px; border: 1px solid #888;
		 width: 93%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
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
						if ($years < 1 && $mons < 1) {
							echo $days . ' days';
						} else if ($years < 1) {
							echo $mons . ' mons';
						} else {
							echo $years . ' yrs';
						}
						echo ' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')'
						?>&nbsp;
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
					<div class="col-md-5 col-lg-12 text-sm bg-light mb-40 border border-light rounded bg-name">
						<legend class="text-success" style="font-size:medium;"><i><b>MOTHER's INFO</b></i></legend>
						<div class="row">
							<div class="col-md-3 border border-warning rounded m-1" style="font-size:16px;">
								<div class="p-1 bd-highlight">
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Date de contact</b>&nbsp;:&nbsp;<?= $date; ?>
								</div>
								<?php require_once __DIR__ . '/vitals.php';
								?>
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
								<div class="p-1 bd-highlight">
									&nbsp;<b>Zone</b>&nbsp;:&nbsp;<?= strtoupper($data['zone']); ?>
								</div>
							</div>
							<fieldset class="col-md-5 border border-warning rounded m-1" style="font-size:16px;">
								<!-- <legend class="text-info" style="font-size:medium;">Historique Obstetricale</legend> -->
								<div class="d-flex">
									<div class="mr-4" style="width: 50%;">
										<div class="p-1 bd-highlight d-flex flex-row">
											&nbsp;<b>admission date and time</b>&nbsp;:
											<div>
												&nbsp;<span style="border-bottom: 1px solid #000;">
													(time)<?= $vitals['YES/NO'] ?? 'Y/N'; ?>
												</span><br>
												&nbsp;<?= $date; ?>
											</div>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>accompanied by ASM</b>&nbsp;:&nbsp;<?= $vitals['accompanied'] ?? 'Y/N'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>weight in kg</b>&nbsp;:&nbsp;<?= $vitals['vivants'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>Gestite</b>&nbsp;:&nbsp;<?= $vitals['Gestite'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>parite</b>&nbsp;:&nbsp;<?= $vitals['parite'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>DDR/LMP</b>&nbsp;:&nbsp;<?= $vitals['avortements'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>DPA/EDD</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>gestationnal in weeks</b>&nbsp;:&nbsp;<?= $date; ?>
										</div>
									</div>
									<div class="ml-4" style="width: 50%;">
										<div class="p-1 bd-highlight">
											&nbsp;<b>gestationnal in weeks</b>&nbsp;:&nbsp;<?= $date; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>blood pressure</b>&nbsp;:&nbsp;<?= $date; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>number of c section</b>&nbsp;:&nbsp;<?= $vitals['Age_ges'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>date of birth for lastborn</b>&nbsp;:&nbsp;<?= 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>term of pregnancy</b>&nbsp;:&nbsp;<?= 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>companion of choice in labor and delivery</b>&nbsp;:&nbsp;<?= $vitals['Age_ges'] ?? 'Y/N'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>on set of labour</b>&nbsp;:&nbsp;<?= 'Y/N'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>prolonged or obstructed labour</b>&nbsp;:&nbsp;<?= 'Y/N'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>use of oxytocin for labour augmentation</b>&nbsp;:&nbsp;<?= $vitals['oxytocin'] ?? 'Y/N'; ?>
										</div>

									</div>

								</div>
							</fieldset>
							<fieldset class="col-md-4 border border-warning rounded m-1" style="font-size:16px;">
								<div class="p-1 bd-highlight">
									&nbsp;<b>date and time of delivery</b>&nbsp;:&nbsp;<?= $date; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>mode of delivery</b>&nbsp;:&nbsp;<?= $vitals['partenaire'] ?? 'Y/N'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>delivery location</b>&nbsp;:&nbsp;<?= $vitals['visite'] ?? 'N/A'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Age gest.</b>&nbsp;:&nbsp;<?= $vitals['Age_ges'] ?? 'N/A'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>complicates to mother or newborn</b>&nbsp;:&nbsp;<?= $vitals['partenaire'] ?? 'Y/N'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>delivery with episiotonomy</b>&nbsp;:&nbsp;<?= $vitals['visite'] ?? 'N/A'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>qualification of provider who conducted delivery</b>&nbsp;:&nbsp;<?= $vitals['visite'] ?? 'N/A'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>oxytocin immediately after birth</b>&nbsp;:&nbsp;<?= $vitals['oxytocin'] ?? 'N/A'; ?>
								</div>
							</fieldset>
						</div>
					</div>
					<br>
				</div>
			</div>

			<br>
			<br>

			<div class="modal-body" style="font-size:22px;">
				<div class="row mx-1">
					<div class="col-md-5 col-lg-12 text-sm bg-light mb-40 border border-light rounded bg-name">
						<legend class="text-success" style="font-size:medium;"><i><b>BABY's INFO</b></i></legend>
						<div class="row">
							<fieldset class="col-md-4 border border-warning rounded m-1" style="font-size:16px;">
								<div class="d-flex">
									<div class="mr-4" style="width: 50%;">
										<div class="p-1 bd-highlight">
											&nbsp;<b>maternal outcome</b>&nbsp;:&nbsp;<?= 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>cause of maternal outcome</b>&nbsp;:&nbsp;<?= $vitals['maternal'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>discharge date</b>&nbsp;:&nbsp;<?= $date; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>name of newborn</b>&nbsp;:&nbsp;<?= $vitals['vivants'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>sex</b>&nbsp;:&nbsp;<?= $vitals['morts'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>APGAR score</b>&nbsp;:&nbsp;<?= $vitals['avortements'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>resuscitations and cried after 5 min</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'Y/N'; ?>
										</div>


									</div>
									<div class="ml-4" style="width: 50%;">
										<div class="p-1 bd-highlight">
											&nbsp;<b>outcome of a live newborn</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>newborns placed to skin after birth</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>cry at birth</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'Y/N'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>resuscitations actions taken</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'Y/N'; ?>
										</div>


										<div class="p-1 bd-highlight">
											&nbsp;<b>head circumuference</b>&nbsp;:&nbsp;<?= 'Y/N'; ?>
										</div>


									</div>

								</div>
							</fieldset>&nbsp;&nbsp;&nbsp;
							<fieldset class="col-md-3 border border-warning rounded m-1" style="font-size:16px;">
								<br>
								<div class="p-1 bd-highlight">
									&nbsp;<b>height</b>&nbsp;:&nbsp;<?= 'Y/N'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>weight at birth</b>&nbsp;:&nbsp;<?= $vitals['weight'] ?? 'N/A'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>malformations congenitials</b>&nbsp;:&nbsp;<?= $vitals['malformations'] ?? 'Y/N'; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>breastfed with 1 hour after delivery</b>&nbsp;:&nbsp;<?= $vitals['breastfed'] ?? 'Y/N'; ?>
								</div>
								<div class="p-1 bd-highlight d-flex flex-row">
									&nbsp;<b>discharged date</b>&nbsp;:
									<div>
										&nbsp;<span style="border-bottom: 1px solid #000;">
											&nbsp;(baby's date)&nbsp;<?= $vitals['mother'] ?? ''; ?>
										</span><br>
										&nbsp;(mother's date)&nbsp;<?= $vitals['mother'] ?? ''; ?>
									</div>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>placed under observation for 24 hours</b>&nbsp;:&nbsp;<?= $vitals['observation'] ?? 'Y/N'; ?>
								</div>
							</fieldset>&nbsp;&nbsp;&nbsp;

							<fieldset class="col-md-5 border border-warning rounded m-1" style="font-size:16px;">
								<legend class="text-danger" style="font-size:medium;"><b>syphillis and HIV information</b></legend>
								<div class="d-flex">
									<div class="mr-4" style="width: 50%;">
										<div class="p-1 bd-highlight">
											&nbsp;<b>RPR result</b>&nbsp;:&nbsp;<?= 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>statut HIV a l'admission</b>&nbsp;:&nbsp;<?= $vitals['maternal'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>HIV testing during labor</b>&nbsp;:&nbsp;<?= $vitals['maternal'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>TRACNET's mother</b>&nbsp;:&nbsp;<?= $vitals['vivants'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight d-flex flex-row">
											&nbsp;<b>TRACNET's mother</b>&nbsp;:
											<div>
												&nbsp;<span style="border-bottom: 1px solid #000;">
													&nbsp;(TRACNET)&nbsp;<?= $vitals['mother'] ?? ''; ?>
												</span><br>
												&nbsp;(ART regime)&nbsp;<?= $vitals['mother'] ?? ''; ?>
											</div>
										</div>
										<div class="p-1 bd-highlight d-flex flex-row">
											&nbsp;<b>seropotive mother</b>&nbsp;:
											<div>
												&nbsp;<span style="border-bottom: 1px solid #000;">
													<?= $vitals['YES/NO'] ?? 'Y/N'; ?>
												</span><br>
												&nbsp;<?= $date; ?>
											</div>
										</div>
									</div>
									<div class="ml-4" style="width: 50%;">

										<div class="p-1 bd-highlight">
											&nbsp;<b>discodant</b>&nbsp;:&nbsp;<?= $vitals['discodant'] ?? 'Y/N'; ?>
										</div>
										<div class="p-1 bd-highlight d-flex flex-row">
											&nbsp;<b>AZT+NVP syrups</b>&nbsp;:
											<div>
												&nbsp;<span style="border-bottom: 1px solid #000;">
													<b>time</b><?= $time; ?>
												</span><br>
												&nbsp;<?= $date; ?>
											</div>
										</div>
										<div>
											&nbsp;<span style="border-bottom: 1px liquid #888;">
												<b>postnatal</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'N/A'; ?>
											</span><br>
											&nbsp;<b>service of followup</b>&nbsp;:&nbsp;<?= $vitals['cesariennes'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>FP method received</b>&nbsp;:&nbsp;&nbsp;<?= $vitals['method'] ?? 'Y/N'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>infant feeding choice</b>&nbsp;:&nbsp;&nbsp;<?= $vitals['cesariennes'] ?? 'N/A'; ?>
										</div>
										<div class="p-1 bd-highlight">
											&nbsp;<b>type of health insurance</b>&nbsp;:&nbsp;&nbsp;<?= $vitals['cesariennes'] ?? 'N/A'; ?>
										</div>

									</div>

								</div>
							</fieldset>
						</div>
					</div>
					<br>
				</div>
			</div>

		</div>

	</div>
</div>
</div>


<script src="../app/rhie/js/popup.js"></script>