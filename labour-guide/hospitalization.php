<?php
?>
<!DOCTYPE html>
<html lang="en">

<head>
<<<<<<< HEAD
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
						<textarea class="form-control autosave" data-field="other_observations" name="observations"
							rows="2" value="<?= htmlspecialchars($labor['other_observations'] ?? '') ?>"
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
						<div id="examForm">
							<div class="row g-3">
								<div class="col-md-6"> <label class="form-label">SFH</label> <input type="text"
										class="form-control autosave" data-field="sfh"> </div>
								<div class="col-md-6"> <label class="form-label">FHR</label> <input type="text"
										class="form-control autosave" data-field="fhr"> </div>
								<!-- Uterine Contractions -->
								<div class="card-header mt-3 w-100">
									<h6 class="mb-0">Uterine Contractions</h6>
								</div>
								<div class="col-md-6">
									<label class="form-label">Duration (Seconds)</label>
									<input type="number" class="form-control autosave" data-field="contraction_sec">
								</div>
								<div class="col-md-6">
									<label class="form-label">Number in 10 Minutes</label>
									<input type="number" class="form-control autosave" data-field="contraction_min">
								</div>

								<!-- State of Membranes -->
								<div class="card-header mt-4 w-100">
									<h6 class="mb-0">State of Membranes</h6>
								</div>
								<div class="col-md-6">
									<label class="form-label">State</label>
									<select class="form-control autosave" data-field="state_mebrane"
										id="membranesSelect">
										<option value="">Select</option>
										<option value="1">Intact</option>
										<option value="2">Ruptured</option>
									</select>
								</div>

								<div id="ruptureDetails" class="row g-3 mt-2" style="display:none;">
									<div class="col-md-6">
										<label class="form-label">Color of Amniotic Liquid</label>
										<select class="form-control autosave" data-field="colour_amniotic">
											<option value="">Select</option>
											<option value="1">Clear</option>
											<option value="2">Meconium</option>
											<option value="3">Blood</option>
										</select>
									</div>
									<div class="col-md-6">
										<label class="form-label">Date & Time of Membrane Rupture</label>
										<input type="datetime-local" class="form-control autosave"
											data-field="date_time_membrane">
									</div>
									<div class="col-md-6">
										<label class="form-label">Odor of Amniotic Liquid</label>
										<select class="form-control autosave" data-field="odor_amniotic">
											<option value="1">Select</option>
											<option value="2">Normal / None</option>
											<option value="3">Foul / Offensive</option>
											<option value="4">Meconium Odor</option>
										</select>
									</div>
									<div class="col-md-6">
										<label class="form-label">Quantity of Amniotic Liquid</label>
										<select class="form-control autosave" data-field="quantity_amniotic">
											<option value="">Select</option>
											<option value="1">Normal</option>
											<option value="2">Hydraminius</option>
											<option value="3">Oligaminius</option>
										</select>
									</div>
								</div>

								<!-- Pelvic Examination -->
								<div class="card-header mt-4 w-100">
									<h6 class="mb-0">Pelvic Examination</h6>
								</div>
								<div class="col-md-6">
									<label class="form-label">Inspection</label>
									<input type="text" class="form-control autosave" data-field="inspection">
								</div>
								<div class="col-md-6">
									<label class="form-label">Subpubic Angle</label>
									<input type="text" class="form-control autosave" data-field="sub_public_angle">
								</div>

								<!-- Vaginal Exams -->
								<div class="card-header mt-4 w-100">
									<h6 class="mb-0">Vaginal Exams</h6>
								</div>
								<div class="col-md-6">
									<label class="form-label">Cervical Position</label>
									<select class="form-control autosave" data-field="cervical_position">
										<option value="">Select</option>
										<option value="1">Anterior</option>
										<option value="2">Mid</option>
										<option value="3">Posterior</option>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Head Descent (0-5)</label>
									<input type="number" class="form-control autosave" data-field="head_descent" min="0"
										max="5">
								</div>
								<div class="col-md-6">
									<label class="form-label">Cervical Consistency</label>
									<select class="form-control autosave" data-field="cervical_consistancy">
										<option value="">Select</option>
										<option value="1">Soft</option>
										<option value="2">Medium</option>
										<option value="3">Firm</option>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Molding / Caput Formation (0-3)</label>
									<input type="number" class="form-control autosave" data-field="molding" min="0"
										max="3">
								</div>
								<div class="col-md-6">
									<label class="form-label">Cervical Dilatation (cm)</label>
									<input type="number" class="form-control autosave" data-field="cervical_dilatation"
										step="0.1">
								</div>
								<div class="col-md-6">
									<label class="form-label">Sacral Promontory</label>
									<input type="text" class="form-control autosave" data-field="sacral_promontary">
								</div>
								<div class="col-md-6">
									<label class="form-label">Foetus Presentation</label>
									<select class="form-control autosave" data-field="feotus_presentation"
										id="foetus_presentation">
										<option value="">Select</option>
										<option value="1">Cephalique</option>
										<option value="2">Siege</option>
										<option value="3">Transverse</option>
										<option value="other">Other</option>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Coccygeal Mobility</label>
									<select class="form-control autosave" data-field="Coccygeal_mobility">
										<option value="">Select</option>
										<option value="1">Mobile</option>
										<option value="2">Immobile</option>
									</select>
								</div>
								<div class="col-md-6" id="specify_presentation_container" style="display: none;">
									<label class="form-label">Specify Presentation</label>
									<input type="text" class="form-control autosave"
										data-field="specify_feotus_presentation">
								</div>

							</div>
						</div>
					</div>


					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="button" id="saveExamBtn" data-bs-dismiss="modal"
							class="btn btn-success">Save</button>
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
					<tbody id="survTableBody"></tbody>
					<!-- <tbody></tbody> -->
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


									<input type="datetime-local" class="form-control" data-field="done_on" />
								</div>

								<div class="col-md-4">
									<label class="form-label">Blood Pressure (Systolic)</label>
									<input type="number" class="form-control" data-field="bp_systolic"
										placeholder="mmHg" />
								</div>

								<div class="col-md-4">
									<label class="form-label">Blood Pressure (Diastolic)</label>
									<input type="number" class="form-control" data-field="bp_diastolic"
										placeholder="mmHg" />
								</div>

								<div class="col-md-4">
									<label class="form-label">Temperature (°C)</label>
									<input type="number" step="0.1" class="form-control" data-field="temperature"
										placeholder="e.g. 37.2" />
								</div>

								<div class="col-md-4">
									<label class="form-label">Heart Rate / Pulse</label>
									<input type="number" class="form-control" data-field="heart_rate"
										placeholder="bpm" />
								</div>

								<div class="col-md-4">
									<label class="form-label">FHR</label>
									<input type="number" class="form-control" data-field="fhr" placeholder="fhr" />
								</div>

								<!-- ===================== STATE OF MEMBRANES ===================== -->
								<div class="card-header mt-3">
									<h6 class="mb-0">State of Membranes</h6>
								</div>

								<div class="col-md-4">
									<label class="form-label">State of Membranes</label>
									<select class="form-control" id="membranesSelect2" data-field="state_membrane">
										<option value="">Select</option>
										<option value="1">Ruptured</option>
										<option value="2">Intact</option>
									</select>
								</div>
							</div>

							<!-- Rupture Details -->
							<div id="ruptureDetails2" class="row g-3 mt-2" style="display:none;">
								<div class="col-md-6">
									<label class="form-label">Color of Amniotic Liquid</label>
									<select class="form-control" data-field="color_amniotic">
										<option value="">Select</option>
										<option value="1">Clear</option>
										<option value="2">Meconium</option>
										<option value="3">Blood</option>
									</select>
								</div>

								<div class="col-md-6">
									<label class="form-label">Date & Time of Membrane Rupture</label>
									<input type="datetime-local" class="form-control" data-field="date_time_membrane" />
								</div>

								<div class="col-md-6">
									<label class="form-label">Odor of Amniotic Liquid</label>
									<select class="form-control" data-field="odor_amniotic">
										<option value="">Select</option>
										<option value="Normal / None">Normal / None</option>
										<option value="Foul / Offensive">Foul / Offensive</option>
										<option value="Meconium Odor">Meconium Odor</option>
									</select>
								</div>

								<div class="col-md-6">
									<label class="form-label">Quantity of Amniotic Liquid</label>
									<select class="form-control" data-field="quanttity_amniotic">
										<option value="">Select</option>
										<option value="1">Normal</option>
										<option value="2">Hydraminius</option>
										<option value="3">Oligaminius</option>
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
									<input type="number" class="form-control" data-field="molding" min="0" max="3" />
								</div>

								<div class="col-md-4">
									<label class="form-label">Head Descent (0–5)</label>
									<input type="number" class="form-control" data-field="head_descent" min="0"
										max="5" />
								</div>

								<div class="col-md-4">
									<label class="form-label">Cervical Dilation (cm)</label>
									<input type="number" class="form-control" data-field="cervical_duratation"
										step="0.5" />
								</div>
							</div>

							<!-- ===================== UTERINE CONTRACTIONS ===================== -->
							<div class="card-header mt-4">
								<h6 class="mb-0">Uterine Contractions</h6>
							</div>

							<div class="row g-3 mt-2">
								<div class="col-md-4">
									<label class="form-label">Duration (seconds)</label>
									<input type="number" class="form-control" data-field="duration_sec" />
								</div>

								<div class="col-md-4">
									<label class="form-label">Duration (minutes)</label>
									<input type="number" class="form-control" data-field="duration_min" />
								</div>
							</div>

							<!-- ===================== OBSERVATION ===================== -->
							<div class="card-header mt-4">
								<h6 class="mb-0">Observations / Notes</h6>
							</div>

							<div class="row g-3 mt-2">
								<div class="col-md-12">
									<textarea class="form-control" data-field="observation" rows="3"
										placeholder="Enter your observations..."></textarea>
								</div>
							</div>
						</form>
					</div>

					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="button" class="btn btn-success" id="saveSurvBtn"
							data-bs-dismiss="modal">Save</button>
					</div>
				</div>


			</div>
		</div>

		<!-- Comments -->
		<!-- <div class="card-header d-flex align-items-center justify-content-between">
