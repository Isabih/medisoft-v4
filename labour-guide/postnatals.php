<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
</head>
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

<body>
	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Mother's Exam</span>
		</div>
		<div class="card-body">
			<div id="motherExamAlert" class="mb-2"></div>

			<table id="Table6" class="table table-bordered">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
					</tr>
				</thead>
				<tbody>
					<?php function mother_exam($complaint)
					{ ?>
						<tr data-complaint="<?= $complaint ?>">
							<td><input type="number" class="form-control" data-field="no"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>"
									readonly></td>
							<td><input type="date" class="form-control" data-field="cpon1"></td>
							<td><input type="date" class="form-control" data-field="cpon2"></td>
							<td><input type="date" class="form-control" data-field="cpon3"></td>
							<td><input type="date" class="form-control" data-field="cpon4"></td>
						</tr>
					<?php }
					mother_exam('Consultation Date');
					?>
				</tbody>
			</table>

			<button id="saveMotherExam" class="btn btn-success mt-2">💾 Save Mother’s Exam</button>
		</div>

	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Vital sign</span>
		</div>
		<div class="card-body">
			<table id="Table1" class="table table-bordered">
				<thead>
					<tr>
						<th style="width:50px;">No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$complaints = ['Weight', 'Pulse', 'Blood Pressure', 'Temperature'];

					foreach ($complaints as $index => $complaint) { ?>
						<tr>
							<td class="row-no"><?= $index + 1 ?></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>"
									readonly></td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control cpon" data-cpon="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control comment" data-comment="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</div>
	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>General state</span>
		</div>
		<div class="card-body">
			<table id="Table8" class="table table-bordered">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$complaints = [
						'Psychological state',
						'The breasts/lactation',
						'Condition of the lower limbs',
						'Position at the breast',
						'Coloration of the conjunctiva'
					];

					foreach ($complaints as $index => $complaint) { ?>
						<tr>
							<td class="row-no"><?= $index + 1 ?></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>"
									readonly></td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control cpon" data-cpon="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control comment" data-comment="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>

	</div>



	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Abdominal exam</span>
		</div>
		<div class="card-body">
			<table id="Table9" class="table table-bordered">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$complaints = [
						'Uterus',
						'Abdominal Wall',
						'Organomegaly'
					];

					foreach ($complaints as $index => $complaint) { ?>
						<tr>
							<td class="row-no"><?= $index + 1 ?></td>
							<td><input type="text" class="form-control" data-field="complaint"
									value="<?= htmlspecialchars($complaint) ?>" readonly></td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control cpon" data-cpon="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control comment" data-comment="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>




	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Genital Exam and Danger signs</span>
		</div>
		<div class="card-body">
			<!-- Message container -->
			<div id="Table10-message" class="mb-2"></div>

			<table id="Table10" class="table table-bordered">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$complaints = [
						'Lochia',
						'Search for genital prolapse',
						'Presence of danger signs',
						'Urinary incontinence',
						'Perineal scar'
					];

					foreach ($complaints as $index => $complaint) { ?>
						<tr>
							<td class="row-no"><?= $index + 1 ?></td>
							<td><input type="text" class="form-control" data-field="complaint"
									value="<?= htmlspecialchars($complaint) ?>" readonly></td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control cpon" data-cpon="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control comment" data-comment="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>

	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>screening</span>
		</div>
		<div class="card-body">

			<div id="Table11-message" class="mb-2"></div>
			<table id="Table11" class="table table-bordered">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$complaints = [
						'Anemia (Hb value)',
						'MUAC',
						'Iron / folic acid supplementation'
					];

					foreach ($complaints as $index => $complaint) { ?>
						<tr>
							<td class="row-no"><?= $index + 1 ?></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>"
									readonly></td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control cpon" data-cpon="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control comment" data-comment="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>
				</tbody>
			</table>

		</div>

	</div>


	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Counselling</span>
		</div>
		<div id="Table12-message"></div> <!-- Success message placeholder -->

		<div class="card-body">
			<table id="Table12" class="table table-bordered">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$complaints = [
						'Respected exclusive breastfeeding',
						'The mother received one of the methods of PFPP**',
						'Danger signs (Mother and newborn)',
						'Hygiene and care of the newborn',
						'Nutrition and breastfeeding evaluation',
						'Sexuality and family planning'
					];

					foreach ($complaints as $index => $complaint) { ?>
						<tr>
							<td class="row-no"><?= $index + 1 ?></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>"
									readonly></td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control cpon" data-cpon="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control comment" data-comment="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>



	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Newborn Exams</span>
		</div>
		<h6>Vital Signs</h6>

		<div id="Table13-message"></div> <!-- Success message placeholder -->

		<div class="card-body">
			<table id="Table13" class="table table-bordered">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$complaints = ['Weight', 'Temperature', 'Head Circumference', ' Height',];
					foreach ($complaints as $index => $complaint) { ?>
						<tr>
							<td class="row-no"><?= $index + 1 ?></td>
							<td>
								<input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>"
									readonly>
							</td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control cpon" data-cpon="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control comment" data-comment="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>



	</div>
	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>General examination to look for signs of danger</span>
		</div>
		<div class="card-body">
			<!-- Success message will appear here -->
			<div id="Table14-message"></div>

			<table id="Table14" class="table table-bordered">
				<thead>
					<tr>
						<th style="width:50px;">No.</th>
						<th style="width:300px;">Complaint</th>
						<th>CPoN 1</th>
						<th>Comment 1</th>
						<th>CPoN 2</th>
						<th>Comment 2</th>
						<th>CPoN 3</th>
						<th>Comment 3</th>
						<th>CPoN 4</th>
						<th>Comment 4</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function general_exams($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control" data-field="no"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>">
							</td>
							<?php for ($i = 1; $i <= 4; $i++) { ?>
								<td><input type="text" class="form-control" data-field="cpon<?= $i ?>"></td>
								<td><input type="text" class="form-control" data-field="comment<?= $i ?>"></td>
							<?php } ?>
						</tr>
					<?php } ?>

					<?php
					general_exams('Umbilical cord');
					general_exams('Fontanelle');
					general_exams('Abdomen (Distension,..)');
					general_exams('Mucosa, conjunctiva');
					general_exams('Signs of danger present');
					general_exams('Chlorhexidine for umbilical cord care');
					general_exams('Neurological examination (Alert or lethargic)');
					general_exams('Skin');
					general_exams('State of the anus');
					general_exams('Urine output');
					?>
				</tbody>
			</table>

			<div id="nextConsultationMessage"></div>
			<div class="col-md-6">
				<label for="">Next consultation</label>
				<input type="date" name="next-consultation" class="form-control" data-field="next-consultation">
			</div>
		</div>

	</div>

</body>

</html>
<!-- <div id="alertBox"></div> -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const saveBtn = document.getElementById('saveMotherExam');
		const alertBox = document.getElementById('motherExamAlert');
		const patientId = document.getElementById('patient_id')?.value;
		const sectionName = "Mother's Exam";
		const complaint = 'Consultation Date';

		// Grab the single table row
		const row = document.querySelector('#Table6 tbody tr');

		// ✅ Correct field mapping (matches your table exactly)
		const fields = {
			cpon1: row.querySelector('[data-field="cpon1"]'),
			cpon2: row.querySelector('[data-field="cpon2"]'),
			cpon3: row.querySelector('[data-field="cpon3"]'),
			cpon4: row.querySelector('[data-field="cpon4"]')
		};

		// Utility: show bootstrap-style alert
		function showAlert(message, type = 'info') {
			alertBox.innerHTML = `
			<div class="alert alert-${type} alert-dismissible fade show" role="alert">
				${message}
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>`;
		}

		// ✅ Load saved data from backend
		async function loadMotherExam() {
			if (!patientId) {
				showAlert('Missing patient ID.', 'danger');
				return;
			}

			try {
				const res = await fetch('../labour-guide/save-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({
						action: 'load', // 👈 tell PHP this is a load request
						patient_id: patientId,
						section: sectionName,
						complaint: complaint
					})
				});

				const result = await res.json();
				console.log('Load result:', result); // for debugging

				if (result.status === 'success' && result.data) {
					const d = result.data;
					fields.cpon1.value = d.cpon1 || '';
					fields.cpon2.value = d.cpon2 || '';
					fields.cpon3.value = d.cpon3 || '';
					fields.cpon4.value = d.cpon4 || '';
					showAlert('Loaded saved data.', 'success');
				} else {
					showAlert('No saved data found for this consultation.', 'info');
				}
			} catch (err) {
				console.error('Failed to load Mother’s Exam data:', err);
				showAlert('Could not load saved data.', 'warning');
			}
		}

		// ✅ Save / Insert data
		async function saveMotherExam() {
			if (!patientId) {
				showAlert('Missing patient ID.', 'danger');
				return;
			}

			const data = {
				cpon1: fields.cpon1.value,
				cpon2: fields.cpon2.value,
				cpon3: fields.cpon3.value,
				cpon4: fields.cpon4.value
			};

			// Optional validation
			if (!data.cpon1) {
				showAlert('Please enter at least one CPoN date.', 'warning');
				return;
			}

			showAlert('Saving Mother’s Exam data...', 'info');

			try {
				saveBtn.disabled = true;

				const res = await fetch('../labour-guide/save-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({
						action: 'save', // 👈 tell PHP this is a save request
						patient_id: patientId,
						section: sectionName,
						complaint: complaint,
						data
					})
				});

				const result = await res.json();
				console.log('Save result:', result); // for debugging

				if (result.status === 'success') {
					showAlert(result.message || 'Data saved successfully!', 'success');
				} else {
					showAlert(result.message || 'Failed to save data.', 'danger');
				}
			} catch (err) {
				console.error(err);
				showAlert('Error while saving data.', 'danger');
			} finally {
				saveBtn.disabled = false;
			}
		}

		// Event listener
		saveBtn.addEventListener('click', saveMotherExam);

		// Load data when page opens
		loadMotherExam();
	});
