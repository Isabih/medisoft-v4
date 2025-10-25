<?php
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<style>
		table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 15px;
		}

		th,
		td {
			border: 1px solid #ccc;
			padding: 8px;
			text-align: left;
		}

		th {
			background-color: #f7f7f7;
		}

		.add-row-btn {
			margin-top: 10px;
			background-color: #007bff;
			color: white;
			border: none;
			padding: 6px 12px;
			cursor: pointer;
			border-radius: 4px;
		}

		.add-row-btn:hover {
			background-color: #0056b3;
		}
	</style>
</head>

<body>
	<?php
	// 1. Get today’s date in SQL format
	$date_sql = date('Y-m-d');  // Example: 2025-10-22
	$ind_id = 9; // Fixed index for plaintes
	
	// 2. Consultation acts for today
	$consSql = "SELECT orders.item, acts.act  
            FROM orders
            JOIN acts ON orders.item = acts.act_id
            WHERE orders.client_id = ? 
              AND orders.type = 'consultation'
              AND DATE(orders.date) = ?";  // assuming `orders.date` exists
	
	$consStmt = $pdo->prepare($consSql);
	$consStmt->execute([$patient_id, $date_sql]);
	$cons = $consStmt->fetch(PDO::FETCH_ASSOC);

	// 3. Complaints (plaintes) for today
	$plainSql = "
		SELECT DISTINCT p.plainte 
		FROM cpns_2 nc 
		LEFT JOIN plaintes p ON nc.value = p.id 
		WHERE nc.vitael_id = 9 
			AND nc.client_id = ? 
			AND nc.date = ?
		";
	$plainStmt = $pdo->prepare($plainSql);
	$plainStmt->execute([$patient_id, $date_sql]);
	$plaintes = $plainStmt->fetch(PDO::FETCH_ASSOC);

	?>
	<div class="container-fluid py-4">
		<input type="hidden" id="entry_id" value="">
		<input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">


		<div class="card mb-4">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span>Hospitalization</span>
			</div>
			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">Consultation Type *</label>
						<input type="text" class="form-control" value="<?= htmlspecialchars($cons['act']) ?>"
							name="consultation" placeholder="Consultation by nurse A2" readonly>
					</div>
				</div>
			</div>
		</div>

		<div class="card mb-4">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span>History</span>
			</div>
			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">Chief complaints</label>
						<textarea class="form-control" rows="3"
							readonly><?= htmlspecialchars($plaintes['plainte']) ?></textarea>

					</div>
					<div class="col-md-6">
						<label class="form-label">History of present illness</label>
						<textarea class="form-control autosave" rows="3" data-field=""></textarea>
					</div>
				</div>
			</div>
			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">Gynecological History</label>
						<textarea class="form-control autosave" rows="3"
							data-field="gynecological_history"><?= htmlspecialchars($labor['gynecological_history'] ?? '') ?></textarea>
					</div>
					<div class="col-md-6">
						<label class="form-label">Family History</label>
						<textarea class="form-control autosave" rows="3"
							data-field="family_history"><?= htmlspecialchars($labor['family_history'] ?? '') ?></textarea>
					</div>
				</div>
			</div>

			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">Social History</label>
						<textarea class="form-control autosave" rows="3"
							data-field="social_history"><?= htmlspecialchars($labor['social_history'] ?? '') ?></textarea>
					</div>
					<div class="col-md-6">
						<label class="form-label">Surgical History</label>
						<textarea class="form-control autosave" rows="3"
							data-field="surgical_history"><?= htmlspecialchars($labor['surgical_history'] ?? '') ?></textarea>
					</div>
				</div>
			</div>

			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">Alcohol and Tobacco Consumption?</label>
						<select id="alcohol_tobacco" name="alcohol_tobacco" class="form-control autosave"
							data-field="alcohol_tobacco">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['alcohol_tobacco'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['alcohol_tobacco'] ?? '') === 'no' ? 'selected' : '' ?>>No
							</option>
						</select>
					</div>

					<div class="col-md-6">
						<label class="form-label">Medical History</label>
						<textarea class="form-control autosave" rows="3"
							data-field="medical_history"><?= htmlspecialchars($labor['medical_history'] ?? '') ?></textarea>
					</div>
					<div class="col-md-6" id="alcohol_tobacco_comment_group" style="display: none;">
						<label class="form-label">Alcohol and Tobacco Consumption Comment</label>
						<textarea class="form-control autosave" rows="3" id="alcohol_tobacco_comment"
							data-field="alcohol_tobacco_comment">
							<?= htmlspecialchars($labor['alcohol_tobacco_comment'] ?? '') ?>
						</textarea>
					</div>
					<div class="col-md-6">
						<label class="form-label">STI Screening</label>
						<select class="form-control autosave" data-field="sti_screening">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['sti_screening'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['sti_screening'] ?? '') === 'no' ? 'selected' : '' ?>>No
							<option value="not done" <?= ($labor['sti_screening'] ?? '') === 'not done' ? 'selected' : '' ?>>Not Done
							<option value="not applicable" <?= ($labor['sti_screening'] ?? '') === 'not applicable' ? 'selected' : '' ?>>Not Applicable
							</option>
						</select>
					</div>

					<div class="col-md-6">
						<label class="form-label">Hepatitis Status</label>
						<select class="form-control autosave" data-field="hepatitis_status">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['hepatitis_status'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['hepatitis_status'] ?? '') === 'no' ? 'selected' : '' ?>>No
							</option>
							<option value="unknown" <?= ($labor['hepatitis_status'] ?? '') === 'unknown' ? 'selected' : '' ?>>Unknown
							</option>
						</select>
					</div>
				</div>
			</div>

			<!-- ================== ALLERGY SECTION ================== -->
			<div class="card mb-4">


				<div class="card-header d-flex align-items-center justify-content-between">
					<span>Allergies & HBV Result</span>
				</div>

				<div class="card-body">
					<div class="row g-3">

						<!-- Any Allergy -->
						<div class="col-md-6">
							<label for="any_allergy" class="form-label">Any Allergy?</label>
							<select id="any_allergy" class="form-control autosave show-conditional"
								data-field="any_allergy" data-target="which_allergy_container">
								<option value="">-- Select --</option>
								<option value="yes" <?= ($labor['any_allergy'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
								</option>
								<option value="no" <?= ($labor['any_allergy'] ?? '') === 'no' ? 'selected' : '' ?>>No
								</option>
							</select>
						</div>


						<!-- HBV Result -->
						<div class="col-md-6">
							<label for="hbv_result" class="form-label">HBV Result <span
									class="text-danger">*</span></label>
							<select id="hbv_result" class="form-control autosave" data-field="hbv_result">
								<option value="">-- Select --</option>
								<option value="positive" <?= ($labor['hbv_result'] ?? '') === 'positive' ? 'selected' : '' ?>>Positive</option>
								<option value="negative" <?= ($labor['hbv_result'] ?? '') === 'negative' ? 'selected' : '' ?>>Negative</option>
								<option value="not done" <?= ($labor['hbv_result'] ?? '') === 'not done' ? 'selected' : '' ?>>Not done</option>
							</select>
						</div>

						<!-- If Yes, Which Allergy -->
						<div class="col-md-6" id="which_allergy_container" style="display: none;">
							<label for="which_allergy" class="form-label">If Yes, Which?</label>
							<input type="text" id="which_allergy" class="form-control autosave"
								data-field="which_allergy"
								value="<?= htmlspecialchars($labor['which_allergy'] ?? '') ?>"
								placeholder="Specify the allergy">
						</div>

					</div>
				</div>


				<!-- ================== FAMILY PLANNING SECTION ================== -->
				<div class="card mb-3">
					<div class="card-header">
						<h6 class="mb-0">Family Planning</h6>
					</div>

					<div class="card-body">
						<div class="row g-3">

							<!-- Any Family Planning -->
							<div class="col-md-6">
								<label for="family_planning" class="form-label">Any Family Planning Methods?</label>
								<select id="family_planning" class="form-control autosave show-conditional"
									data-field="family_planning" data-target="which_method_container">
									<option value="">-- Select --</option>
									<option value="yes" <?= ($labor['family_planning'] ?? '') === 'yes' ? 'selected' : '' ?>>
										Yes</option>
									<option value="no" <?= ($labor['family_planning'] ?? '') === 'no' ? 'selected' : '' ?>>
										No
									</option>
								</select>
							</div>

							<!-- If Yes, Which Method -->
							<div class="col-md-6" id="which_method_container" style="display: none;">
								<!-- <div class="col-md-6"> -->
								<label for="which_method" class="form-label">If Yes, Which Method?</label>
								<select id="which_method" class="form-control autosave show-conditional"
									data-field="which_method" data-target="which_method_container">
									<option value="">-- Select --</option>
									<option value="pills" <?= ($labor['which_method'] ?? '') === 'pills' ? 'selected' : '' ?>>
										Pills</option>
									<option value="implants" <?= ($labor['which_method'] ?? '') === 'implants' ? 'selected' : '' ?>>Implants
									</option>
									<option value="cycle beads" <?= ($labor['which_method'] ?? '') === 'cycle beads' ? 'selected' : '' ?>>Cycle beads
									</option>
									<option value="injectables" <?= ($labor['which_method'] ?? '') === 'injectables' ? 'selected' : '' ?>>Injectables
									</option>
									<option value="IUD" <?= ($labor['which_method'] ?? '') === 'IUD' ? 'selected' : '' ?>>
										IUD
									</option>
									<option value="natural method" <?= ($labor['which_method'] ?? '') === 'Natural Method' ? 'selected' : '' ?>>Natural Method
									</option>
									<option value="Condom" <?= ($labor['which_method'] ?? '') === 'Condom' ? 'selected' : '' ?>>Condom
									</option>
									<option value="CCV" <?= ($labor['which_method'] ?? '') === 'CCV' ? 'selected' : '' ?>>
										CCV
									</option>
									<option value="LAM" <?= ($labor['which_method'] ?? '') === 'LAM' ? 'selected' : '' ?>>
										LAM
									</option>
									<option value="others" <?= ($labor['which_method'] ?? '') === 'others' ? 'selected' : '' ?>>Others
									</option>
								</select>
							</div>

						</div>

					</div>
				</div>
				<!-- Card -->
				<div class="card mb-3">
					<div class="card-header d-flex justify-content-between align-items-center">
						<h6 class="mb-0">Gynecological Exams</h6>
						<button id="addExamBtn" class="btn btn-sm btn-primary" data-bs-toggle="modal"
							data-bs-target="#examModal">
							Add Row
						</button>
					</div>
					<div class="card-body">
						<table class="table table-bordered table-sm text-center" id="examTable">
							<thead>
								<tr>
									<th><input type="checkbox" /></th>
									<th>No.</th>
									<th>SFH</th>
									<th>FHR</th>
									<th>Duration (sec)</th>
									<th>Number in 10 Min</th>
									<th>State of Membranes</th>
									<th>Actions</th>
								</tr>
							</thead>
							<tbody></tbody>
						</table>
					</div>
				</div>

				<!-- Modal -->
				<div class="modal fade" id="examModal" tabindex="-1" aria-labelledby="examModalLabel"
					aria-hidden="true">
					<div class="modal-dialog modal-xl modal-dialog-scrollable">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="examModalLabel">Add Gynecological Exam</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
							</div>
							<div class="modal-body">
								<form id="examForm">
									<div class="row g-3">
										<!-- SFH & FHR -->
										<div class="col-md-6">
											<label class="form-label">SFH</label>
											<input type="text" class="form-control" name="sfh">
										</div>
										<div class="col-md-6">
											<label class="form-label">FHR</label>
											<input type="text" class="form-control" name="fhr">
										</div>

										<!-- Uterine Contractions -->
										<div class="col-12 mt-3"><strong>Uterine Contractions</strong></div>
										<div class="col-md-6">
											<label class="form-label">Duration of each (Seconds)</label>
											<input type="number" class="form-control" name="duration">
										</div>
										<div class="col-md-6">
											<label class="form-label">Number in 10 Minutes</label>
											<input type="number" class="form-control" name="num10">
										</div>

										<!-- State of Membranes -->
										<div class="col-12 mt-3"><strong>State of Membranes</strong></div>
										<div class="col-md-6">
											<label class="form-label">State</label>
											<select class="form-control" name="membranes" id="membranesSelect">
												<option value="">Select</option>
												<option value="Intact">Intact</option>
												<option value="Ruptured">Ruptured</option>
											</select>
										</div>

										<!-- Hidden Rupture Details -->
										<div id="ruptureDetails" class="row g-3 mt-2" style="display: none;">
											<div class="col-md-6">
												<label class="form-label">Color of Amniotic Liquid</label>
												<select class="form-control" name="amniotic_color">
													<option value="">Select</option>
													<option>Clear</option>
													<option>Meconium</option>
													<option>Blood</option>
												</select>
											</div>
											<div class="col-md-6">
												<label class="form-label">Date & Time of Membrane Rupture</label>
												<input type="datetime-local" class="form-control" name="rupture_time">
											</div>
											<div class="col-md-6">
												<label class="form-label">Odor of Amniotic Liquid</label>
												<select class="form-control" name="amniotic_odor">
													<option value="">Select</option>
													<option>Normal / None</option>
													<option>Foul / Offensive</option>
													<option>Meconium Odor</option>
												</select>
											</div>
											<div class="col-md-6">
												<label class="form-label">Quantity of Amniotic Liquid</label>
												<select class="form-control" name="amniotic_quantity">
													<option value="">Select</option>
													<option>Normal</option>
													<option>Hydraminius</option>
													<option>Oligaminius</option>
												</select>
											</div>
										</div>

										<!-- Pelvic Examination -->
										<div class="col-12 mt-3"><strong>Pelvic Examination</strong></div>
										<div class="col-md-6">
											<label class="form-label">Inspection</label>
											<input type="text" class="form-control" name="inspection">
										</div>
										<div class="col-md-6">
											<label class="form-label">Observe the Subpubic Angle</label>
											<input type="text" class="form-control" name="subpubic">
										</div>

										<!-- Vaginal Exams -->
										<div class="col-12 mt-3"><strong>Vaginal Exams</strong></div>
										<div class="col-md-6">
											<label class="form-label">Cervical Position</label>
											<select class="form-control" name="cervical_position">
												<option value="">Select</option>
												<option>Anterior</option>
												<option>Mid-position</option>
												<option>Posterior</option>
											</select>
										</div>
										<div class="col-md-6">
											<label class="form-label">Head Descent (0-5)</label>
											<input type="number" class="form-control" name="head_descent" min="0"
												max="5">
										</div>
										<div class="col-md-6">
											<label class="form-label">Cervical Consistency</label>
											<select class="form-control" name="cervical_consistency">
												<option value="">Select</option>
												<option>Soft</option>
												<option>Medium</option>
												<option>Firm</option>
											</select>
										</div>
										<div class="col-md-6">
											<label class="form-label">Molding / Caput Formation (0-3)</label>
											<input type="number" class="form-control" name="molding" min="0" max="3">
										</div>
										<div class="col-md-6">
											<label class="form-label">Cervical Dilatation (cm)</label>
											<input type="number" class="form-control" name="dilatation" step="0.1">
										</div>
										<div class="col-md-6">
											<label class="form-label">Sacral Promontory</label>
											<input type="text" class="form-control" name="promontory">
										</div>
										<div class="col-md-6">

											<label class="form-label">Foetus Presentation</label>
											<select class="form-control" name="foetus_presentation">
												<option value="">Select</option>
												<option>Cephalique</option>
												<option>Siege</option>
												<option>Transverse</option>
												<option>Other</option>
											</select>
											<!-- <input type="text" class="form-control" name="foetus_presentation"> -->
										</div>
										<div class="col-md-6">
											<label class="form-label">Coccygeal Mobility</label>
											<select class="form-control" name="coccygeal_mobility">
												<option value="">Select</option>
												<option>Mobile</option>
												<option>Immobile</option>
											</select>
										</div>
									</div>
								</form>
							</div>

							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
								<button type="submit" form="examForm" class="btn btn-success">Save</button>
							</div>
						</div>
					</div>
				</div>

				<!-- Bootstrap JS -->
				<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
				<!-- gynecological -->
				<script>
					const examForm = document.getElementById('examForm');
					const examTableBody = document.querySelector('#examTable tbody');
					const membranesSelect = document.getElementById('membranesSelect');
					const ruptureDetails = document.getElementById('ruptureDetails');
					const modal = document.getElementById('examModal');
					const modalInstance = new bootstrap.Modal(modal);

					// Show/hide rupture details
					membranesSelect.addEventListener('change', () => {
						ruptureDetails.style.display = membranesSelect.value === 'Ruptured' ? 'flex' : 'none';
					});

					// Add row to table on save
					examForm.addEventListener('submit', (e) => {
						e.preventDefault();
						const formData = new FormData(examForm);
						const rowNumber = examTableBody.rows.length + 1;

						const newRow = `
					<tr>
						<td><input type="checkbox"></td>
						<td>${rowNumber}</td>
						<td>${formData.get('sfh')}</td>
						<td>${formData.get('fhr')}</td>
						<td>${formData.get('duration')}</td>
						<td>${formData.get('num10')}</td>
						<td>${formData.get('membranes')}</td>
						<td><button class="btn btn-sm btn-outline-primary">Edit</button></td>
					</tr>
					`;

						examTableBody.insertAdjacentHTML('beforeend', newRow);
						examForm.reset();
						ruptureDetails.style.display = 'none';
						modalInstance.hide();
					});
				</script>
				<!-- Card -->
				<div class="card mb-3">
					<div class="card-header d-flex justify-content-between align-items-center">
						<h6 class="mb-0">Maternity Surveillance</h6>
						<button id="addSurvBtn" class="btn btn-sm btn-primary" data-bs-toggle="modal"
							data-bs-target="#survModal">
							Add Row
						</button>
					</div>
					<div class="card-body">
						<table class="table table-bordered table-sm text-center" id="survTable">
							<thead>
								<tr>
									<th><input type="checkbox" /></th>
									<th>No.</th>
									<th>Done On</th>
									<th>Blood Pressure (Sys)</th>
									<th>Blood Pressure (Dia)</th>
									<th>Temperature (°C)</th>
									<th>Heart Rate / Pulse</th>
									<th>State of Membranes</th>
									<th>Actions</th>
								</tr>
							</thead>
							<tbody></tbody>
						</table>
					</div>
				</div>

				<!-- Modal -->
				<div class="modal fade" id="survModal" tabindex="-1" aria-labelledby="survModalLabel"
					aria-hidden="true">
					<div class="modal-dialog modal-xl modal-dialog-scrollable">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="survModalLabel">Add Maternity Surveillance Record</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
							</div>

							<div class="modal-body">
								<form id="survForm">
									<div class="row g-3">
										<div class="col-md-4">
											<label class="form-label">Done On</label>
											<input type="datetime-local" class="form-control" name="done_on">
										</div>
										<div class="col-md-4">
											<label class="form-label">Blood Pressure (Systolic)</label>
											<input type="number" class="form-control" name="bp_sys" placeholder="mmHg">
										</div>
										<div class="col-md-4">
											<label class="form-label">Blood Pressure (Diastolic)</label>
											<input type="number" class="form-control" name="bp_dia" placeholder="mmHg">
										</div>
										<div class="col-md-4">
											<label class="form-label">Temperature (°C)</label>
											<input type="number" step="0.1" class="form-control" name="temp"
												placeholder="e.g. 37.2">
										</div>
										<div class="col-md-4">
											<label class="form-label">Heart Rate / Pulse</label>
											<input type="number" class="form-control" name="pulse" placeholder="bpm">
										</div>

										<div class="col-md-4">
											<label class="form-label">State of Membranes</label>
											<select class="form-control" name="membranes" id="membranesSelect2">
												<option value="">Select</option>
												<option value="Intact">Intact</option>
												<option value="Ruptured">Ruptured</option>
											</select>
										</div>
									</div>

									<!-- Hidden rupture details -->
									<div id="ruptureDetails2" class="row g-3 mt-2" style="display: none;">
										<div class="col-md-6">
											<label class="form-label">Color of Amniotic Liquid</label>
											<select class="form-control" name="amniotic_color">
												<option value="">Select</option>
												<option>Clear</option>
												<option>Meconium</option>
												<option>Blood</option>
											</select>
										</div>
										<div class="col-md-6">
											<label class="form-label">Date & Time of Membrane Rupture</label>
											<input type="datetime-local" class="form-control" name="rupture_time">
										</div>
										<div class="col-md-6">
											<label class="form-label">Odor of Amniotic Liquid</label>
											<select class="form-control" name="amniotic_odor">
												<option value="">Select</option>
												<option>Normal / None</option>
												<option>Foul / Offensive</option>
												<option>Meconium Odor</option>
											</select>
										</div>
										<div class="col-md-6">
											<label class="form-label">Quantity of Amniotic Liquid</label>
											<select class="form-control" name="amniotic_quantity">
												<option value="">Select</option>
												<option>Normal</option>
												<option>Hydraminius</option>
												<option>Oligaminius</option>
											</select>
										</div>
									</div>
								</form>
							</div>

							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
								<button type="submit" form="survForm" class="btn btn-success">Save</button>
							</div>
						</div>
					</div>
				</div>

				<!-- Bootstrap JS -->
				<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

				<script>
					const survForm = document.getElementById('survForm');
					const survTableBody = document.querySelector('#survTable tbody');
					const membranesSelect2 = document.getElementById('membranesSelect2');
					const ruptureDetails2 = document.getElementById('ruptureDetails2');
					const survModal = document.getElementById('survModal');
					const survModalInstance = new bootstrap.Modal(survModal);

					// show/hide rupture fields
					membranesSelect2.addEventListener('change', () => {
						ruptureDetails2.style.display = membranesSelect2.value === 'Ruptured' ? 'flex' : 'none';
					});

					// add row
					survForm.addEventListener('submit', (e) => {
						e.preventDefault();
						const formData = new FormData(survForm);
						const rowNumber = survTableBody.rows.length + 1;

						const newRow = `
	  <tr>
		<td><input type="checkbox"></td>
		<td>${rowNumber}</td>
		<td>${formData.get('done_on') || ''}</td>
		<td>${formData.get('bp_sys') || ''}</td>
		<td>${formData.get('bp_dia') || ''}</td>
		<td>${formData.get('temp') || ''}</td>
		<td>${formData.get('pulse') || ''}</td>
		<td>${formData.get('membranes') || ''}</td>
		<td><button class="btn btn-sm btn-outline-primary">Edit</button></td>
	  </tr>
	`;

						survTableBody.insertAdjacentHTML('beforeend', newRow);
						survForm.reset();
						ruptureDetails2.style.display = 'none';
						survModalInstance.hide();
					});
				</script>

			</div>
		</div>
		<script>
			function addRow(tableId) {
				const table = document.getElementById(tableId);
				const tbody = table.querySelector('tbody');

				const newRow = document.createElement('tr');
				const colCount = table.querySelector('thead tr').children.length;

				const keysMap = {
					gyneTable: ['gyne_no', 'sfh', 'fhr', 'duration', 'number_in_10', 'measurement_time'],
					maternityTable: ['mat_no', 'done_on', 'bp_systolic', 'bp_diastolic', 'temperature', 'pulse']
				};
				const keys = keysMap[tableId];

				for (let i = 0; i < colCount; i++) {
					const td = document.createElement('td');
					const input = document.createElement('input');
					input.className = 'form-control autosave';  // Add autosave class here
					input.dataset.field = keys[i];              // Add data-field attribute here

					// Set input types based on column and table
					if (tableId === 'gyneTable' && i === 5) {
						input.type = 'datetime-local';
						input.name = 'measurement_time[]';
					} else if (tableId === 'maternityTable' && i === 1) {
						input.type = 'datetime-local';
						input.name = 'done_on[]';
					} else {
						input.type = i === 0 || i === 4 || i === 2 || i === 3 || i === 5 ? 'number' : 'text';
						input.name = '';
					}

					td.appendChild(input);
					newRow.appendChild(td);
				}
				tbody.appendChild(newRow);

				// Re-bind autosave event listeners on the new inputs
				bindAutosaveListeners();

				updateTableJsonFields();
			}

		</script>

		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Comments</span>
		</div>

		<!-- Comment -->
		<div class="card-body">
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label">Add a comment</label>
					<textarea class="form-control autosave" data-field="maternity_comment"
						rows="3"><?= htmlspecialchars($labor['maternity_comment'] ?? '') ?></textarea>
				</div>
			</div>
		</div>
</body>

</html>
<script>
	function extractTableData(tableId) {
		const rows = [];
		const table = document.getElementById(tableId);
		if (!table) return [];

		const tbody = table.querySelector('tbody');
		if (!tbody) return [];

		// Keys mapping per table and columns
		const keysMap = {
			gyneTable: ['gyne_no', 'sfh', 'fhr', 'duration', 'number_in_10', 'measurement_time', 'pelvic_examination'],
			maternityTable: ['mat_no', 'done_on', 'bp_systolic', 'bp_diastolic', 'temperature', 'pulse']
		};

		const keys = keysMap[tableId];
		if (!keys) return [];

		for (const row of tbody.rows) {
			const rowData = {};
			const cells = Array.from(row.cells);

			cells.forEach((cell, i) => {
				const input = cell.querySelector('input');
				let value = '';

				if (input) {
					value = input.value.trim();
				} else {
					value = cell.textContent.trim();
				}

				if (keys[i]) {
					rowData[keys[i]] = value;
				}
			});

			// Ignore empty rows (all fields blank)
			if (Object.values(rowData).some(value => value !== '')) {
				rows.push(rowData);
			}
		}
		return rows;
	}


	function updateTableJsonFields() {
		const gyneData = extractTableData('gyneTable');
		const maternityData = extractTableData('maternityTable');

		const gyneInput = document.getElementById('gyne_exam_json');
		const maternityInput = document.getElementById('maternity_surveillance_json');

		if (gyneInput) {
			gyneInput.value = JSON.stringify(gyneData);
			gyneInput.dispatchEvent(new Event('blur'));
		}

		if (maternityInput) {
			maternityInput.value = JSON.stringify(maternityData);
			maternityInput.dispatchEvent(new Event('blur'));
		}
	}

	document.addEventListener('input', (e) => {
		if (e.target.closest('#gyneTable') || e.target.closest('#maternityTable')) {
			updateTableJsonFields();
		}
	});

	function addRow(tableId) {
		const table = document.getElementById(tableId);
		const tbody = table.querySelector('tbody');

		const newRow = document.createElement('tr');
		const colCount = table.querySelector('thead tr').children.length;

		for (let i = 0; i < colCount; i++) {
			const td = document.createElement('td');
			const input = document.createElement('input');
			input.className = 'form-control';

			// Set input types based on column and table
			if (tableId === 'gyneTable' && i === 5) {
				input.type = 'datetime-local';
				input.name = 'measurement_time[]';
			} else if (tableId === 'maternityTable' && i === 1) {
				input.type = 'datetime-local';
				input.name = 'done_on[]';
			} else {
				input.type = i === 0 || i === 4 || i === 2 || i === 3 || i === 5 ? 'number' : 'text';
				input.name = '';
			}

			td.appendChild(input);
			newRow.appendChild(td);
		}
		tbody.appendChild(newRow);
	}
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {

	// ========== 1. Generic Conditional Fields ==========
	function setupConditionalFields() {
		document.querySelectorAll('.show-conditional').forEach(select => {
			const targetId = select.dataset.target;
			const target = document.getElementById(targetId);
			if (!target) return;

			const input = target.querySelector('input, select, textarea');

			function toggleVisibility() {
				if (select.value === 'yes') {
					target.style.display = 'block';
				} else {
					target.style.display = 'none';
					if (input) {
						input.value = ''; // Clear input when hidden
						input.dispatchEvent(new Event('input')); // Trigger autosave if needed
					}
				}
			}

			select.addEventListener('change', toggleVisibility);
			toggleVisibility(); // Run once on page load
		});
	}
	setupConditionalFields();


	// ========== 2. Alcohol/Tobacco Comment Toggle ==========
	const alcoholSelect = document.getElementById('alcohol_tobacco');
	const commentGroup = document.getElementById('alcohol_tobacco_comment_group');

	if (alcoholSelect && commentGroup) {
		function toggleComment() {
			commentGroup.style.display = (alcoholSelect.value === 'yes') ? 'block' : 'none';
		}
		alcoholSelect.addEventListener('change', toggleComment);
		toggleComment();
	}


	// ========== 3. Family Planning Method Toggle ==========
	const familyPlanningSelect = document.getElementById('family_planning');
	const whichMethodContainer = document.getElementById('which_method_container');

	if (familyPlanningSelect && whichMethodContainer) {
		function toggleWhichMethod() {
			whichMethodContainer.style.display = (familyPlanningSelect.value === 'yes') ? 'block' : 'none';
		}
		familyPlanningSelect.addEventListener('change', toggleWhichMethod);
		toggleWhichMethod();
	}


	// ========== 4. Auto-set "Done On" Datetime ==========
	const doneOnInput = document.querySelector('input[name="done_on"]');
	if (doneOnInput) {
		const now = new Date();
		const localDatetime = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
			.toISOString()
			.slice(0, 16);
		doneOnInput.value = localDatetime;
	}

});
</script>