=======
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
	$cons = $consStmt->fetchAll(PDO::FETCH_ASSOC);

	// Combine multiple acts into one string (line break per act)
	$consultations = '';
	if (!empty($cons)) {
		$acts = array_column($cons, 'act');
		$consultations = implode("\n", $acts);
	}


	// 3. Complaints (plaintes) for today
	$plainSql = "SELECT vs.value, p.id, p.plainte
             FROM vital_sign vs
             LEFT JOIN plaintes p ON vs.value = p.id
             WHERE vs.vital_id = 9
               AND vs.patient_id = ?
               AND vs.date = ?";

	$plainStmt = $pdo->prepare($plainSql);
	$plainStmt->execute([$patient_id, $date_sql]);
	$plaintes = $plainStmt->fetchAll(PDO::FETCH_ASSOC);

	$complaints = '';
	if (!empty($plaintes)) {
		$texts = array_column($plaintes, 'plainte');
		$complaints = implode("\n", $texts);
	}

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
                        <input type="text" class="form-control" value="<?= htmlspecialchars($consultations ?? '') ?>"
                            name="consultation" readonly>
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
                        <textarea class="form-control" rows="3" readonly><?= htmlspecialchars($complaints) ?></textarea>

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
                            <option value="positive"
                                <?= ($labor['sti_screening'] ?? '') === 'positive' ? 'selected' : '' ?>>Positive
                            </option>
                            <option value="negative" <?= ($labor['sti_screening'] ?? '') === 'no' ? 'selected' : '' ?>>
                                Negative
                            </option>
                            <option value="not done"
                                <?= ($labor['sti_screening'] ?? '') === 'not done' ? 'selected' : '' ?>>Not Done
                            </option>
                            <option value="not applicable"
                                <?= ($labor['sti_screening'] ?? '') === 'not applicable' ? 'selected' : '' ?>>Not
                                Applicable</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Hepatitis Status</label>
                        <select class="form-control autosave" data-field="hepatitis_status">
                            <option value="">-- Select --</option>
                            <option value="positive"
                                <?= ($labor['hepatitis_status'] ?? '') === 'positive' ? 'selected' : '' ?>>Positive
                            </option>
                            <option value="negative"
                                <?= ($labor['hepatitis_status'] ?? '') === 'negative' ? 'selected' : '' ?>>Negative
                            </option>
                            <option value="unknown"
                                <?= ($labor['hepatitis_status'] ?? '') === 'unknown' ? 'selected' : '' ?>>Unknown
                            </option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="any_allergy" class="form-label">Any Allergy?</label>
                        <select id="any_allergy" class="form-control autosave show-conditional" data-field="any_allergy"
                            data-target="which_allergy_container">
                            <option value="">-- Select --</option>
                            <option value="yes" <?= ($labor['any_allergy'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
                            </option>
                            <option value="no" <?= ($labor['any_allergy'] ?? '') === 'no' ? 'selected' : '' ?>>No
                            </option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="hbv_result" class="form-label">HBV Result <span class="text-danger">*</span></label>
                        <select id="hbv_result" class="form-control autosave" data-field="hbv_result">
                            <option value="">-- Select --</option>
                            <option value="positive"
                                <?= ($labor['hbv_result'] ?? '') === 'positive' ? 'selected' : '' ?>>
                                Positive</option>
                            <option value="negative"
                                <?= ($labor['hbv_result'] ?? '') === 'negative' ? 'selected' : '' ?>>
                                Negative</option>
                            <option value="not done"
                                <?= ($labor['hbv_result'] ?? '') === 'not done' ? 'selected' : '' ?>>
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
                            <option value="pills" <?= ($labor['which_method'] ?? '') === 'pills' ? 'selected' : '' ?>>
                                Pills
                            </option>
                            <option value="implants"
                                <?= ($labor['which_method'] ?? '') === 'implants' ? 'selected' : '' ?>>Implants</option>
                            <option value="cycle beads"
                                <?= ($labor['which_method'] ?? '') === 'cycle beads' ? 'selected' : '' ?>>Cycle beads
                            </option>
                            <option value="injectables"
                                <?= ($labor['which_method'] ?? '') === 'injectables' ? 'selected' : '' ?>>Injectables
                            </option>
                            <option value="IUD" <?= ($labor['which_method'] ?? '') === 'IUD' ? 'selected' : '' ?>>IUD
                            </option>
                            <option value="natural method"
                                <?= ($labor['which_method'] ?? '') === 'Natural Method' ? 'selected' : '' ?>>Natural
                                Method</option>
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
                        <textarea class="form-control autosave" data-field="other_observations" name="observations"
                            rows="2" value="<?= htmlspecialchars($labor['other_observations'] ?? '') ?>"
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
                        <div id="examForm">
                            <div class="row g-3">
                                <div class="col-md-6"> <label class="form-label">SFH</label> <input type="text"
                                        class="form-control autosave" data-field="sfh"> </div>
                                <div class="col-md-6"> <label class="form-label">FHR</label> <input type="text"
                                        class="form-control autosave" data-field="fhr"> </div>
                                <!-- Uterine Contractions -->
                                <div class="card-header mt-3 w-100">
                                    <h6 class="mb-0">Uterine Contractions</h6>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Duration (Seconds)</label>
                                    <input type="number" class="form-control autosave" data-field="contraction_sec">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Number in 10 Minutes</label>
                                    <input type="number" class="form-control autosave" data-field="contraction_min">
                                </div>

                                <!-- State of Membranes -->
                                <div class="card-header mt-4 w-100">
                                    <h6 class="mb-0">State of Membranes</h6>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">State</label>
                                    <select class="form-control autosave" data-field="state_mebrane"
                                        id="membranesSelect">
                                        <option value="">Select</option>
                                        <option value="1">Intact</option>
                                        <option value="2">Ruptured</option>
                                    </select>
                                </div>

                                <div id="ruptureDetails" class="row g-3 mt-2" style="display:none;">
                                    <div class="col-md-6">
                                        <label class="form-label">Color of Amniotic Liquid</label>
                                        <select class="form-control autosave" data-field="colour_amniotic">
                                            <option value="">Select</option>
                                            <option value="1">Clear</option>
                                            <option value="2">Meconium</option>
                                            <option value="3">Blood</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date & Time of Membrane Rupture</label>
                                        <input type="datetime-local" class="form-control autosave"
                                            data-field="date_time_membrane">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Odor of Amniotic Liquid</label>
                                        <select class="form-control autosave" data-field="odor_amniotic">
                                            <option value="1">Select</option>
                                            <option value="2">Normal / None</option>
                                            <option value="3">Foul / Offensive</option>
                                            <option value="4">Meconium Odor</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Quantity of Amniotic Liquid</label>
                                        <select class="form-control autosave" data-field="quantity_amniotic">
                                            <option value="">Select</option>
                                            <option value="1">Normal</option>
                                            <option value="2">Hydraminius</option>
                                            <option value="3">Oligaminius</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Pelvic Examination -->
                                <div class="card-header mt-4 w-100">
                                    <h6 class="mb-0">Pelvic Examination</h6>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Inspection</label>
                                    <input type="text" class="form-control autosave" data-field="inspection">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Subpubic Angle</label>
                                    <input type="text" class="form-control autosave" data-field="sub_public_angle">
                                </div>

                                <!-- Vaginal Exams -->
                                <div class="card-header mt-4 w-100">
                                    <h6 class="mb-0">Vaginal Exams</h6>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Cervical Position</label>
                                    <select class="form-control autosave" data-field="cervical_position">
                                        <option value="">Select</option>
                                        <option value="1">Anterior</option>
                                        <option value="2">Mid</option>
                                        <option value="3">Posterior</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Head Descent (0-5)</label>
                                    <input type="number" class="form-control autosave" data-field="head_descent" min="0"
                                        max="5">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Cervical Consistency</label>
                                    <select class="form-control autosave" data-field="cervical_consistancy">
                                        <option value="">Select</option>
                                        <option value="1">Soft</option>
                                        <option value="2">Medium</option>
                                        <option value="3">Firm</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Molding / Caput Formation (0-3)</label>
                                    <input type="number" class="form-control autosave" data-field="molding" min="0"
                                        max="3">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Cervical Dilatation (cm)</label>
                                    <input type="number" class="form-control autosave" data-field="cervical_dilatation"
                                        step="0.1">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Sacral Promontory</label>
                                    <input type="text" class="form-control autosave" data-field="sacral_promontary">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Foetus Presentation</label>
                                    <select class="form-control autosave" data-field="feotus_presentation"
                                        id="foetus_presentation">
                                        <option value="">Select</option>
                                        <option value="1">Cephalique</option>
                                        <option value="2">Siege</option>
                                        <option value="3">Transverse</option>
                                        <option value="4">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Coccygeal Mobility</label>
                                    <select class="form-control autosave" data-field="Coccygeal_mobility">
                                        <option value="">Select</option>
                                        <option value="1">Mobile</option>
                                        <option value="2">Immobile</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="specify_presentation_container" style="display: none;">
                                    <label class="form-label">Specify Presentation</label>
                                    <input type="text" class="form-control autosave"
                                        data-field="specify_feotus_presentation">
                                </div>

                            </div>
                        </div>
                    </div>


                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" id="saveExamBtn" data-bs-dismiss="modal"
                            class="btn btn-success">Save</button>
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
                    <tbody id="survTableBody"></tbody>
                    <!-- <tbody></tbody> -->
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


                                    <input type="datetime-local" class="form-control" data-field="done_on" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Blood Pressure (Systolic)</label>
                                    <input type="number" class="form-control" data-field="bp_systolic"
                                        placeholder="mmHg" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Blood Pressure (Diastolic)</label>
                                    <input type="number" class="form-control" data-field="bp_diastolic"
                                        placeholder="mmHg" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Temperature (°C)</label>
                                    <input type="number" step="0.1" class="form-control" data-field="temperature"
                                        placeholder="e.g. 37.2" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Heart Rate / Pulse</label>
                                    <input type="number" class="form-control" data-field="heart_rate"
                                        placeholder="bpm" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">FHR</label>
                                    <input type="number" class="form-control" data-field="fhr" placeholder="fhr" />
                                </div>

                                <!-- ===================== STATE OF MEMBRANES ===================== -->
                                <div class="card-header mt-3">
                                    <h6 class="mb-0">State of Membranes</h6>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">State of Membranes</label>
                                    <select class="form-control" id="membranesSelect2" data-field="state_membrane">
                                        <option value="">Select</option>
                                        <option value="1">Ruptured</option>
                                        <option value="2">Intact</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Rupture Details -->
                            <div id="ruptureDetails2" class="row g-3 mt-2" style="display:none;">
                                <div class="col-md-6">
                                    <label class="form-label">Color of Amniotic Liquid</label>
                                    <select class="form-control" data-field="color_amniotic">
                                        <option value="">Select</option>
                                        <option value="1">Clear</option>
                                        <option value="2">Meconium</option>
                                        <option value="3">Blood</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Date & Time of Membrane Rupture</label>
                                    <input type="datetime-local" class="form-control" data-field="date_time_membrane" />
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Odor of Amniotic Liquid</label>
                                    <select class="form-control" data-field="odor_amniotic">
                                        <option value="">Select</option>
                                        <option value="Normal / None">Normal / None</option>
                                        <option value="Foul / Offensive">Foul / Offensive</option>
                                        <option value="Meconium Odor">Meconium Odor</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Quantity of Amniotic Liquid</label>
                                    <select class="form-control" data-field="quanttity_amniotic">
                                        <option value="">Select</option>
                                        <option value="1">Normal</option>
                                        <option value="2">Hydraminius</option>
                                        <option value="3">Oligaminius</option>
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
                                    <input type="number" class="form-control" data-field="molding" min="0" max="3" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Head Descent (0–5)</label>
                                    <input type="number" class="form-control" data-field="head_descent" min="0"
                                        max="5" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Cervical Dilation (cm)</label>
                                    <input type="number" class="form-control" data-field="cervical_duratation"
                                        step="0.5" />
                                </div>
                            </div>

                            <!-- ===================== UTERINE CONTRACTIONS ===================== -->
                            <div class="card-header mt-4">
                                <h6 class="mb-0">Uterine Contractions</h6>
                            </div>

                            <div class="row g-3 mt-2">
                                <div class="col-md-4">
                                    <label class="form-label">Duration (seconds)</label>
                                    <input type="number" class="form-control" data-field="duration_sec" />
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Duration (minutes)</label>
                                    <input type="number" class="form-control" data-field="duration_min" />
                                </div>
                            </div>

                            <!-- ===================== OBSERVATION ===================== -->
                            <div class="card-header mt-4">
                                <h6 class="mb-0">Observations / Notes</h6>
                            </div>

                            <div class="row g-3 mt-2">
                                <div class="col-md-12">
                                    <textarea class="form-control" data-field="observation" rows="3"
                                        placeholder="Enter your observations..."></textarea>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success" id="saveSurvBtn"
                            data-bs-dismiss="modal">Save</button>
                    </div>
                </div>


            </div>
        </div>

        <!-- Comments -->
        <!-- <div class="card-header d-flex align-items-center justify-content-between">
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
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
		</div> -->
<<<<<<< HEAD
	</div>

	<!-- Bootstrap JS (single include) -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

	<!-- js for gyne -->
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			const saveBtn = document.getElementById('saveExamBtn');
			const examTableBody = document.querySelector('#examTable tbody');
			const examModal = document.getElementById('examModal');
			let editingId = null;

			// ✅ Load existing records on page load
			const patientIdField = document.getElementById('patient_id');
			if (patientIdField && patientIdField.value) {
				loadExistingExams(patientIdField.value);
			}

			async function loadExistingExams(patientId) {
				try {
					const response = await fetch(`../labour-guide/get-gynecology.php?patient_id=${patientId}`);
					const result = await response.json();

					if (result.status === 'success' && Array.isArray(result.data)) {
						examTableBody.innerHTML = '';
						result.data.forEach((record, index) => {
							const row = createTableRow(record, index + 1);
							examTableBody.appendChild(row);
							attachRowEvents(row);
						});
					}
				} catch (err) {
					console.error('Error loading records:', err);
				}
			}

			// ✅ Create a table row
			function createTableRow(record, index) {
				const row = document.createElement('tr');
				row.dataset.id = record.id;
				row.innerHTML = `
=======
    </div>

    <!-- Bootstrap JS (single include) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- js for gyne -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const saveBtn = document.getElementById('saveExamBtn');
        const examTableBody = document.querySelector('#examTable tbody');
        const examModal = document.getElementById('examModal');
        let editingId = null;

        // ✅ Load existing records on page load
        const patientIdField = document.getElementById('patient_id');
        if (patientIdField && patientIdField.value) {
            loadExistingExams(patientIdField.value);
        }

        async function loadExistingExams(patientId) {
            try {
                const response = await fetch(`../labour-guide/get-gynecology.php?patient_id=${patientId}`);
                const result = await response.json();

                if (result.status === 'success' && Array.isArray(result.data)) {
                    examTableBody.innerHTML = '';
                    result.data.forEach((record, index) => {
                        const row = createTableRow(record, index + 1);
                        examTableBody.appendChild(row);
                        attachRowEvents(row);
                    });
                }
            } catch (err) {
                console.error('Error loading records:', err);
            }
        }

        // ✅ Create a table row
        function createTableRow(record, index) {
            const row = document.createElement('tr');
            row.dataset.id = record.id;
            row.innerHTML = `
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
					<td><input type="checkbox"></td>
					<td>${index}</td>
					<td>${record.sfh || ''}</td>
					<td>${record.fhr || ''}</td>
					<td>${record.contraction_sec || ''}</td>
					<td>${record.contraction_min || ''}</td>
					<td>${record.state_mebrane == 1 ? 'Intact' : record.state_mebrane == 2 ? 'Ruptured' : ''}</td>
					<td>
						<button class="btn btn-sm btn-warning edit-btn">Edit</button>
						<button class="btn btn-sm btn-danger delete-btn">Delete</button>
					</td>
				`;
<<<<<<< HEAD
				return row;
			}

			// ✅ Save (Insert or Update)
			saveBtn.addEventListener('click', async () => {
				const examForm = document.querySelector('#examModal #examForm');
				const inputs = examForm.querySelectorAll('input[data-field], select[data-field]');
				const formData = {};
				inputs.forEach(input => formData[input.dataset.field] = input.value || null);

				const patientIdField = document.getElementById('patient_id');
				if (patientIdField) formData.patient_id = patientIdField.value;

				const payload = { patient_id: formData.patient_id, data: formData };
				if (editingId) payload.id = editingId;

				saveBtn.disabled = true;

				try {
					const response = await fetch('../labour-guide/save-gynecology.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify(payload)
					});

					const result = await response.json();
					if (result.status === 'success') {
						if (editingId) {
							// Update row in table
							const row = examTableBody.querySelector(`tr[data-id="${editingId}"]`);
							if (row) {
								row.querySelector('td:nth-child(3)').textContent = formData.sfh || '';
								row.querySelector('td:nth-child(4)').textContent = formData.fhr || '';
								row.querySelector('td:nth-child(5)').textContent = formData.contraction_sec || '';
								row.querySelector('td:nth-child(6)').textContent = formData.contraction_min || '';
								row.querySelector('td:nth-child(7)').textContent = formData.state_mebrane === '1' ? 'Intact' : (formData.state_mebrane === '2' ? 'Ruptured' : '');
							}
						} else {
							// Add new row
							const row = createTableRow({ ...formData, id: result.id }, examTableBody.children.length + 1);
							examTableBody.appendChild(row);
							attachRowEvents(row);
						}

						resetModal();
						const modal = bootstrap.Modal.getInstance(examModal);
						modal.hide();
					} else {
						alert('Error: ' + (result.message || 'Unknown error'));
					}
				} catch (err) {
					console.error(err);
					alert('Error saving data.');
				} finally {
					saveBtn.disabled = false;
					editingId = null;
				}
			});

			// ✅ Attach edit/delete events
			function attachRowEvents(row) {
				const editBtn = row.querySelector('.edit-btn');
				const deleteBtn = row.querySelector('.delete-btn');

				editBtn.addEventListener('click', async () => {
					const id = row.dataset.id;
					editingId = id;
					try {
						const res = await fetch(`../labour-guide/get-gynecology.php?id=${id}`);
						const data = await res.json();
						if (data && data.id) {
							const inputs = examModal.querySelectorAll('input[data-field], select[data-field]');
							inputs.forEach(input => {
								const field = input.dataset.field;
								input.value = data[field] ?? '';
							});

							// Conditional displays
							document.getElementById('ruptureDetails').style.display = (data.state_mebrane === '2') ? 'flex' : 'none';
							document.getElementById('specify_presentation_container').style.display = (data.feotus_presentation === 'Other') ? 'block' : 'none';

							const modal = new bootstrap.Modal(examModal);
							modal.show();
						} else {
							alert('Record not found.');
						}
					} catch (e) {
						console.error(e);
						alert('Error loading record.');
					}
				});

				deleteBtn.addEventListener('click', async () => {
					if (!confirm('Are you sure you want to delete this record?')) return;
					try {
						const response = await fetch('../labour-guide/delete-gynecology.php', {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify({ id: row.dataset.id })
						});
						const result = await response.json();
						if (result.status === 'success') {
							row.remove();
						} else {
							alert('Delete failed: ' + result.message);
						}
					} catch (err) {
						console.error(err);
						alert('Error deleting record.');
					}
				});
			}

			// ✅ Reset modal
			function resetModal() {
				const inputs = examModal.querySelectorAll('input[data-field], select[data-field]');
				inputs.forEach(input => input.value = '');
				document.getElementById('ruptureDetails').style.display = 'none';
				document.getElementById('specify_presentation_container').style.display = 'none';
			}

			// ✅ Toggle conditional fields
			const membranesSelect = document.getElementById('membranesSelect');
			const ruptureDetails = document.getElementById('ruptureDetails');
			if (membranesSelect && ruptureDetails) {
				membranesSelect.addEventListener('change', () => {
					ruptureDetails.style.display = membranesSelect.value === '2' ? 'flex' : 'none';
				});
			}

			document.getElementById('foetus_presentation').addEventListener('change', function () {
				const specifyContainer = document.getElementById('specify_presentation_container');
				if (this.value === 'other') {
					specifyContainer.style.display = 'block';
				} else {
					specifyContainer.style.display = 'none';
				}
			});
		});
	</script>

	<!-- end js for gyne -->
	<!-- start maternity surveillance -->
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			const saveBtn = document.getElementById('saveSurvBtn');
			const survTableBody = document.querySelector('#survTable tbody');
			const survModal = document.getElementById('survModal');
			let editingId = null;

			const patientIdField = document.getElementById('patient_id');
			const patientId = patientIdField?.value || null;

			// Load existing records on page load
			if (patientId) loadSurveillanceRecords(patientId);

			async function loadSurveillanceRecords(patientId) {
				try {
					const response = await fetch(`../labour-guide/get-surveillance.php?patient_id=${patientId}`);
					const result = await response.json();

					survTableBody.innerHTML = '';

					if (result.status === 'success' && Array.isArray(result.data)) {
						result.data.forEach((record, index) => {
							const row = createTableRow(record, index + 1);
							survTableBody.appendChild(row);
							attachRowEvents(row);
						});
					}
				} catch (err) {
					console.error('Error loading surveillance records:', err);
				}
			}

			function createTableRow(record, index) {
				const row = document.createElement('tr');
				row.dataset.id = record.id;
				row.innerHTML = `
=======
            return row;
        }

        // ✅ Save (Insert or Update)
        saveBtn.addEventListener('click', async () => {
            const examForm = document.querySelector('#examModal #examForm');
            const inputs = examForm.querySelectorAll('input[data-field], select[data-field]');
            const formData = {};
            inputs.forEach(input => formData[input.dataset.field] = input.value || null);

            const patientIdField = document.getElementById('patient_id');
            if (patientIdField) formData.patient_id = patientIdField.value;

            const payload = {
                patient_id: formData.patient_id,
                data: formData
            };
            if (editingId) payload.id = editingId;

            saveBtn.disabled = true;

            try {
                const response = await fetch('../labour-guide/save-gynecology.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const result = await response.json();
                if (result.status === 'success') {
                    if (editingId) {
                        // Update row in table
                        const row = examTableBody.querySelector(`tr[data-id="${editingId}"]`);
                        if (row) {
                            row.querySelector('td:nth-child(3)').textContent = formData.sfh || '';
                            row.querySelector('td:nth-child(4)').textContent = formData.fhr || '';
                            row.querySelector('td:nth-child(5)').textContent = formData
                                .contraction_sec || '';
                            row.querySelector('td:nth-child(6)').textContent = formData
                                .contraction_min || '';
                            row.querySelector('td:nth-child(7)').textContent = formData
                                .state_mebrane === '1' ? 'Intact' : (formData.state_mebrane ===
                                    '2' ? 'Ruptured' : '');
                        }
                    } else {
                        // Add new row
                        const row = createTableRow({
                            ...formData,
                            id: result.id
                        }, examTableBody.children.length + 1);
                        examTableBody.appendChild(row);
                        attachRowEvents(row);
                    }

                    resetModal();
                    const modal = bootstrap.Modal.getInstance(examModal);
                    modal.hide();
                } else {
                    alert('Error: ' + (result.message || 'Unknown error'));
                }
            } catch (err) {
                console.error(err);
                alert('Error saving data.');
            } finally {
                saveBtn.disabled = false;
                editingId = null;
            }
        });

        // ✅ Attach edit/delete events
        function attachRowEvents(row) {
            const editBtn = row.querySelector('.edit-btn');
            const deleteBtn = row.querySelector('.delete-btn');

            editBtn.addEventListener('click', async () => {
                const id = row.dataset.id;
                editingId = id;
                try {
                    const res = await fetch(`../labour-guide/get-gynecology.php?id=${id}`);
                    const data = await res.json();
                    if (data && data.id) {
                        const inputs = examModal.querySelectorAll(
                            'input[data-field], select[data-field]');
                        inputs.forEach(input => {
                            const field = input.dataset.field;
                            input.value = data[field] ?? '';
                        });

                        // Conditional displays
                        document.getElementById('ruptureDetails').style.display = (data
                            .state_mebrane === '2') ? 'flex' : 'none';
                        document.getElementById('specify_presentation_container').style.display = (
                            data.feotus_presentation === 'Other') ? 'block' : 'none';

                        const modal = new bootstrap.Modal(examModal);
                        modal.show();
                    } else {
                        alert('Record not found.');
                    }
                } catch (e) {
                    console.error(e);
                    alert('Error loading record.');
                }
            });

            deleteBtn.addEventListener('click', async () => {
                if (!confirm('Are you sure you want to delete this record?')) return;
                try {
                    const response = await fetch('../labour-guide/delete-gynecology.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            id: row.dataset.id
                        })
                    });
                    const result = await response.json();
                    if (result.status === 'success') {
                        row.remove();
                    } else {
                        alert('Delete failed: ' + result.message);
                    }
                } catch (err) {
                    console.error(err);
                    alert('Error deleting record.');
                }
            });
        }

        // ✅ Reset modal
        function resetModal() {
            const inputs = examModal.querySelectorAll('input[data-field], select[data-field]');
            inputs.forEach(input => input.value = '');
            document.getElementById('ruptureDetails').style.display = 'none';
            document.getElementById('specify_presentation_container').style.display = 'none';
        }

        // ✅ Toggle conditional fields
        const membranesSelect = document.getElementById('membranesSelect');
        const ruptureDetails = document.getElementById('ruptureDetails');
        if (membranesSelect && ruptureDetails) {
            membranesSelect.addEventListener('change', () => {
                ruptureDetails.style.display = membranesSelect.value === '2' ? 'flex' : 'none';
            });
        }

        document.getElementById('foetus_presentation').addEventListener('change', function() {
            const specifyContainer = document.getElementById('specify_presentation_container');
            if (this.value === '4') {
                specifyContainer.style.display = 'block';
            } else {
                specifyContainer.style.display = 'none';
            }
        });
    });
    </script>

    <!-- end js for gyne -->
    <!-- start maternity surveillance -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const saveBtn = document.getElementById('saveSurvBtn');
        const survTableBody = document.querySelector('#survTable tbody');
        const survModal = document.getElementById('survModal');
        let editingId = null;

        const patientIdField = document.getElementById('patient_id');
        const patientId = patientIdField?.value || null;

        // Load existing records on page load
        if (patientId) loadSurveillanceRecords(patientId);

        async function loadSurveillanceRecords(patientId) {
            try {
                const response = await fetch(
                    `../labour-guide/get-surveillance.php?patient_id=${patientId}`);
                const result = await response.json();

                survTableBody.innerHTML = '';

                if (result.status === 'success' && Array.isArray(result.data)) {
                    result.data.forEach((record, index) => {
                        const row = createTableRow(record, index + 1);
                        survTableBody.appendChild(row);
                        attachRowEvents(row);
                    });
                }
            } catch (err) {
                console.error('Error loading surveillance records:', err);
            }
        }

        function createTableRow(record, index) {
            const row = document.createElement('tr');
            row.dataset.id = record.id;
            row.innerHTML = `
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
			<td><input type="checkbox"></td>
			<td>${index}</td>
			<td>${record.done_on || ''}</td>
			<td>${record.bp_systolic || ''}</td>
			<td>${record.bp_diastolic || ''}</td>
			<td>${record.temperature || ''}</td>
			<td>${record.heart_rate || ''}</td>
			<td>${record.state_membrane == 1 ? 'Ruptured' : record.state_membrane == 2 ? 'Intact' : ''}</td>
			<td>
				<button class="btn btn-sm btn-warning edit-btn">Edit</button>
				<button class="btn btn-sm btn-danger delete-btn">Delete</button>
			</td>
		`;
<<<<<<< HEAD
				return row;
			}

			saveBtn.addEventListener('click', async () => {
				const form = document.getElementById('survForm');
				const inputs = form.querySelectorAll('[data-field]');
				const formData = {};

				inputs.forEach(input => {
					formData[input.dataset.field] = input.value || null;
				});

				// Nullify rupture details if not ruptured
				if (formData.state_membrane !== '1') {
					formData.date_time_membrane = null;
					formData.quanttity_amniotic = null;
					formData.color_amniotic = null;
					formData.odor_amniotic = null;
				}

				const payload = { patient_id: patientId, data: formData };
				if (editingId) payload.id = editingId;

				saveBtn.disabled = true;

				try {
					const res = await fetch('../labour-guide/save-surveillance.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify(payload),
					});
					const result = await res.json();

					if (result.status === 'success') {
						if (editingId) {
							// Update existing row
							const row = survTableBody.querySelector(`tr[data-id="${editingId}"]`);
							if (row) {
								row.children[2].textContent = formData.done_on || '';
								row.children[3].textContent = formData.bp_systolic || '';
								row.children[4].textContent = formData.bp_diastolic || '';
								row.children[5].textContent = formData.temperature || '';
								row.children[6].textContent = formData.heart_rate || '';
								row.children[7].textContent = formData.state_membrane === '1' ? 'Ruptured' : formData.state_membrane === '2' ? 'Intact' : '';
							}
						} else {
							// Add new row
							const newRow = createTableRow({ id: result.id, ...formData }, survTableBody.children.length + 1);
							survTableBody.appendChild(newRow);
							attachRowEvents(newRow);
						}

						resetModal();
						bootstrap.Modal.getInstance(survModal).hide();
					} else {
						alert('Error: ' + (result.message || 'Unknown error'));
					}
				} catch (err) {
					console.error(err);
					alert('Error saving data.');
				} finally {
					saveBtn.disabled = false;
					editingId = null;
				}
			});

			function attachRowEvents(row) {
				const editBtn = row.querySelector('.edit-btn');
				const deleteBtn = row.querySelector('.delete-btn');

				editBtn.addEventListener('click', async () => {
					editingId = row.dataset.id;

					try {
						const res = await fetch(`../labour-guide/get-surveillance.php?id=${editingId}`);
						const data = await res.json();

						if (data && data.id) {
							const inputs = survModal.querySelectorAll('[data-field]');
							inputs.forEach(input => {
								input.value = data[input.dataset.field] ?? '';
							});

							// Show/hide rupture details
							document.getElementById('ruptureDetails2').style.display = data.state_membrane == 1 ? 'flex' : 'none';

							const modal = new bootstrap.Modal(survModal);
							modal.show();
						}
					} catch (err) {
						console.error(err);
						alert('Error loading record.');
					}
				});

				deleteBtn.addEventListener('click', async () => {
					if (!confirm('Delete this record?')) return;

					try {
						const res = await fetch(`../labour-guide/delete-surveillance.php`, {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify({ id: row.dataset.id }),
						});
						const result = await res.json();

						if (result.status === 'success') {
							row.remove();
						} else {
							alert('Error deleting record.');
						}
					} catch (err) {
						console.error(err);
						alert('Error deleting record.');
					}
				});
			}

			function resetModal() {
				const inputs = survModal.querySelectorAll('[data-field]');
				inputs.forEach(input => input.value = '');
				document.getElementById('ruptureDetails2').style.display = 'none';
			}

			// Toggle rupture section
			const membranesSelect = document.getElementById('membranesSelect2');
			const ruptureDetails = document.getElementById('ruptureDetails2');
			if (membranesSelect && ruptureDetails) {
				membranesSelect.addEventListener('change', () => {
					ruptureDetails.style.display = membranesSelect.value === '1' ? 'flex' : 'none';
				});
			}
		});
	</script>


	<!-- end maternity surveillance -->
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
=======
            return row;
        }

        saveBtn.addEventListener('click', async () => {
            const form = document.getElementById('survForm');
            const inputs = form.querySelectorAll('[data-field]');
            const formData = {};

            inputs.forEach(input => {
                formData[input.dataset.field] = input.value || null;
            });

            // Nullify rupture details if not ruptured
            if (formData.state_membrane !== '1') {
                formData.date_time_membrane = null;
                formData.quanttity_amniotic = null;
                formData.color_amniotic = null;
                formData.odor_amniotic = null;
            }

            const payload = {
                patient_id: patientId,
                data: formData
            };
            if (editingId) payload.id = editingId;

            saveBtn.disabled = true;

            try {
                const res = await fetch('../labour-guide/save-surveillance.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload),
                });
                const result = await res.json();

                if (result.status === 'success') {
                    if (editingId) {
                        // Update existing row
                        const row = survTableBody.querySelector(`tr[data-id="${editingId}"]`);
                        if (row) {
                            row.children[2].textContent = formData.done_on || '';
                            row.children[3].textContent = formData.bp_systolic || '';
                            row.children[4].textContent = formData.bp_diastolic || '';
                            row.children[5].textContent = formData.temperature || '';
                            row.children[6].textContent = formData.heart_rate || '';
                            row.children[7].textContent = formData.state_membrane === '1' ?
                                'Ruptured' : formData.state_membrane === '2' ? 'Intact' : '';
                        }
                    } else {
                        // Add new row
                        const newRow = createTableRow({
                            id: result.id,
                            ...formData
                        }, survTableBody.children.length + 1);
                        survTableBody.appendChild(newRow);
                        attachRowEvents(newRow);
                    }

                    resetModal();
                    bootstrap.Modal.getInstance(survModal).hide();
                } else {
                    alert('Error: ' + (result.message || 'Unknown error'));
                }
            } catch (err) {
                console.error(err);
                alert('Error saving data.');
            } finally {
                saveBtn.disabled = false;
                editingId = null;
            }
        });

        function attachRowEvents(row) {
            const editBtn = row.querySelector('.edit-btn');
            const deleteBtn = row.querySelector('.delete-btn');

            editBtn.addEventListener('click', async () => {
                editingId = row.dataset.id;

                try {
                    const res = await fetch(`../labour-guide/get-surveillance.php?id=${editingId}`);
                    const data = await res.json();

                    if (data && data.id) {
                        const inputs = survModal.querySelectorAll('[data-field]');
                        inputs.forEach(input => {
                            input.value = data[input.dataset.field] ?? '';
                        });

                        // Show/hide rupture details
                        document.getElementById('ruptureDetails2').style.display = data
                            .state_membrane == 1 ? 'flex' : 'none';

                        const modal = new bootstrap.Modal(survModal);
                        modal.show();
                    }
                } catch (err) {
                    console.error(err);
                    alert('Error loading record.');
                }
            });

            deleteBtn.addEventListener('click', async () => {
                if (!confirm('Delete this record?')) return;

                try {
                    const res = await fetch(`../labour-guide/delete-surveillance.php`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            id: row.dataset.id
                        }),
                    });
                    const result = await res.json();

                    if (result.status === 'success') {
                        row.remove();
                    } else {
                        alert('Error deleting record.');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Error deleting record.');
                }
            });
        }

        function resetModal() {
            const inputs = survModal.querySelectorAll('[data-field]');
            inputs.forEach(input => input.value = '');
            document.getElementById('ruptureDetails2').style.display = 'none';
        }

        // Toggle rupture section
        const membranesSelect = document.getElementById('membranesSelect2');
        const ruptureDetails = document.getElementById('ruptureDetails2');
        if (membranesSelect && ruptureDetails) {
            membranesSelect.addEventListener('change', () => {
                ruptureDetails.style.display = membranesSelect.value === '1' ? 'flex' : 'none';
            });
        }
    });
    </script>


    <!-- end maternity surveillance -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {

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

    select.addEventListener('change', function() {
        if (this.value === 'Other') {
            specifyContainer.style.display = 'block';
        } else {
            specifyContainer.style.display = 'none';
        }
    });
    </script>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

</body>

</html>