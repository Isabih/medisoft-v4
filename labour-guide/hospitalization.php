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
						<textarea class="form-control" rows="3"></textarea>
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
						<select class="form-control autosave" data-field="alcohol_tobacco">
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
					<div class="col-md-6">
						<label class="form-label">STI Screening</label>
						<select class="form-control autosave" data-field="sti_screening">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['sti_screening'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['sti_screening'] ?? '') === 'no' ? 'selected' : '' ?>>No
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
						</select>
					</div>
				</div>
			</div>

			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label">HBV Result *</label>
						<select class="form-control autosave" data-field="hbv_result">
							<option value="">-- Select --</option>
							<option value="positive" <?= ($labor['hbv_result'] ?? '') === 'positive' ? 'selected' : '' ?>>
								Positive
							</option>
							<option value="negative" <?= ($labor['hbv_result'] ?? '') === 'negative' ? 'selected' : '' ?>>
								Negative</option>
						</select>
					</div>
					<div class="col-md-6">
						<label class="form-label">Any Allergy?</label>
						<select class="form-control autosave show-conditional" id="any_allergy" data-field="any_allergy"
							data-target="which_allergy_container">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['any_allergy'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['any_allergy'] ?? '') === 'no' ? 'selected' : '' ?>>No</option>
						</select>
					</div>

					<div class="col-md-6" id="which_allergy_container" style="display:none;">
						<label class="form-label">If Yes, Which?</label>
						<input type="text" class="form-control autosave" data-field="which_allergy"
							value="<?= htmlspecialchars($labor['which_allergy'] ?? '') ?>">
					</div>
				</div>
			</div>

			<div class="card-body">
				<div class="row g-3">
					<!-- ANY ALLERGY -->
					<div class="col-md-6">
						<label class="form-label">Any Allergy?</label>
						<select class="form-control autosave show-conditional" id="any_allergy" data-field="any_allergy"
							data-target="which_allergy_container">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['any_allergy'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['any_allergy'] ?? '') === 'no' ? 'selected' : '' ?>>No</option>
						</select>
					</div>

					<div class="col-md-6" id="which_allergy_container" style="display: none;">
						<label class="form-label">If Yes, Which?</label>
						<input type="text" class="form-control autosave" data-field="which_allergy"
							value="<?= htmlspecialchars($labor['which_allergy'] ?? '') ?>">
					</div>


					<!-- ANY FAMILY PLANNING -->
					<div class="col-md-6">
						<label class="form-label">Any Family Planning Methods?</label>
						<select class="form-control autosave show-conditional" id="family_planning"
							data-field="family_planning" data-target="which_method_container">
							<option value="">-- Select --</option>
							<option value="yes" <?= ($labor['family_planning'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes
							</option>
							<option value="no" <?= ($labor['family_planning'] ?? '') === 'no' ? 'selected' : '' ?>>No
							</option>
						</select>
					</div>

					<div class="col-md-6" id="which_method_container" style="display: none;">
						<label class="form-label">If Yes, Which Method?</label>
						<input type="text" class="form-control autosave" data-field="which_method"
							value="<?= htmlspecialchars($labor['which_method'] ?? '') ?>">
					</div>

				</div>
			</div>


			<div class="card mb-4">
				<div class="card-header d-flex align-items-center justify-content-between">
					<span>Physical Exam</span>
				</div>

				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label">Temperature</label>
							<input type="text" class="form-control autosave" data-field="temperature"
								value="<?= htmlspecialchars($labor['temperature'] ?? '') ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label">Inspection (Hair To Toes)</label>
							<textarea class="form-control autosave" data-field="inspection"
								rows="3"><?= htmlspecialchars($labor['inspection'] ?? '') ?></textarea>
						</div>
					</div>
				</div>

				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label">SPO2</label>
							<input type="text" class="form-control autosave" data-field="spo2"
								value="<?= htmlspecialchars($labor['spo2'] ?? '') ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label">Other Observations</label>
							<textarea class="form-control autosave" data-field="other_observations"
								rows="3"><?= htmlspecialchars($labor['other_observations'] ?? '') ?></textarea>
						</div>

						<div class="col-md-6">
							<label class="form-label">Respiratory Rate</label>
							<input type="text" class="form-control autosave" data-field="respiratory_rate"
								value="<?= htmlspecialchars($labor['respiratory_rate'] ?? '') ?>">
						</div>

						<div class="col-md-6">
							<label class="form-label">General State</label>
							<input type="text" class="form-control autosave" data-field="general_state"
								value="<?= htmlspecialchars($labor['general_state'] ?? '') ?>">
						</div>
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
					<table id="gyneTable" class="table table-bordered">
						<thead>
							<tr>
								<th>No.</th>
								<th>SFH</th>
								<th>FHR</th>
								<th>Duration of each (Seconds)</th>
								<th>Number in 10 Minutes</th>
								<th>Date and time of measurement</th>
							</tr>
						</thead>
						<tbody id="gyneTableBody">
							<?php
							$gyneData = json_decode($labor['gyne_exam_json'] ?? '[]', true);
							if (!empty($gyneData)) {
								foreach ($gyneData as $index => $row) {
									echo '<tr>';
									echo '<td><input type="number" class="form-control" name="gyne_no[]" value="' . htmlspecialchars($row['gyne_no'] ?? '') . '"></td>';
									echo '<td><input type="text" class="form-control" name="sfh[]" value="' . htmlspecialchars($row['sfh'] ?? '') . '"></td>';
									echo '<td><input type="text" class="form-control" name="fhr[]" value="' . htmlspecialchars($row['fhr'] ?? '') . '"></td>';
									echo '<td><input type="text" class="form-control" name="duration[]" value="' . htmlspecialchars($row['duration'] ?? '') . '"></td>';
									echo '<td><input type="number" class="form-control" name="number_in_10[]" value="' . htmlspecialchars($row['number_in_10'] ?? '') . '"></td>';
									echo '<td><input type="datetime-local" class="form-control" name="measurement_time[]" value="' . htmlspecialchars($row['measurement_time'] ?? '') . '"></td>';
									echo '</tr>';
								}
							}
							?>
							<!-- Empty Row -->
							<tr>
								<td><input type="number" class="form-control" name="gyne_no[]"></td>
								<td><input type="text" class="form-control" name="sfh[]"></td>
								<td><input type="text" class="form-control" name="fhr[]"></td>
								<td><input type="text" class="form-control" name="duration[]"></td>
								<td><input type="number" class="form-control" name="number_in_10[]"></td>
								<td><input type="datetime-local" class="form-control" name="measurement_time[]"></td>
							</tr>
						</tbody>
					</table>

					<button type="button" class="btn btn-sm btn-primary" onclick="addRow('gyneTable')">Add Row</button>
					<input type="hidden" class="autosave" data-field="gyne_exam_json" id="gyne_exam_json"
						value="<?= htmlspecialchars($labor['gyne_exam_json'] ?? '') ?>">

					<hr style="margin: 30px 0;">

					<!-- Maternity Surveillance Table -->
					<h6>Maternity Surveillance</h6>
					<table id="maternityTable" class="table table-bordered">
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
								foreach ($maternityData as $index => $row) {
									echo '<tr>';
									echo '<td><input type="number" class="form-control" name="mat_no[]" value="' . htmlspecialchars($row['mat_no'] ?? '') . '"></td>';
									echo '<td><input type="datetime-local" class="form-control" name="done_on[]" value="' . htmlspecialchars($row['done_on'] ?? '') . '"></td>';
									echo '<td><input type="number" class="form-control" name="bp_systolic[]" value="' . htmlspecialchars($row['bp_systolic'] ?? '') . '"></td>';
									echo '<td><input type="number" class="form-control" name="bp_diastolic[]" value="' . htmlspecialchars($row['bp_diastolic'] ?? '') . '"></td>';
									echo '<td><input type="text" class="form-control" name="temperature[]" value="' . htmlspecialchars($row['temperature'] ?? '') . '"></td>';
									echo '<td><input type="number" class="form-control" name="pulse[]" value="' . htmlspecialchars($row['pulse'] ?? '') . '"></td>';
									echo '</tr>';
								}
							}
							?>
							<!-- Empty Row -->
							<tr>
								<td><input type="number" class="form-control" name="mat_no[]"></td>
								<td><input type="datetime-local" class="form-control" name="done_on[]"></td>
								<td><input type="number" class="form-control" name="bp_systolic[]"></td>
								<td><input type="number" class="form-control" name="bp_diastolic[]"></td>
								<td><input type="text" class="form-control" name="temperature[]"></td>
								<td><input type="number" class="form-control" name="pulse[]"></td>
							</tr>
						</tbody>
					</table>

					<button type="button" class="btn btn-sm btn-primary" onclick="addRow('maternityTable')">Add
						Row</button>
					<input type="hidden" class="autosave" data-field="maternity_surveillance_json"
						id="maternity_surveillance_json"
						value="<?= htmlspecialchars($labor['maternity_surveillance_json'] ?? '') ?>">

				</div>
			</div>


		</div>

		<script>
			function addRow(tableId) {
				const table = document.getElementById(tableId).getElementsByTagName('tbody')[0];
				const newRow = table.rows[0].cloneNode(true);
				newRow.querySelectorAll('input').forEach(input => input.value = '');
				table.appendChild(newRow);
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

		const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());

		for (const row of tbody.rows) {
			const rowData = {};
			const cells = Array.from(row.cells);
			cells.forEach((cell, i) => {
				const input = cell.querySelector('input');
				if (input) {
					// Create consistent JSON keys based on the field names
					let key;
					if (tableId === 'gyneTable') {
						key = ['gyne_no', 'sfh', 'fhr', 'duration', 'number_in_10', 'measurement_time'][i];
					} else if (tableId === 'maternityTable') {
						key = ['mat_no', 'done_on', 'bp_systolic', 'bp_diastolic', 'temperature', 'pulse'][i];
					}
					rowData[key] = input.value.trim();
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