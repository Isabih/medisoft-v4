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
								<option value="no" <?= ($labor['family_planning'] ?? '') === 'no' ? 'selected' : '' ?>>No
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
								<option value="IUD" <?= ($labor['which_method'] ?? '') === 'IUD' ? 'selected' : '' ?>>IUD
								</option>
								<option value="natural method" <?= ($labor['which_method'] ?? '') === 'Natural Method' ? 'selected' : '' ?>>Natural Method
								</option>
								<option value="Condom" <?= ($labor['which_method'] ?? '') === 'Condom' ? 'selected' : '' ?>>Condom
								</option>
								<option value="CCV" <?= ($labor['which_method'] ?? '') === 'CCV' ? 'selected' : '' ?>>CCV
								</option>
								<option value="LAM" <?= ($labor['which_method'] ?? '') === 'LAM' ? 'selected' : '' ?>>LAM
								</option>
								<option value="others" <?= ($labor['which_method'] ?? '') === 'others' ? 'selected' : '' ?>>Others
								</option>
							</select>
						</div>
							
						</div>

					</div>
				</div>
			</div></div>
</div>



<input type="hidden" class="autosave" data-field="gyne_exam_json" id="gyne_exam_json"
				value="<?= htmlspecialchars($labor['gyne_exam_json'] ?? '') ?>">