</script>
<!-- vital sign -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;
		const section = 'Vital Sign';
		const messageDiv = document.createElement('div'); // optional, you can add a message div above your table
		const table = document.getElementById('Table1');

		// Auto-number rows
		table.querySelectorAll('tbody tr').forEach((row, i) => {
			row.querySelector('.row-no').textContent = i + 1;
		});

		// Debounce helper
		function debounce(fn, delay = 800) {
			let timeout;
			return (...args) => {
				clearTimeout(timeout);
				timeout = setTimeout(() => fn(...args), delay);
			};
		}

		// Load existing data
		async function loadCponData() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section })
				});
				const json = await res.json();
				if (json.status === 'success') {
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						const record = json.data[complaint];
						if (record) {
							for (let i = 1; i <= 4; i++) {
								row.querySelector(`[data-cpon="cpon${i}"]`).value = record[`cpon${i}`] || '';
								row.querySelector(`[data-comment="comment${i}"]`).value = record[`comment${i}`] || '';
							}
						}
					});
				}
			} catch (err) {
				console.error('Error loading data:', err);
			}
		}

		loadCponData();

		// Save a whole row
		async function saveRow(row) {
			const complaint = row.querySelector('[data-field="complaint"]').value;
			const data = {};
			for (let i = 1; i <= 4; i++) {
				data[`cpon${i}`] = row.querySelector(`[data-cpon="cpon${i}"]`).value;
				data[`comment${i}`] = row.querySelector(`[data-comment="comment${i}"]`).value;
			}

			try {
				const res = await fetch('../labour-guide/save-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section, complaint, data })
				});
				const json = await res.json();
				if (json.status !== 'success') {
					console.warn('Auto-save failed:', json.message);
				} else {
					console.log(`Auto-saved row for ${complaint}`);
				}
			} catch (err) {
				console.error('Error auto-saving row:', err);
			}
		}

		// Debounced auto-save for row
		const handleAutoSave = debounce((input) => {
			const row = input.closest('tr');
			saveRow(row);
		}, 1000);

		// Attach input listener
		table.querySelectorAll('.cpon, .comment').forEach(input => {
			input.addEventListener('input', () => handleAutoSave(input));
		});
	});
