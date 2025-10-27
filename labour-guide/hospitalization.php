<?php
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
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
			background: #f7f7f7;
		}

		.add-row-btn {
			margin-top: 10px;
			background: #007bff;
			color: #fff;
			border: none;
			padding: 6px 12px;
			cursor: pointer;
			border-radius: 4px;
		}

		.add-row-btn:hover {
			background: #0056b3;
		}
	</style>
</head>

<body>
	<?php
	// 1. Get today’s date in SQL format
	$date_sql = date('Y-m-d');
	$ind_id = 9; // Fixed index for plaintes
	
	// 2. Consultation acts for today
	$consSql = "SELECT orders.item, acts.act  
              FROM orders
              JOIN acts ON orders.item = acts.act_id
              WHERE orders.client_id = ? 
                AND orders.type = 'consultation'
                AND DATE(orders.date) = ?";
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
		<input type="hidden" id="date_sql" value="<?= htmlspecialchars($date_sql) ?>">

		<div class="card mb-4">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span>Hospitalization</span>
			</div>
			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">Consultation Type *</label>
						<input type="text" class="form-control" value="<?= htmlspecialchars($cons['act'] ?? '') ?>"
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
							readonly><?= htmlspecialchars($plaintes['plainte'] ?? '') ?></textarea>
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

					<div class="col-md-6" id="alcohol_tobacco_comment_group" style="display:none;">
						<label class="form-label">Alcohol and Tobacco Consumption Comment</label>
						<textarea class="form-control autosave" rows="3" id="alcohol_tobacco_comment"
							data-field="alcohol_tobacco_comment"><?= htmlspecialchars($labor['alcohol_tobacco_comment'] ?? '') ?></textarea>
					</div>

					<div class="col-md-6">
						<label class="form-label">STI Screening</label>
						<select class="form-control autosave" data-field="sti_screening">
							<option value="">-- Select --</option>
							<option value="positive" <?= ($labor['sti_screening'] ?? '') === 'positive' ? 'selected' : '' ?>>Positive
							</option>
							<option value="negative" <?= ($labor['sti_screening'] ?? '') === 'no' ? 'selected' : '' ?>>
								Negative
							</option>
							<option value="not done" <?= ($labor['sti_screening'] ?? '') === 'not done' ? 'selected' : '' ?>>Not Done</option>
							<option value="not applicable" <?= ($labor['sti_screening'] ?? '') === 'not applicable' ? 'selected' : '' ?>>Not Applicable</option>
						</select>
					</div>

					<div class="col-md-6">
						<label class="form-label">Hepatitis Status</label>
						<select class="form-control autosave" data-field="hepatitis_status">
							<option value="">-- Select --</option>
							<option value="positive" <?= ($labor['hepatitis_status'] ?? '') === 'positive' ? 'selected' : '' ?>>Positive
							</option>
							<option value="negative" <?= ($labor['hepatitis_status'] ?? '') === 'negative' ? 'selected' : '' ?>>Negative
							</option>
							<option value="unknown" <?= ($labor['hepatitis_status'] ?? '') === 'unknown' ? 'selected' : '' ?>>Unknown</option>
						</select>
					</div>
					<div class="col-md-6">
						<label for="any_allergy" class="form-label">Any Allergy?</label>
						<select id="any_allergy" class="form-control autosave show-conditional" data-field="any_allergy"
							data-target="which_allergy_container">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['any_allergy'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['any_allergy'] ?? '') === 'no' ? 'selected' : '' ?>>No</option>
						</select>
					</div>
					<div class="col-md-6">
						<label for="hbv_result" class="form-label">HBV Result <span class="text-danger">*</span></label>
						<select id="hbv_result" class="form-control autosave" data-field="hbv_result">
							<option value="">-- Select --</option>
							<option value="positive" <?= ($labor['hbv_result'] ?? '') === 'positive' ? 'selected' : '' ?>>
								Positive</option>
							<option value="negative" <?= ($labor['hbv_result'] ?? '') === 'negative' ? 'selected' : '' ?>>
								Negative</option>
							<option value="not done" <?= ($labor['hbv_result'] ?? '') === 'not done' ? 'selected' : '' ?>>
								Not done</option>
						</select>
					</div>
					<div class="col-md-6" id="which_allergy_container" style="display:none;">
						<label for="which_allergy" class="form-label">If Yes, Which?</label>
						<input type="text" id="which_allergy" class="form-control autosave" data-field="which_allergy"
							value="<?= htmlspecialchars($labor['which_allergy'] ?? '') ?>"
							placeholder="Specify the allergy">
					</div>
					<div class="col-md-6">
						<label for="family_planning" class="form-label">Any Family Planning Methods?</label>
						<select id="family_planning" class="form-control autosave show-conditional"
							data-field="family_planning" data-target="which_method_container">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['family_planning'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['family_planning'] ?? '') === 'no' ? 'selected' : '' ?>>No
							</option>
						</select>
					</div>

					<div class="col-md-6" id="which_method_container" style="display:none;">
						<label for="which_method" class="form-label">If Yes, Which Method?</label>
						<select id="which_method" class="form-control autosave" data-field="which_method">
							<option value="">-- Select --</option>
							<option value="pills" <?= ($labor['which_method'] ?? '') === 'pills' ? 'selected' : '' ?>>Pills
							</option>
							<option value="implants" <?= ($labor['which_method'] ?? '') === 'implants' ? 'selected' : '' ?>>Implants</option>
							<option value="cycle beads" <?= ($labor['which_method'] ?? '') === 'cycle beads' ? 'selected' : '' ?>>Cycle beads</option>
							<option value="injectables" <?= ($labor['which_method'] ?? '') === 'injectables' ? 'selected' : '' ?>>Injectables</option>
							<option value="IUD" <?= ($labor['which_method'] ?? '') === 'IUD' ? 'selected' : '' ?>>IUD
							</option>
							<option value="natural method" <?= ($labor['which_method'] ?? '') === 'Natural Method' ? 'selected' : '' ?>>Natural Method</option>
							<option value="Condom" <?= ($labor['which_method'] ?? '') === 'Condom' ? 'selected' : '' ?>>
								Condom</option>
							<option value="CCV" <?= ($labor['which_method'] ?? '') === 'CCV' ? 'selected' : '' ?>>CCV
							</option>
							<option value="LAM" <?= ($labor['which_method'] ?? '') === 'LAM' ? 'selected' : '' ?>>LAM
							</option>
							<option value="others" <?= ($labor['which_method'] ?? '') === 'others' ? 'selected' : '' ?>>
								Others</option>
						</select>
					</div>


				</div>
			</div>
		</div>

		<!-- ================== ALLERGY & HBV ================== -->
		<div class="card mb-4">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span>Physical Exam</span>
			</div>
			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label for="temperature" class="form-label">Temperature</label>
						<input type="text" id="" class="form-control autosave" data-field="temperature"
							value="<?= htmlspecialchars($labor['temperature'] ?? '') ?>">

					</div>
					<div class="col-md-6">
						<label for="Inspection">Inspection (Hair to Toes)</label>
						<textarea class="form-control autosave" data-field="inspection" name="observations" rows="2"
						<?= htmlspecialchars($labor['inspection'] ?? '') ?>	
						placeholder="Enter your inspection here..."></textarea>

	
					</div>

					<div class="col-md-6">
						<label for="Respiratory Rate" class="form-label">Respiratory Rate</label>
						<input type="text" id="" class="form-control autosave" data-field="respiratory_rate"
						value="<?= htmlspecialchars($labor['respiratory_rate'] ?? '') ?>">
					</div>
					<div class="col-md-6">
						<label for="Other Observations">Other Observations</label>
						<textarea class="form-control autosave" data-field="other_observations" name="observations" rows="2"
						value="<?= htmlspecialchars($labor['other_observations'] ?? '') ?>"
							placeholder="Enter your Other Observations here...">

						</textarea>
					</div>
					<div class="col-md-6">
						<label for="SPO2" class="form-label">SPO2</label>
						<input type="text" id="" class="form-control autosave" data-field="spo2" 
						value="<?= htmlspecialchars($labor['spo2'] ?? '') ?>">
					</div>
					<div class="col-md-6">
						<label for="General state" class="form-label">General state</label>
						<input type="text" id="" class="form-control autosave" data-field="general_state"
							value="<?= htmlspecialchars($labor['general_state'] ?? '') ?>">
					</div>
				</div>
			</div>
		</div>



		<!-- ================== GYNE EXAMS ================== -->
		<div class="card mb-3">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h6 class="mb-0">Gynecological Exams</h6>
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
				<button id="addExamBtn" class="btn btn-sm btn-primary" data-bs-toggle="modal"
					data-bs-target="#examModal">Add Row</button>
			</div>
		</div>

		<!-- Gyne Modal -->
		<div class="modal fade" id="examModal" tabindex="-1" aria-labelledby="examModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="examModalLabel">Add Gynecological Exam</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
					</div>
					<div class="modal-body">
						<form id="examForm">
							<div class="row g-3">
								<div class="col-md-6">
									<label class="form-label">SFH</label>
									<input type="text" class="form-control autosave" name="sfh">
								</div>
								<div class="col-md-6">
									<label class="form-label">FHR</label>
									<input type="text" class="form-control autosave" name="fhr">
								</div>

								<div class="col-12 mt-3"><strong>Uterine Contractions</strong></div>
								<div class="col-md-6">
									<label class="form-label">Duration of each (Seconds)</label>
									<input type="number" class="form-control autosave" name="duration">
								</div>
								<div class="col-md-6">
									<label class="form-label">Number in 10 Minutes</label>
									<input type="number" class="form-control autosave" name="num10">
								</div>

								<div class="col-12 mt-3"><strong>State of Membranes</strong></div>
								<div class="col-md-6">
									<label class="form-label">State</label>
									<select class="form-control autosave" name="membranes" id="membranesSelect">
										<option value="">Select</option>
										<option value="Intact">Intact</option>
										<option value="Ruptured">Ruptured</option>
									</select>
								</div>

								<div id="ruptureDetails" class="row g-3 mt-2" style="display:none;">
									<div class="col-md-6">
										<label class="form-label">Color of Amniotic Liquid</label>
										<select class="form-control autosave" name="amniotic_color">
											<option value="">Select</option>
											<option>Clear</option>
											<option>Meconium</option>
											<option>Blood</option>
										</select>
									</div>
									<div class="col-md-6">
										<label class="form-label">Date & Time of Membrane Rupture</label>
										<input type="datetime-local" class="form-control autosave" name="rupture_time">
									</div>
									<div class="col-md-6">
										<label class="form-label">Odor of Amniotic Liquid</label>
										<select class="form-control autosave" name="amniotic_odor">
											<option value="">Select</option>
											<option>Normal / None</option>
											<option>Foul / Offensive</option>
											<option>Meconium Odor</option>
										</select>
									</div>
									<div class="col-md-6">
										<label class="form-label">Quantity of Amniotic Liquid</label>
										<select class="form-control autosave" name="amniotic_quantity">
											<option value="">Select</option>
											<option>Normal</option>
											<option>Hydraminius</option>
											<option>Oligaminius</option>
										</select>
									</div>
								</div>

								<div class="col-12 mt-3"><strong>Pelvic Examination</strong></div>
								<div class="col-md-6">
									<label class="form-label">Inspection</label>
									<input type="text" class="form-control autosave" name="inspection">
								</div>
								<div class="col-md-6">
									<label class="form-label">Observe the Subpubic Angle</label>
									<input type="text" class="form-control autosave" name="subpubic">
								</div>

								<div class="col-12 mt-3"><strong>Vaginal Exams</strong></div>
								<div class="col-md-6">
									<label class="form-label">Cervical Position</label>
									<select class="form-control autosave" name="cervical_position">
										<option value="">Select</option>
										<option>Anterior</option>
										<option>Mid</option>
										<option>Posterior</option>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Head Descent (0-5)</label>
									<input type="number" class="form-control autosave" name="head_descent" min="0" max="5">
								</div>
								<div class="col-md-6">
									<label class="form-label">Cervical Consistency</label>
									<select class="form-control autosave" name="cervical_consistency">
										<option value="">Select</option>
										<option>Soft</option>
										<option>Medium</option>
										<option>Firm</option>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Molding / Caput Formation (0-3)</label>
									<input type="number" class="form-control autosave" name="molding" min="0" max="3">
								</div>
								<div class="col-md-6">
									<label class="form-label">Cervical Dilatation (cm)</label>
									<input type="number" class="form-control autosave" name="dilatation" step="0.1">
								</div>
								<div class="col-md-6">
									<label class="form-label">Sacral Promontory</label>
									<input type="text" class="form-control autosave" name="promontory">
								</div>
								<div class="col-md-6">
									<label class="form-label">Foetus Presentation</label>
									<select class="form-control autosave" name="foetus_presentation" id="foetus_presentation">
										<option value="">Select</option>
										<option value="Cephalique">Cephalique</option>
										<option value="Siege">Siege</option>
										<option value="Transverse">Transverse</option>
										<option value="Other">Other</option>
									</select>
								</div>

								<div class="col-md-6" id="specify_presentation_container" style="display: none;">
									<label class="form-label">Specify Presentation</label>
									<input type="text" class="form-control autosave" name="specify_presentation">
								</div>

								<div class="col-md-6">
									<label class="form-label">Coccygeal Mobility</label>
									<select class="form-control autosave" name="coccygeal_mobility">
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
						<button type="submit" form="examForm" class="btn btn-success"
							data-bs-dismiss="modal">Save</button>
					</div>
				</div>
			</div>
		</div>

		<!-- ================== MATERNITY SURVEILLANCE ================== -->
		<div class="card mb-3">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h6 class="mb-0">Maternity Surveillance</h6>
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
				<button id="addSurvBtn" class="btn btn-sm btn-primary" data-bs-toggle="modal"
					data-bs-target="#survModal">Add Row</button>
			</div>
		</div>

		<!-- Surveillance Modal -->
		<div class="modal fade" id="survModal" tabindex="-1" aria-labelledby="survModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="survModalLabel">Add Maternity Surveillance Record</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
					</div>

					<div class="modal-body">
						<form id="survForm">
							<div class="row g-3">
								<!-- ===================== VITALS ===================== -->
								<div class="col-md-4">
									<label class="form-label">Done On</label>
									<input type="datetime-local" class="form-control autosave" name="done_on">
								</div>
								<div class="col-md-4">
									<label class="form-label">Blood Pressure (Systolic)</label>
									<input type="number" class="form-control autosave" name="bp_sys" placeholder="mmHg">
								</div>
								<div class="col-md-4">
									<label class="form-label">Blood Pressure (Diastolic)</label>
									<input type="number" class="form-control autosave" name="bp_dia" placeholder="mmHg">
								</div>
								<div class="col-md-4">
									<label class="form-label">Temperature (°C)</label>
									<input type="number" step="0.1" class="form-control autosave" name="temp"
										placeholder="e.g. 37.2">
								</div>
								<div class="col-md-4">
									<label class="form-label">Heart Rate / Pulse</label>
									<input type="number" class="form-control autosave" name="pulse" placeholder="bpm">
								</div>
								<div class="col-md-4">
									<label class="form-label">FHR</label>
									<input type="number" class="form-control autosave" name="fhr" placeholder="fhr">
								</div>

								<!-- ===================== STATE OF MEMBRANES ===================== -->
								<div class="card-header mt-3">
									<h6 class="mb-0">State of Membranes</h6>
								</div>

								<div class="col-md-4">
									<label class="form-label">State of Membranes</label>
									<select class="form-control autosave" name="membranes" id="membranesSelect2">
										<option value="">Select</option>
										<option value="Intact">Intact</option>
										<option value="Ruptured">Ruptured</option>
									</select>
								</div>
							</div>

							<!-- Rupture Details -->
							<div id="ruptureDetails2" class="row g-3 mt-2" style="display:none;">
								<div class="col-md-6">
									<label class="form-label">Color of Amniotic Liquid</label>
									<select class="form-control autosave" name="amniotic_color">
										<option value="">Select</option>
										<option>Clear</option>
										<option>Meconium</option>
										<option>Blood</option>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Date & Time of Membrane Rupture</label>
									<input type="datetime-local" class="form-control autosave" name="rupture_time">
								</div>
								<div class="col-md-6">
									<label class="form-label">Odor of Amniotic Liquid</label>
									<select class="form-control autosave" name="amniotic_odor">
										<option value="">Select</option>
										<option>Normal / None</option>
										<option>Foul / Offensive</option>
										<option>Meconium Odor</option>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Quantity of Amniotic Liquid</label>
									<select class="form-control autosave" name="amniotic_quantity">
										<option value="">Select</option>
										<option>Normal</option>
										<option>Hydraminius</option>
										<option>Oligaminius</option>
									</select>
								</div>
							</div>

							<!-- ===================== VAGINAL EXAMS ===================== -->
							<div class="card-header mt-4">
								<h6 class="mb-0">Vaginal Exams</h6>
							</div>

							<div class="row g-3 mt-2">
								<div class="col-md-4">
									<label class="form-label">Molding / Caput Formation (0–3)</label>
									<input type="number" class="form-control autosave" name="molding" min="0" max="3"
										placeholder="0–3">
								</div>
								<div class="col-md-4">
									<label class="form-label">Head Descent (0–5)</label>
									<input type="number" class="form-control autosave" name="head_descent" min="0" max="5"
										placeholder="0–5">
								</div>
								<div class="col-md-4">
									<label class="form-label">Cervical Dilation (cm)</label>
									<input type="number" class="form-control autosave" name="cervical_dilation" step="0.5"
										placeholder="cm">
								</div>
							</div>

							<!-- ===================== UTERINE CONTRACTIONS ===================== -->
							<div class="card-header mt-4">
								<h6 class="mb-0">Uterine Contractions</h6>
							</div>

							<div class="row g-3 mt-2">
								<div class="col-md-4">
									<label class="form-label">Duration of each (seconds)</label>
									<input type="number" class="form-control autosave" name="contraction_duration"
										placeholder="e.g. 40">
								</div>
								<div class="col-md-4">
									<label class="form-label">Number in 10 Minutes</label>
									<input type="number" class="form-control autosave" name="contraction_frequency"
										placeholder="e.g. 3">
								</div>
							</div>

							<!-- ===================== OBSERVATION ONLY ===================== -->
							<div class="card-header mt-4">
								<h6 class="mb-0">Observation Only</h6>
							</div>

							<div class="row g-3 mt-2">
								<div class="col-md-12">
									<label class="form-label">Observations / Notes</label>
									<textarea class="form-control autosave" name="observations" rows="3"
										placeholder="Enter your observations here..."></textarea>
								</div>
							</div>

						</form>
					</div>

					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" form="survForm" class="btn btn-success"
							data-bs-dismiss="modal">Save</button>
					</div>
				</div>
			</div>
		</div>

		<!-- Comments -->
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Comments</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label">Add a comment</label>
					<textarea class="form-control autosave" data-field="maternity_comment"
						rows="3"><?= htmlspecialchars($labor['maternity_comment'] ?? '') ?></textarea>
				</div>
			</div>
		</div>
	</div>

	<!-- Bootstrap JS (single include) -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

	<script>
		/* ===========================================================
		   LocalStorage helpers (namespaced per patient)
		   =========================================================== */
		const patientId = document.getElementById('patient_id')?.value || 'unknown';
		const dateSql = document.getElementById('date_sql')?.value || '';

		const keyGyne = (pid) => `gyneExams::${pid}`;
		const keySurv = (pid) => `maternitySurv::${pid}`;

		const getJson = (key) => {
			try { return JSON.parse(localStorage.getItem(key)) || []; }
			catch { return []; }
		};
		const setJson = (key, value) => localStorage.setItem(key, JSON.stringify(value));

		/* ===========================================================
		   DOM refs – Gyne
		   =========================================================== */
		const examForm = document.getElementById('examForm');
		const examTableBody = document.querySelector('#examTable tbody');
		const membranesSelect = document.getElementById('membranesSelect');
		const ruptureDetails = document.getElementById('ruptureDetails');
		const examModalEl = document.getElementById('examModal');
		const examModal = new bootstrap.Modal(examModalEl);
		const examTitleEl = document.getElementById('examModalLabel');
		const addExamBtn = document.getElementById('addExamBtn');

		/* ===========================================================
		   DOM refs – Surveillance
		   =========================================================== */
		const survForm = document.getElementById('survForm');
		const survTableBody = document.querySelector('#survTable tbody');
		const membranesSelect2 = document.getElementById('membranesSelect2');
		const ruptureDetails2 = document.getElementById('ruptureDetails2');
		const survModalEl = document.getElementById('survModal');
		const survModal = new bootstrap.Modal(survModalEl);
		const survTitleEl = document.getElementById('survModalLabel');
		const addSurvBtn = document.getElementById('addSurvBtn');

		/* ===========================================================
		   Edit state trackers
		   =========================================================== */
		let currentEditGyneId = null;  // stores the item.id if editing, else null
		let currentEditSurvId = null;

		/* ===========================================================
		   Show/hide rupture sections
		   =========================================================== */
		const toggleRuptureDetails = () => ruptureDetails.style.display = (membranesSelect.value === 'Ruptured' ? 'flex' : 'none');
		const toggleRuptureDetails2 = () => ruptureDetails2.style.display = (membranesSelect2.value === 'Ruptured' ? 'flex' : 'none');

		membranesSelect.addEventListener('change', toggleRuptureDetails);
		membranesSelect2.addEventListener('change', toggleRuptureDetails2);

		/* ===========================================================
		   Row builders (with Edit/Delete actions)
		   =========================================================== */
		const gyneRow = (exam, index) => `
  <tr data-id="${exam.id}">
	<td><input type="checkbox"></td>
	<td>${index + 1}</td>
	<td>${exam.sfh ?? ''}</td>
	<td>${exam.fhr ?? ''}</td>
	<td>${exam.duration ?? ''}</td>
	<td>${exam.num10 ?? ''}</td>
	<td>${exam.membranes ?? ''}</td>
	<td class="text-nowrap">
	  <button type="button" class="btn btn-sm btn-outline-primary js-edit-gyne">Edit</button>
	  <button type="button" class="btn btn-sm btn-outline-danger js-delete-gyne">Delete</button>
	</td>
  </tr>`;

		const survRow = (rec, index) => `
  <tr data-id="${rec.id}">
	<td><input type="checkbox"></td>
	<td>${index + 1}</td>
	<td>${rec.done_on ? new Date(rec.done_on).toLocaleString() : ''}</td>
	<td>${rec.bp_sys ?? ''}</td>
	<td>${rec.bp_dia ?? ''}</td>
	<td>${rec.temp ?? ''}</td>
	<td>${rec.pulse ?? ''}</td>
	<td>${rec.membranes ?? ''}</td>
	<td class="text-nowrap">
	  <button type="button" class="btn btn-sm btn-outline-primary js-edit-surv">Edit</button>
	  <button type="button" class="btn btn-sm btn-outline-danger js-delete-surv">Delete</button>
	</td>
  </tr>`;

		/* ===========================================================
		   Renderers
		   =========================================================== */
		function renderGyne() {
			const items = getJson(keyGyne(patientId));
			examTableBody.innerHTML = items.map((x, i) => gyneRow(x, i)).join('');
		}
		function renderSurv() {
			const items = getJson(keySurv(patientId));
			survTableBody.innerHTML = items.map((x, i) => survRow(x, i)).join('');
		}

		/* ===========================================================
		   Helpers to fill/clear forms (Gyne / Surv)
		   =========================================================== */
		function clearGyneForm() {
			examForm.reset();
			toggleRuptureDetails();
		}
		function fillGyneForm(item) {
			examForm.querySelector('[name="sfh"]').value = item.sfh ?? '';
			examForm.querySelector('[name="fhr"]').value = item.fhr ?? '';
			examForm.querySelector('[name="duration"]').value = item.duration ?? '';
			examForm.querySelector('[name="num10"]').value = item.num10 ?? '';
			examForm.querySelector('[name="membranes"]').value = item.membranes ?? '';
			toggleRuptureDetails();
			examForm.querySelector('[name="amniotic_color"]').value = item.amniotic_color ?? '';
			examForm.querySelector('[name="rupture_time"]').value = item.rupture_time ?? '';
			examForm.querySelector('[name="amniotic_odor"]').value = item.amniotic_odor ?? '';
			examForm.querySelector('[name="amniotic_quantity"]').value = item.amniotic_quantity ?? '';
			examForm.querySelector('[name="inspection"]').value = item.inspection ?? '';
			examForm.querySelector('[name="subpubic"]').value = item.subpubic ?? '';
			examForm.querySelector('[name="cervical_position"]').value = item.cervical_position ?? '';
			examForm.querySelector('[name="head_descent"]').value = item.head_descent ?? '';
			examForm.querySelector('[name="cervical_consistency"]').value = item.cervical_consistency ?? '';
			examForm.querySelector('[name="molding"]').value = item.molding ?? '';
			examForm.querySelector('[name="dilatation"]').value = item.dilatation ?? '';
			examForm.querySelector('[name="promontory"]').value = item.promontory ?? '';
			examForm.querySelector('[name="foetus_presentation"]').value = item.foetus_presentation ?? '';
			examForm.querySelector('[name="coccygeal_mobility"]').value = item.coccygeal_mobility ?? '';
		}

		function clearSurvForm() {
			survForm.reset();
			toggleRuptureDetails2();
		}
		function fillSurvForm(item) {
			survForm.querySelector('[name="done_on"]').value = item.done_on ?? '';
			survForm.querySelector('[name="bp_sys"]').value = item.bp_sys ?? '';
			survForm.querySelector('[name="bp_dia"]').value = item.bp_dia ?? '';
			survForm.querySelector('[name="temp"]').value = item.temp ?? '';
			survForm.querySelector('[name="pulse"]').value = item.pulse ?? '';
			survForm.querySelector('[name="membranes"]').value = item.membranes ?? '';
			toggleRuptureDetails2();
			survForm.querySelector('[name="amniotic_color"]').value = item.amniotic_color ?? '';
			survForm.querySelector('[name="rupture_time"]').value = item.rupture_time ?? '';
			survForm.querySelector('[name="amniotic_odor"]').value = item.amniotic_odor ?? '';
			survForm.querySelector('[name="amniotic_quantity"]').value = item.amniotic_quantity ?? '';
		}

		/* ===========================================================
		   Event delegation: Delete + Edit buttons
		   =========================================================== */
		examTableBody.addEventListener('click', (e) => {
			const tr = e.target.closest('tr');
			const id = tr?.getAttribute('data-id');

			// Delete
			if (e.target.closest('.js-delete-gyne')) {
				const items = getJson(keyGyne(patientId)).filter(x => String(x.id) !== String(id));
				setJson(keyGyne(patientId), items);
				renderGyne();
				return;
			}

			// Edit
			if (e.target.closest('.js-edit-gyne')) {
				const items = getJson(keyGyne(patientId));
				const item = items.find(x => String(x.id) === String(id));
				if (!item) return;
				currentEditGyneId = item.id;
				fillGyneForm(item);
				examTitleEl.textContent = 'Edit Gynecological Exam';
				examModal.show();
			}
		});

		survTableBody.addEventListener('click', (e) => {
			const tr = e.target.closest('tr');
			const id = tr?.getAttribute('data-id');

			// Delete
			if (e.target.closest('.js-delete-surv')) {
				const items = getJson(keySurv(patientId)).filter(x => String(x.id) !== String(id));
				setJson(keySurv(patientId), items);
				renderSurv();
				return;
			}

			// Edit
			if (e.target.closest('.js-edit-surv')) {
				const items = getJson(keySurv(patientId));
				const item = items.find(x => String(x.id) === String(id));
				if (!item) return;
				currentEditSurvId = item.id;
				fillSurvForm(item);
				survTitleEl.textContent = 'Edit Maternity Surveillance Record';
				survModal.show();
			}
		});

		/* ===========================================================
		   Add buttons reset to "Add" mode
		   =========================================================== */
		addExamBtn.addEventListener('click', () => {
			currentEditGyneId = null;
			examTitleEl.textContent = 'Add Gynecological Exam';
			clearGyneForm();
		});

		addSurvBtn.addEventListener('click', () => {
			currentEditSurvId = null;
			survTitleEl.textContent = 'Add Maternity Surveillance Record';
			clearSurvForm();
		});

		/* ===========================================================
		   Form Saves (Add or Edit)
		   =========================================================== */
		examForm.addEventListener('submit', (e) => {
			e.preventDefault();
			const fd = new FormData(examForm);

			const item = {
				id: currentEditGyneId ?? Date.now(),
				sfh: fd.get('sfh')?.trim() || null,
				fhr: fd.get('fhr')?.trim() || null,
				duration: fd.get('duration') || null,
				num10: fd.get('num10') || null,
				membranes: fd.get('membranes') || null,

				amniotic_color: fd.get('amniotic_color') || null,
				rupture_time: fd.get('rupture_time') || null,
				amniotic_odor: fd.get('amniotic_odor') || null,
				amniotic_quantity: fd.get('amniotic_quantity') || null,

				inspection: fd.get('inspection')?.trim() || null,
				subpubic: fd.get('subpubic')?.trim() || null,
				cervical_position: fd.get('cervical_position') || null,
				head_descent: fd.get('head_descent') || null,
				cervical_consistency: fd.get('cervical_consistency') || null,
				molding: fd.get('molding') || null,
				dilatation: fd.get('dilatation') || null,
				promontory: fd.get('promontory')?.trim() || null,
				foetus_presentation: fd.get('foetus_presentation')?.trim() || null,
				coccygeal_mobility: fd.get('coccygeal_mobility') || null,
				_date_sql: dateSql
			};

			if (item.membranes !== 'Ruptured') {
				item.amniotic_color = item.rupture_time = item.amniotic_odor = item.amniotic_quantity = null;
			}

			const items = getJson(keyGyne(patientId));
			const idx = items.findIndex(x => String(x.id) === String(item.id));
			if (idx >= 0) items[idx] = item; // update
			else items.push(item);           // add

			setJson(keyGyne(patientId), items);
			renderGyne();

			currentEditGyneId = null;
			clearGyneForm();
			examModal.hide();  // close modal after save
		});

		survForm.addEventListener('submit', (e) => {
			e.preventDefault();
			const fd = new FormData(survForm);

			const rec = {
				id: currentEditSurvId ?? Date.now(),
				done_on: fd.get('done_on') || null,
				bp_sys: fd.get('bp_sys') || null,
				bp_dia: fd.get('bp_dia') || null,
				temp: fd.get('temp') || null,
				pulse: fd.get('pulse') || null,
				membranes: fd.get('membranes') || null,

				amniotic_color: fd.get('amniotic_color') || null,
				rupture_time: fd.get('rupture_time') || null,
				amniotic_odor: fd.get('amniotic_odor') || null,
				amniotic_quantity: fd.get('amniotic_quantity') || null,
				_date_sql: dateSql
			};

			if (rec.membranes !== 'Ruptured') {
				rec.amniotic_color = rec.rupture_time = rec.amniotic_odor = rec.amniotic_quantity = null;
			}

			const items = getJson(keySurv(patientId));
			const idx = items.findIndex(x => String(x.id) === String(rec.id));
			if (idx >= 0) items[idx] = rec; // update
			else items.push(rec);           // add

			setJson(keySurv(patientId), items);
			renderSurv();

			currentEditSurvId = null;
			clearSurvForm();
			survModal.hide(); // close modal after save
		});

		/* ===========================================================
		   Conditional field helpers already in your page
		   =========================================================== */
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
							input.value = '';
							input.dispatchEvent(new Event('input'));
						}
					}
				}
				select.addEventListener('change', toggleVisibility);
				toggleVisibility();
			});
		}

		/* ===========================================================
		   Initial render & UI init
		   =========================================================== */
		document.addEventListener('DOMContentLoaded', () => {
			renderGyne();
			renderSurv();

			// Initialize UI states
			toggleRuptureDetails();
			toggleRuptureDetails2();

			// Existing conditionals
			setupConditionalFields();

			// Alcohol/tobacco comment toggle
			const alcoholSelect = document.getElementById('alcohol_tobacco');
			const commentGroup = document.getElementById('alcohol_tobacco_comment_group');
			function toggleComment() {
				commentGroup.style.display = (alcoholSelect.value === 'yes') ? 'block' : 'none';
			}
			toggleComment();
			alcoholSelect.addEventListener('change', toggleComment);
		});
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
	<script>
		const select = document.getElementById('foetus_presentation');
		const specifyContainer = document.getElementById('specify_presentation_container');

		select.addEventListener('change', function () {
			if (this.value === 'Other') {
				specifyContainer.style.display = 'block';
			} else {
				specifyContainer.style.display = 'none';
			}
		});
	</script>

</body>

</html>