<div class="card mb-4">
	
			<div class="card-header d-flex align-items-center justify-content-between" id="gyneAddForm">
				<span id="formTitle">Add Gynecological Exam Record</span>
			</div>
			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">No.</label>
						<input type="number" id="gyne_no" class="form-control autosave" data-field="gyne_no">

					</div>
					<div class="col-md-6">
						<label class="form-label">SFH</label>
						<input type="text" id="sfh" class="form-control autosave" data-field="sfh">
					</div>

					<div class="col-md-6">
						<label class="form-label">FHR</label>
						<input type="text" id="fhr" class="form-control autosave" data-field="fhr">
					</div>
					<div class="col-md-6">
						<label class="form-label">Duration (Seconds)</label>
						<input type="text" id="duration" class="form-control autosave" data-field="duration">
					</div>

					<div class="col-md-6">
						<label class="form-label">Number in 10 Min</label>
						<input type="number" id="number_in_10" class="form-control autosave" data-field="number_in_10">
					</div>

					
					<div class="col-md-6">
						<label class="form-label">Membrane Rupture Time</label>
						<input type="datetime-local" id="measurement_time" class="form-control autosave"
							data-field="measurement_time">
					</div>

					
					<div class="col-md-6">
						<label class="form-label">Pelvic Examination</label>
						<input type="text" id="pelvic_examination" class="form-control autosave"
							data-field="pelvic_examination">
					</div>
					<div class="col-md-6">
						<label class="form-label">Observe Subpubic Angle</label>
						<input type="text" id="observe_subpublic_angle" class="form-control autosave"
							data-field="observe_subpublic_angle">
					</div>
					<div class="col-md-6">
						<label class="form-label">Cervical Position</label>
						<input type="text" id="cervical_position" class="form-control autosave"
							data-field="cervical_position">
					</div>

					<div class="col-md-6">
						<label class="form-label">Cervical Consistency</label>
						<input type="text" id="cervical_consistency" class="form-control autosave"
							data-field="cervical_consistency">
					</div>

					<div class="col-md-6">
						<label class="form-label">Cervical Dilatation (cm)</label>
						<input type="text" id="cervical_dilatation_cm" class="form-control autosave"
							data-field="cervical_dilatation_cm">
					</div>

					<div class="col-md-6">
							<label class="form-label">Head Descent (0-5)</label>
						<input type="text" id="head_descent_0_5" class="form-control autosave"
							data-field="head_descent_0_5">
					</div>

					<div class="col-md-6">
							<label class="form-label">Molding/Caput Formation (0-3)</label>
						<input type="text" id="molding_caput_formation" class="form-control autosave"
							data-field="molding_caput_formation">
					</div>

					<div class="col-md-6">
							<label class="form-label">Sacral Promontory</label>
						<input type="text" id="sacral_promontory" class="form-control autosave"
							data-field="sacral_promontory">
					</div>


					<div class="col-md-6">
							<label class="form-label">Coccygeal Mobility</label>
						<input type="text" id="coccygeal_mobility" class="form-control autosave"
							data-field="coccygeal_mobility">
					</div>

					<div class="col-md-6">
							<label class="form-label">Foetus Presentation</label>
						<input type="text" id="foetus_presentation" class="form-control autosave"
							data-field="foetus_presentation">
					</div>
	
					<div >
								<button type="button" class="btn btn-success btn-sm" id="saveGyneRecordBtn">Save</button>
						<button type="button" class="btn btn-secondary btn-sm" id="cancelGyneFormBtn">Cancel</button>
					</div>
				</div>
			</div>



		
					
					
					

					
					
				


			<!-- ==================== NEW SECTION ==================== -->
			<div class="card mb-4">
				<div class="card-header d-flex align-items-center justify-content-between">
					<span>Gynecological Exams</span>
				</div>
				<div class="card-body">

					<!-- Gynecological Exam Table -->
					<!-- Visible Table (summary view) -->
					<table id="gyneTable" class="table table-bordered" style="cursor: pointer;">
						<thead>
							<tr>
								<th>No.</th>
								<th>SFH</th>
								<th>FHR</th>
								<th>Duration (Seconds)</th>
								<th>Number in 10 Min</th>
								<th>Membrane Rupture Time</th>
							</tr>
						</thead>
						<tbody id="gyneTableBody">
							<?php
							$gyneData = json_decode($labor['gyne_exam_json'] ?? '[]', true);
							if (!empty($gyneData)) {
								foreach ($gyneData as $row) {
									echo '<tr>';
									echo '<td>' . htmlspecialchars($row['gyne_no'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['sfh'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['fhr'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['duration'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['number_in_10'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['measurement_time'] ?? '') . '</td>';
									echo '</tr>';
								}
							}
							?>
						</tbody>
					</table>

					<!-- Add Button -->
					<button type="button" class="btn btn-sm btn-primary" id="showGyneFormBtn">Add Row</button>

					<!-- Hidden JSON (autosave compatible) -->
					<input type="hidden" class="autosave" data-field="gyne_exam_json" id="gyne_exam_json"
						value="<?= htmlspecialchars($labor['gyne_exam_json'] ?? '') ?>">

					<!-- Expanded Add/Edit Form -->
					<div id="gyneAddForm" style="display: none; margin-top: 20px;">
						<h5 id="formTitle">Add Gynecological Exam Record</h5>
						<div class="row g-3">

							<!-- Core Fields -->
							<div class="col-md-2"><label class="form-label">No.</label><input type="number" id="gyne_no"
									class="form-control"></div>
							<div class="col-md-2"><label class="form-label">SFH</label><input type="text" id="sfh"
									class="form-control"></div>
							<div class="col-md-2"><label class="form-label">FHR</label><input type="text" id="fhr"
									class="form-control"></div>
							<div class="col-md-2"><label class="form-label">Duration (Seconds)</label><input type="text"
									id="duration" class="form-control"></div>
							<div class="col-md-2"><label class="form-label">Number in 10 Min</label><input type="number"
									id="number_in_10" class="form-control"></div>
							<div class="col-md-2"><label class="form-label">Membrane Rupture Time</label><input
									type="datetime-local" id="measurement_time" class="form-control"></div>

							<!-- Extended Fields -->
							<div class="col-md-3"><label class="form-label">Pelvic Examination</label>
								<input type="text" id="pelvic_examination" data-field="gyne_exam_json"
									name="pelvic_examination[]" class="form-control autosave">
							</div>
							<div class="col-md-3"><label class="form-label">Observe Subpubic Angle</label><input
									type="text" id="observe_subpublic_angle" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Cervical Position</label><input type="text"
									id="cervical_position" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Cervical Consistency</label><input
									type="text" id="cervical_consistency" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Cervical Dilatation (cm)</label><input
									type="text" id="cervical_dilatation_cm" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Head Descent (0-5)</label><input type="text"
									id="head_descent_0_5" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Molding/Caput Formation (0-3)</label><input
									type="text" id="molding_caput_formation" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Sacral Promontory</label><input type="text"
									id="sacral_promontory" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Coccygeal Mobility</label><input type="text"
									id="coccygeal_mobility" class="form-control"></div>
							<div class="col-md-3"><label class="form-label">Foetus Presentation</label><input
									type="text" id="foetus_presentation" class="form-control"></div>

							<div class="col-12 text-end mt-3">
								<button type="button" class="btn btn-success btn-sm"
									id="saveGyneRecordBtn">Save</button>
								<button type="button" class="btn btn-secondary btn-sm"
									id="cancelGyneFormBtn">Cancel</button>
							</div>
						</div>
					</div>

					<script>
						document.addEventListener('DOMContentLoaded', function () {
							const showBtn = document.getElementById('showGyneFormBtn');
							const cancelBtn = document.getElementById('cancelGyneFormBtn');
							const formDiv = document.getElementById('gyneAddForm');
							const saveBtn = document.getElementById('saveGyneRecordBtn');
							const tableBody = document.getElementById('gyneTableBody');
							const hiddenInput = document.getElementById('gyne_exam_json');
							const formTitle = document.getElementById('formTitle');

							let editIndex = null; // Track which record is being edited, null = new record

							// Show the add form for new record
							showBtn.addEventListener('click', () => {
								formTitle.textContent = 'Add Gynecological Exam Record';
								editIndex = null;
								clearForm();
								formDiv.style.display = 'block';
								showBtn.style.display = 'none';
							});

							// Cancel button resets and hides form
							cancelBtn.addEventListener('click', () => {
								formDiv.style.display = 'none';
								showBtn.style.display = 'inline-block';
								editIndex = null;
							});

							// Fill form fields with record data
							function fillForm(record) {
								document.getElementById('gyne_no').value = record.gyne_no || '';
								document.getElementById('sfh').value = record.sfh || '';
								document.getElementById('fhr').value = record.fhr || '';
								document.getElementById('duration').value = record.duration || '';
								document.getElementById('number_in_10').value = record.number_in_10 || '';
								document.getElementById('measurement_time').value = record.measurement_time || '';
								document.getElementById('pelvic_examination').value = record.pelvic_examination || '';
								document.getElementById('observe_subpublic_angle').value = record.observe_subpublic_angle || '';
								document.getElementById('cervical_position').value = record.cervical_position || '';
								document.getElementById('cervical_consistency').value = record.cervical_consistency || '';
								document.getElementById('cervical_dilatation_cm').value = record.cervical_dilatation_cm || '';
								document.getElementById('head_descent_0_5').value = record.head_descent_0_5 || '';
								document.getElementById('molding_caput_formation').value = record.molding_caput_formation || '';
								document.getElementById('sacral_promontory').value = record.sacral_promontory || '';
								document.getElementById('coccygeal_mobility').value = record.coccygeal_mobility || '';
								document.getElementById('foetus_presentation').value = record.foetus_presentation || '';
							}

							// Clear all form inputs
							function clearForm() {
								formDiv.querySelectorAll('input').forEach(i => i.value = '');
							}

							// Save button logic - add or update
							saveBtn.addEventListener('click', () => {
								// Gather form data
								const record = {
									gyne_no: document.getElementById('gyne_no').value.trim(),
									sfh: document.getElementById('sfh').value.trim(),
									fhr: document.getElementById('fhr').value.trim(),
									duration: document.getElementById('duration').value.trim(),
									number_in_10: document.getElementById('number_in_10').value.trim(),
									measurement_time: document.getElementById('measurement_time').value.trim(),
									pelvic_examination: document.getElementById('pelvic_examination').value.trim(),
									observe_subpublic_angle: document.getElementById('observe_subpublic_angle').value.trim(),
									cervical_position: document.getElementById('cervical_position').value.trim(),
									cervical_consistency: document.getElementById('cervical_consistency').value.trim(),
									cervical_dilatation_cm: document.getElementById('cervical_dilatation_cm').value.trim(),
									head_descent_0_5: document.getElementById('head_descent_0_5').value.trim(),
									molding_caput_formation: document.getElementById('molding_caput_formation').value.trim(),
									sacral_promontory: document.getElementById('sacral_promontory').value.trim(),
									coccygeal_mobility: document.getElementById('coccygeal_mobility').value.trim(),
									foetus_presentation: document.getElementById('foetus_presentation').value.trim()
								};

								let data = hiddenInput.value ? JSON.parse(hiddenInput.value) : [];

								if (editIndex !== null) {
									// Update existing record
									data[editIndex] = record;

									// Update the corresponding row in the table
									const tr = tableBody.children[editIndex];
									tr.innerHTML = `
									<td>${record.gyne_no}</td>
									<td>${record.sfh}</td>
									<td>${record.fhr}</td>
									<td>${record.duration}</td>
									<td>${record.number_in_10}</td>
									<td>${record.measurement_time}</td>
								`;
								} else {
									// Add new record
									data.push(record);

									// Add a new row to the table
									const newRow = document.createElement('tr');
									newRow.innerHTML = `
									<td>${record.gyne_no}</td>
									<td>${record.sfh}</td>
									<td>${record.fhr}</td>
									<td>${record.duration}</td>
									<td>${record.number_in_10}</td>
									<td>${record.measurement_time}</td>
								`;
									tableBody.appendChild(newRow);
									attachRowClick(newRow, data.length - 1); // Attach click handler for new row
								}

								// Save JSON back
								hiddenInput.value = JSON.stringify(data);
								hiddenInput.dispatchEvent(new Event('change'));

								// Reset and hide form
								clearForm();
								formDiv.style.display = 'none';
								showBtn.style.display = 'inline-block';
								editIndex = null;
							});

							// Attach click event to rows for editing
							function attachRowClick(row, index) {
								row.addEventListener('click', () => {
									const data = hiddenInput.value ? JSON.parse(hiddenInput.value) : [];
									if (!data[index]) return;

									editIndex = index;
									formTitle.textContent = 'Edit Gynecological Exam Record';
									fillForm(data[index]);
									formDiv.style.display = 'block';
									showBtn.style.display = 'none';
								});
							}

							// Attach click events to existing rows on page load
							Array.from(tableBody.children).forEach((row, idx) => {
								attachRowClick(row, idx);
							});
						});
					</script>


					<hr style="margin: 30px 0;">

					<!-- Maternity Surveillance Table -->
					<h6>Maternity Surveillance</h6>
					<input type="hidden" id="maternity_surveillance_json"
						value='<?= htmlspecialchars($labor['maternity_surveillance_json'] ?? '[]') ?>'>

					<button type="button" class="btn btn-primary btn-sm" id="showMaternityFormBtn">Add Maternity
						Surveillance Record</button>

					<table id="maternityTable" class="table table-bordered mt-3">
						<thead>
							<tr>
								<th>No.</th>
								<th>Done On</th>
								<th>BP (Systolic)</th>
								<th>BP (Diastolic)</th>
								<th>Temperature</th>
								<th>Heart Rate / Pulse</th>
							</tr>
						</thead>
						<tbody id="maternityTableBody">
							<?php
							$maternityData = json_decode($labor['maternity_surveillance_json'] ?? '[]', true);
							if (!empty($maternityData)) {
								foreach ($maternityData as $row) {
									echo '<tr>';
									echo '<td>' . htmlspecialchars($row['mat_no'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['done_on'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['bp_systolic'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['bp_diastolic'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['temperature'] ?? '') . '</td>';
									echo '<td>' . htmlspecialchars($row['pulse'] ?? '') . '</td>';
									echo '</tr>';
								}
							}
							?>
						</tbody>
					</table>

					<div id="maternityAddForm" style="display: none; margin-top: 20px;">
						<h5 id="maternityFormTitle">Add Maternity Surveillance Record</h5>
						<div class="row g-3">
							<div class="col-md-2">
								<label class="form-label">No.</label>
								<input type="number" id="mat_no" class="form-control">
							</div>
							<div class="col-md-3">
								<label class="form-label">Done On</label>
								<input type="datetime-local" id="done_on" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">BP (Systolic)</label>
								<input type="number" id="bp_systolic" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">BP (Diastolic)</label>
								<input type="number" id="bp_diastolic" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">Temperature</label>
								<input type="text" id="temperature" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">Heart Rate / Pulse</label>
								<input type="number" id="pulse" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">FHR</label>
								<input type="text" id="fhr" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">State of membranes</label>
								<input type="number" id="membra" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">Molding / capcut formation( 0 -3)</label>
								<input type="number" id="membra" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">cervical dialation (3 cm)</label>
								<input type="number" id="membra" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">uterine contractions</label>
								<input type="number" id="membra" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">head descent (0-5)</label>
								<input type="number" id="membra" class="form-control">
							</div>
							<div class="col-md-2">
								<label class="form-label">number in 10 minutes</label>
								<input type="number" id="membra" class="form-control">
							</div>
							<div class="col-md-5">
								<label class="form-label">observation</label>
								<textarea class="form-control autosave" data-field="maternity_comment"
									rows="3"></textarea>
							</div>
							<div class="col-12 text-end mt-3">
								<button type="button" class="btn btn-success btn-sm"
									id="saveMaternityRecordBtn">Save</button>
								<button type="button" class="btn btn-secondary btn-sm"
									id="cancelMaternityFormBtn">Cancel</button>
							</div>
						</div>
					</div>


				</div>
			</div>
			<script>
				document.addEventListener('DOMContentLoaded', function () {
					const showBtn = document.getElementById('showMaternityFormBtn');
					const cancelBtn = document.getElementById('cancelMaternityFormBtn');
					const formDiv = document.getElementById('maternityAddForm');
					const saveBtn = document.getElementById('saveMaternityRecordBtn');
					const tableBody = document.getElementById('maternityTableBody');
					const hiddenInput = document.getElementById('maternity_surveillance_json');
					const formTitle = document.getElementById('maternityFormTitle');

					let editIndex = null;

					showBtn.addEventListener('click', () => {
						formTitle.textContent = 'Add Maternity Surveillance Record';
						editIndex = null;
						clearForm();
						formDiv.style.display = 'block';
						showBtn.style.display = 'none';
					});

					cancelBtn.addEventListener('click', () => {
						formDiv.style.display = 'none';
						showBtn.style.display = 'inline-block';
						editIndex = null;
					});

					function fillForm(record) {
						document.getElementById('mat_no').value = record.mat_no || '';
						document.getElementById('done_on').value = record.done_on || '';
						document.getElementById('bp_systolic').value = record.bp_systolic || '';
						document.getElementById('bp_diastolic').value = record.bp_diastolic || '';
						document.getElementById('temperature').value = record.temperature || '';
						document.getElementById('pulse').value = record.pulse || '';
					}

					function clearForm() {
						formDiv.querySelectorAll('input').forEach(i => i.value = '');
					}

					saveBtn.addEventListener('click', () => {
						const record = {
							mat_no: document.getElementById('mat_no').value.trim(),
							done_on: document.getElementById('done_on').value.trim(),
							bp_systolic: document.getElementById('bp_systolic').value.trim(),
							bp_diastolic: document.getElementById('bp_diastolic').value.trim(),
							temperature: document.getElementById('temperature').value.trim(),
							pulse: document.getElementById('pulse').value.trim(),
						};

						let data = hiddenInput.value ? JSON.parse(hiddenInput.value) : [];

						if (editIndex !== null) {
							data[editIndex] = record;
							const tr = tableBody.children[editIndex];
							tr.innerHTML = `
		<td>${record.mat_no}</td>
		<td>${record.done_on}</td>
		<td>${record.bp_systolic}</td>
		<td>${record.bp_diastolic}</td>
		<td>${record.temperature}</td>
		<td>${record.pulse}</td>
	  `;
						} else {
							data.push(record);
							const newRow = document.createElement('tr');
							newRow.innerHTML = `
		<td>${record.mat_no}</td>
		<td>${record.done_on}</td>
		<td>${record.bp_systolic}</td>
		<td>${record.bp_diastolic}</td>
		<td>${record.temperature}</td>
		<td>${record.pulse}</td>
	  `;
							tableBody.appendChild(newRow);
							attachRowClick(newRow, data.length - 1);
						}

						hiddenInput.value = JSON.stringify(data);
						hiddenInput.dispatchEvent(new Event('change'));

						clearForm();
						formDiv.style.display = 'none';
						showBtn.style.display = 'inline-block';
						editIndex = null;
					});

					function attachRowClick(row, index) {
						row.addEventListener('click', () => {
							let data = hiddenInput.value ? JSON.parse(hiddenInput.value) : [];
							if (!data[index]) return;

							editIndex = index;
							formTitle.textContent = 'Edit Maternity Surveillance Record';
							fillForm(data[index]);
							formDiv.style.display = 'block';
							showBtn.style.display = 'none';
						});
					}

					Array.from(tableBody.children).forEach((row, idx) => {
						attachRowClick(row, idx);
					});
				});

			</script>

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
	function setupConditionalFields() {
		// Find all selects with the .show-conditional class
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
						input.dispatchEvent(new Event('input')); // Trigger autosave update
					}
				}
			}

			// Bind change event
			select.addEventListener('change', toggleVisibility);

			// Run once on load to reflect pre-filled data
			toggleVisibility();
		});
	}

	// Initialize after DOM is ready
	document.addEventListener('DOMContentLoaded', setupConditionalFields);
</script>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		const alcoholSelect = document.getElementById('alcohol_tobacco');
		const commentGroup = document.getElementById('alcohol_tobacco_comment_group');

		function toggleComment() {
			if (alcoholSelect.value === 'yes') {
				commentGroup.style.display = 'block';
			} else {
				commentGroup.style.display = 'none';
			}
		}

		// Run on page load (in case user already selected "yes")
		toggleComment();

		// Listen for dropdown changes
		alcoholSelect.addEventListener('change', toggleComment);
	});
</script>