</script>


<!-- general state -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;
		const section = 'General State';
		const table = document.getElementById('Table8');

		// 🔸 Auto-number rows
		table.querySelectorAll('tbody tr').forEach((row, i) => {
			row.querySelector('.row-no').textContent = i + 1;
		});

		// 🔸 Debounce utility
		function debounce(fn, delay = 1000) {
			let timeout;
			return (...args) => {
				clearTimeout(timeout);
				timeout = setTimeout(() => fn(...args), delay);
			};
		}

		// 🔸 Load saved data
		async function loadGeneralState() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section, action: 'load' })
				});
				const json = await res.json();

				if (json.status === 'success') {
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						const record = json.data[complaint];
						if (record) {
							for (let i = 1; i <= 4; i++) {
								const cponInput = row.querySelector(`[data-cpon="cpon${i}"]`);
								const commentInput = row.querySelector(`[data-comment="comment${i}"]`);
								cponInput.value = record[`cpon${i}`] || '';
								commentInput.value = record[`comment${i}`] || '';
							}
						}
					});
				}
			} catch (err) {
				console.error('Error loading General State:', err);
			}
		}

		loadGeneralState();

		// 🔸 Save single CPoN + its comment
		async function saveCpon(complaint, cponField, value, comment) {
			if (!complaint || !cponField) return;

			try {
				const res = await fetch('../labour-guide/save-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({
						patient_id: patientId,
						section,
						complaint,
						cpon_field: cponField,
						value,
						comment
					})
				});
				const json = await res.json();

				if (json.status === 'success') {
					showSavedIndicator(cponField, complaint);
				} else {
					console.warn('Auto-save failed:', json.message);
				}
			} catch (err) {
				console.error('Error saving:', err);
			}
		}

		// 🔸 Debounced auto-save handler (per input)
		const handleAutoSave = debounce((input) => {
			const row = input.closest('tr');
			const complaint = row.querySelector('[data-field="complaint"]').value;

			// Determine which CPoN/comment field this input belongs to
			let cponField, commentField;
			if (input.dataset.cpon) {
				cponField = input.dataset.cpon;
				commentField = 'comment' + cponField.replace('cpon', '');
			} else if (input.dataset.comment) {
				commentField = input.dataset.comment;
				cponField = 'cpon' + commentField.replace('comment', '');
			}

			const value = row.querySelector(`[data-cpon="${cponField}"]`).value;
			const comment = row.querySelector(`[data-comment="${commentField}"]`).value;

			saveCpon(complaint, cponField, value, comment);
		}, 800); // 0.8s pause

		// 🔸 Attach listeners
		table.querySelectorAll('.cpon, .comment').forEach(input => {
			input.addEventListener('input', () => handleAutoSave(input));
		});

		// 🔸 Visual “saved” indicator
		function showSavedIndicator(field, complaint) {
			const num = field.replace('cpon', '');
			const allInputs = table.querySelectorAll(`[data-cpon="cpon${num}"], [data-comment="comment${num}"]`);
			allInputs.forEach(input => {
				input.classList.add('is-valid');
				setTimeout(() => input.classList.remove('is-valid'), 1000);
			});
			console.log(`Auto-saved ${complaint} - ${field}`);
		}
	});
</script>



<style>
	.is-valid {
		border-color: #28a745 !important;
		box-shadow: 0 0 3px #28a745;
	}
</style>

<!-- abdominal exams -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;

		async function loadAbdominalExam() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section: 'Abdominal Exam' })
				});
				const json = await res.json();
				if (json.status === 'success') {
					const table = document.getElementById('Table9');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							for (let i = 1; i <= 4; i++) {
								const cponInput = row.querySelector(`[data-cpon="cpon${i}"]`);
								const commentInput = row.querySelector(`[data-comment="comment${i}"]`);
								if (cponInput) cponInput.value = json.data[complaint][`cpon${i}`] || '';
								if (commentInput) commentInput.value = json.data[complaint][`comment${i}`] || '';
							}
						}
					});
				}
			} catch (e) {
				console.error('Error loading Abdominal Exam', e);
			}
		}

		// Auto-save single field when changed
		async function autoSaveField(fieldInput) {
			const row = fieldInput.closest('tr');
			const complaint = row.querySelector('[data-field="complaint"]').value;
			const cponAttr = fieldInput.getAttribute('data-cpon');
			const commentAttr = fieldInput.getAttribute('data-comment');
			const value = fieldInput.value;

			try {
				const res = await fetch('../labour-guide/save-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({
						patient_id: patientId,
						section: 'Abdominal Exam',
						complaint: complaint,
						cpon_field: cponAttr || null,
						value: value,
						comment: commentAttr ? row.querySelector(`[data-comment="${commentAttr}"]`).value : null
					})
				});
				const json = await res.json();
				console.log(`Auto-saved ${cponAttr || commentAttr}:`, json.message);
			} catch (err) {
				console.error('Error auto-saving field', err);
			}
		}

		// Attach auto-save to all cpon/comment inputs
		document.querySelectorAll('#Table9 input[data-cpon], #Table9 input[data-comment]').forEach(input => {
			input.addEventListener('change', () => autoSaveField(input));
		});

		// Manual save button (full row)
		document.querySelectorAll('#Table9 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const complaint = row.querySelector('[data-field="complaint"]').value;
				const data = {};
				for (let i = 1; i <= 4; i++) {
					data[`cpon${i}`] = row.querySelector(`[data-cpon="cpon${i}"]`).value;
					data[`comment${i}`] = row.querySelector(`[data-comment="comment${i}"]`).value;
				}

				try {
					const res = await fetch('../labour-guide/save-cpon.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							patient_id: patientId,
							section: 'Abdominal Exam',
							complaint: complaint,
							data: data
						})
					});
					const json = await res.json();
					alert(json.message);
				} catch (err) {
					console.error('Error saving row', err);
				}
			});
		});

		// Initial load
		loadAbdominalExam();
	});
</script>

<!-- genital exams -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;
		const section = 'Genital Exam and Danger Signs';
		const messageDiv = document.getElementById('Table10-message');

		// Load existing data
		async function loadGenitalExam() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section })
				});
				const json = await res.json();
				if (json.status === 'success') {
					const table = document.getElementById('Table10');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							for (let i = 1; i <= 4; i++) {
								row.querySelector(`[data-cpon="cpon${i}"]`).value = json.data[complaint][`cpon${i}`] || '';
								row.querySelector(`[data-comment="comment${i}"]`).value = json.data[complaint][`comment${i}`] || '';
							}
						}
					});
				}
			} catch (e) {
				console.error('Error loading Genital Exam', e);
			}
		}

		loadGenitalExam();

		// Auto-save on input change
		document.querySelectorAll('#Table10 tbody tr input').forEach(input => {
			input.addEventListener('change', async (e) => {
				const row = e.target.closest('tr');
				const complaint = row.querySelector('[data-field="complaint"]').value;

				const data = {};
				for (let i = 1; i <= 4; i++) {
					data[`cpon${i}`] = row.querySelector(`[data-cpon="cpon${i}"]`).value;
					data[`comment${i}`] = row.querySelector(`[data-comment="comment${i}"]`).value;
				}

				try {
					const res = await fetch('../labour-guide/save-cpon.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							patient_id: patientId,
							section,
							complaint,
							data
						})
					});
					const json = await res.json();
					messageDiv.innerHTML = `<div class="alert alert-${json.status === 'success' ? 'success' : 'danger'}">${json.message}</div>`;
				} catch (err) {
					messageDiv.innerHTML = `<div class="alert alert-danger">Error saving data</div>`;
					console.error('Error saving row', err);
				}
			});
		});
	});
</script>

<!-- screening -->

<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;
		const section = 'Screening';
		const messageDiv = document.getElementById('Table11-message');

		// Load existing data
		async function loadScreening() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section })
				});
				const json = await res.json();
				if (json.status === 'success') {
					const table = document.getElementById('Table11');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							for (let i = 1; i <= 4; i++) {
								row.querySelector(`[data-cpon="cpon${i}"]`).value = json.data[complaint][`cpon${i}`] || '';
								row.querySelector(`[data-comment="comment${i}"]`).value = json.data[complaint][`comment${i}`] || '';
							}
							row.querySelector('.row-no').textContent = json.data[complaint].no || row.querySelector('.row-no').textContent;
						}
					});
				}
			} catch (e) {
				console.error('Error loading Screening data', e);
			}
		}

		loadScreening();

		// Auto-save on input change
		document.querySelectorAll('#Table11 tbody tr').forEach(row => {
			row.querySelectorAll('input.cpon, input.comment').forEach(input => {
				input.addEventListener('change', async () => {
					const complaint = row.querySelector('[data-field="complaint"]').value;
					const data = {};
					for (let i = 1; i <= 4; i++) {
						data[`cpon${i}`] = row.querySelector(`[data-cpon="cpon${i}"]`).value;
						data[`comment${i}`] = row.querySelector(`[data-comment="comment${i}"]`).value;
					}
					data.no = row.querySelector('.row-no').textContent;

					try {
						const res = await fetch('../labour-guide/save-cpon.php', {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify({
								patient_id: patientId,
								section,
								complaint,
								data
							})
						});
						const json = await res.json();
						messageDiv.innerHTML = `<div class="alert alert-${json.status === 'success' ? 'success' : 'danger'}">${json.message}</div>`;
					} catch (err) {
						messageDiv.innerHTML = `<div class="alert alert-danger">Error saving data</div>`;
						console.error('Error saving Screening row', err);
					}
				});
			});
		});
	});
</script>

<!-- counselling -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;
		const section = 'Counselling';
		const messageDiv = document.getElementById('Table12-message');

		// Load existing data
		async function loadCounselling() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section })
				});
				const json = await res.json();
				if (json.status === 'success') {
					const table = document.getElementById('Table12');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							for (let i = 1; i <= 4; i++) {
								row.querySelector(`[data-cpon="cpon${i}"]`).value = json.data[complaint][`cpon${i}`] || '';
								row.querySelector(`[data-comment="comment${i}"]`).value = json.data[complaint][`comment${i}`] || '';
							}
						}
					});
				}
			} catch (e) {
				console.error('Error loading Counselling data', e);
			}
		}

		loadCounselling();

		// Auto-save on input change
		document.querySelectorAll('#Table12 .cpon, #Table12 .comment').forEach(input => {
			input.addEventListener('input', async (e) => {
				const row = e.target.closest('tr');
				const complaint = row.querySelector('[data-field="complaint"]').value;
				const data = {};
				for (let i = 1; i <= 4; i++) {
					data[`cpon${i}`] = row.querySelector(`[data-cpon="cpon${i}"]`).value;
					data[`comment${i}`] = row.querySelector(`[data-comment="comment${i}"]`).value;
				}

				try {
					const res = await fetch('../labour-guide/save-cpon.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							patient_id: patientId,
							section,
							complaint,
							data
						})
					});
					const json = await res.json();
					messageDiv.innerHTML = `<div class="alert alert-${json.status === 'success' ? 'success' : 'danger'}">${json.message}</div>`;
				} catch (err) {
					messageDiv.innerHTML = `<div class="alert alert-danger">Error saving data</div>`;
					console.error('Error saving Counselling row', err);
				}
			});
		});
	});
</script>

<!-- newborns vital -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;
		const section = 'Newborn Exams';
		const messageDiv = document.getElementById('Table13-message');

		// Load existing data
		async function loadNewbornExams() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section })
				});
				const json = await res.json();
				if (json.status === 'success') {
					const table = document.getElementById('Table13');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							for (let i = 1; i <= 4; i++) {
								row.querySelector(`[data-cpon="cpon${i}"]`).value = json.data[complaint][`cpon${i}`] || '';
								row.querySelector(`[data-comment="comment${i}"]`).value = json.data[complaint][`comment${i}`] || '';
							}
						}
					});
				}
			} catch (e) {
				console.error('Error loading Newborn Exams', e);
			}
		}

		loadNewbornExams();

		// Autosave on input change
		document.querySelectorAll('#Table13 tbody tr').forEach(row => {
			row.querySelectorAll('input.cpon, input.comment').forEach(input => {
				input.addEventListener('input', async () => {
					const complaint = row.querySelector('[data-field="complaint"]').value;
					const data = {};
					for (let i = 1; i <= 4; i++) {
						data[`cpon${i}`] = row.querySelector(`[data-cpon="cpon${i}"]`).value;
						data[`comment${i}`] = row.querySelector(`[data-comment="comment${i}"]`).value;
					}

					try {
						const res = await fetch('../labour-guide/save-cpon.php', {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify({ patient_id: patientId, section, complaint, data })
						});
						const json = await res.json();
						messageDiv.innerHTML = `<div class="alert alert-${json.status === 'success' ? 'success' : 'danger'}">${json.message}</div>`;
						setTimeout(() => messageDiv.innerHTML = '', 3000); // hide after 3s
					} catch (err) {
						messageDiv.innerHTML = `<div class="alert alert-danger">Error saving data</div>`;
						console.error('Error autosaving row', err);
					}
				});
			});
		});
	});
</script>

<!-- general examination -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>;
		const section = 'General examination to look for signs of danger';
		const messageDiv = document.getElementById('Table14-message');

		// Load existing data
		async function loadGeneralExams() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section })
				});
				const json = await res.json();
				console.log('Loaded data:', json);

				if (json.status === 'success') {
					const table = document.getElementById('Table14');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || '';
							for (let i = 1; i <= 4; i++) {
								row.querySelector(`[data-field="cpon${i}"]`).value = json.data[complaint][`cpon${i}`] || '';
								row.querySelector(`[data-field="comment${i}"]`).value = json.data[complaint][`comment${i}`] || '';
							}
						}
					});
				}
			} catch (err) {
				console.error('Error loading General Exams', err);
			}
		}

		loadGeneralExams();

		// Autosave on input change
		document.querySelectorAll('#Table14 tbody tr').forEach(row => {
			row.querySelectorAll('input').forEach(input => {
				input.addEventListener('input', async () => {
					const complaint = row.querySelector('[data-field="complaint"]').value;
					const data = { no: row.querySelector('[data-field="no"]').value };
					for (let i = 1; i <= 4; i++) {
						data[`cpon${i}`] = row.querySelector(`[data-field="cpon${i}"]`).value;
						data[`comment${i}`] = row.querySelector(`[data-field="comment${i}"]`).value;
					}

					try {
						const res = await fetch('../labour-guide/save-cpon.php', {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify({ patient_id: patientId, section, complaint, data })
						});
						const json = await res.json();
						messageDiv.innerHTML = `<div class="alert alert-${json.status === 'success' ? 'success' : 'danger'}">${json.message}</div>`;
						setTimeout(() => messageDiv.innerHTML = '', 3000);
					} catch (err) {
						messageDiv.innerHTML = `<div class="alert alert-danger">Error saving data</div>`;
						console.error('Error autosaving row', err);
					}
				});
			});
		});
	});
</script>


<!-- next cons date -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const nextConsultationInput = document.querySelector('[data-field="next-consultation"]');
		const messageDiv = document.getElementById('nextConsultationMessage'); // define it here
		const patientId = <?= $patient_id ?>;
		const section = 'Next consultation';
		const complaint = 'Next Consultation Date'; // unique key for this input

		// 1️⃣ Prefill if exists
		async function loadNextConsultation() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section, complaint })
				});
				const json = await res.json();
				if (json.status === 'success' && json.data?.next_consultation) {
					nextConsultationInput.value = json.data.next_consultation;
				}
			} catch (err) {
				console.error('Error loading Next Consultation', err);
			}
		}

		loadNextConsultation();

		// 2️⃣ Auto-save on blur
		nextConsultationInput.addEventListener('blur', async () => {
			const dateValue = nextConsultationInput.value;
			if (!dateValue) return;

			try {
				const res = await fetch('../labour-guide/save-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({
						patient_id: patientId,
						section,
						complaint,
						data: { next_consultation: dateValue }
					})
				});
				const json = await res.json();
				messageDiv.innerHTML = `<div class="alert alert-${json.status === 'success' ? 'success' : 'danger'}">${json.message}</div>`;
				setTimeout(() => messageDiv.innerHTML = '', 2000);
			} catch (err) {
				console.error('Error saving Next Consultation date', err);
				messageDiv.innerHTML = `<div class="alert alert-danger">Error saving Next Consultation date</div>`;
			}
		});
	});

</script>