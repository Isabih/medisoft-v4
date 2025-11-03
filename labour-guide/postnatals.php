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
			<table id="Table7">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function vital_sign($complaint)
					{ ?>
						<tr data-complaint="<?= $complaint ?>">
							<td><input type="number" class="form-control" data-field="no"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>"
									readonly></td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td><button type="button" class="btn btn-sm btn-success save-row">Save</button></td>
						</tr>
					<?php }
					vital_sign('Weight');
					vital_sign('Pulse');
					vital_sign('Blood Pressure');
					vital_sign('Temperature');
					?>
				</tbody>
			</table>



		</div>
	</div>
	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>General state</span>
		</div>
		<div class="card-body">
			<table id="Table8">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function general_state($complaint, $index)
					{ ?>
						<tr>
							<td><input type="number" class="form-control" data-field="no" value="<?= $index ?>"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>">
							</td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td><button type="button" class="btn btn-sm btn-success save-row">Save</button></td>
						</tr>
					<?php }
					$complaints = [
						'Psychological state',
						'The breasts/lactation',
						'condition of the lower limbs',
						'position at the breast',
						'coloration of the conjunctiva'
					];
					foreach ($complaints as $i => $complaint) {
						general_state($complaint, $i + 1); // Auto-number starting from 1
					}
					?>
				</tbody>
			</table>
		</div>
	</div>



	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Abdominal exam</span>
		</div>
		<div class="card-body">
			<table id="Table9">
				<thead>
					<tr>
						<th style="width:50px;">No.</th> <!-- smaller width -->
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function abdominal_exam($complaint, $index)
					{ ?>
						<tr>
							<td style="width:50px;"><input type="number" class="form-control" data-field="no"
									value="<?= $index ?>"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>">
							</td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td><button type="button" class="btn btn-sm btn-success save-row">Save</button></td>
						</tr>
					<?php }

					$complaints = ['uterus', 'Abdominal wall', 'Organomegaly'];
					foreach ($complaints as $i => $complaint) {
						abdominal_exam($complaint, $i + 1); // auto-number No.
					}
					?>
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

			<table id="Table10">
				<thead>
					<tr>
						<th style="width:50px;">No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function genital_exam($complaint, $index)
					{ ?>
						<tr>
							<td style="width:50px;"><input type="number" class="form-control" data-field="no"
									value="<?= $index ?>"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>">
							</td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td><button type="button" class="btn btn-sm btn-success save-row">Save</button></td>
						</tr>
					<?php }

					$complaints = [
						'Lochia',
						'Search for genital prolapse',
						'Presence of danger signs',
						'Urinary incontinence',
						'Perineal scar'
					];
					foreach ($complaints as $i => $complaint) {
						genital_exam($complaint, $i + 1);
					}
					?>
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
			<table id="Table11">
				<thead>
					<tr>
						<th style="width:50px;">No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function screening($complaint, $no)
					{ ?>
						<tr>
							<td><input type="number" class="form-control" data-field="no" value="<?= $no ?>"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>">
							</td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td><button type="button" class="btn btn-sm btn-success save-row">Save</button></td>
						</tr>
					<?php }
					screening('Anemia (Hb value)', 1);
					screening('MUAC', 2);
					screening('Iron / folic acid supplementation', 3);
					?>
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
						<th style="width:50px;">No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function counselling($complaint, $no)
					{ ?>
						<tr>
							<td style="width: 10%;"><input type="number" class="form-control" data-field="no"
									value="<?= $no ?>"></td>
							<td style="width: 36%;"><input type="text" class="form-control" data-field="complaint"
									value="<?= $complaint ?>">
							</td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td><button type="button" class="btn btn-sm btn-success save-row">Save</button></td>
						</tr>
					<?php }

					$complaints = [
						'Respected exclusive breastfeeding',
						'The mother received one of the methods of PFPP**',
						'Danger signs (Mother and newborn)',
						'Hygiene and care of the newborn',
						'Nutrition and breastfeeding evaluation',
						'Sexuality and family planning'
					];

					$no = 1;
					foreach ($complaints as $c) {
						counselling($c, $no++);
					}
					?>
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
						<th style="width:50px;">No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					function newborn_exams($complaint, $no)
					{ ?>
						<tr>
							<td><input type="number" class="form-control" data-field="no" value="<?= $no ?>"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>">
							</td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td><button type="button" class="btn btn-sm btn-success save-row">Save</button></td>
						</tr>
					<?php }

					$complaints = [
						'Weight',
						'Temperature',
						'Head circumference',
						'Height'
					];

					$no = 1;
					foreach ($complaints as $c) {
						newborn_exams($c, $no++);
					}
					?>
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
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>Comments</th>
						<th style="width:80px;">Action</th> <!-- Save button column -->
					</tr>
				</thead>
				<tbody>
					<?php function general_exams($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control" data-field="no"></td>
							<td><input type="text" class="form-control" data-field="complaint" value="<?= $complaint ?>">
							</td>
							<td><input type="text" class="form-control" data-field="cpon1"></td>
							<td><input type="text" class="form-control" data-field="cpon2"></td>
							<td><input type="text" class="form-control" data-field="cpon3"></td>
							<td><input type="text" class="form-control" data-field="cpon4"></td>
							<td><input type="text" class="form-control" data-field="comments"></td>
							<td>
								<button type="button" class="btn btn-success save-row">Save</button>
							</td>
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
		const patientId = <?= $patient_id ?>; // Make sure you have this in your page

		// Function to fetch existing data
		async function loadVitalSigns() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {  // We'll create fetch-cpon.php
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section: 'Vital Sign' })
				});
				const json = await res.json();
				if (json.status === 'success') {
					// Loop through table rows and populate values
					const table = document.getElementById('Table7');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || '';
						}
					});
				}
			} catch (e) {
				console.error('Error loading vital signs', e);
			}
		}

		loadVitalSigns();

		// Handle row save
		document.querySelectorAll('#Table7 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};
				const complaint = row.querySelector('[data-field="complaint"]').value;

				try {
					const res = await fetch('../labour-guide/save-cpon.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							patient_id: patientId,
							section: 'Vital Sign',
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
	});
</script>
<!-- general state -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>; // Make sure this exists in your page

		// Load existing General State data
		async function loadGeneralState() {
			try {
				const res = await fetch('../labour-guide/fetch-cpon.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ patient_id: patientId, section: 'General State' })
				});
				const json = await res.json();
				if (json.status === 'success') {
					const table = document.getElementById('Table8');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || row.querySelector('[data-field="no"]').value;
						}
					});
				}
			} catch (e) {
				console.error('Error loading General State', e);
			}
		}

		loadGeneralState();

		// Save row
		document.querySelectorAll('#Table8 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};
				const complaint = row.querySelector('[data-field="complaint"]').value;

				try {
					const res = await fetch('../labour-guide/save-cpon.php', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							patient_id: patientId,
							section: 'General State',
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
	});
</script>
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
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || row.querySelector('[data-field="no"]').value;
						}
					});
				}
			} catch (e) {
				console.error('Error loading Abdominal Exam', e);
			}
		}

		loadAbdominalExam();

		document.querySelectorAll('#Table9 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};
				const complaint = row.querySelector('[data-field="complaint"]').value;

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
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || row.querySelector('[data-field="no"]').value;
						}
					});
				}
			} catch (e) {
				console.error('Error loading Genital Exam', e);
			}
		}

		loadGenitalExam();

		// Save row
		document.querySelectorAll('#Table10 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};
				const complaint = row.querySelector('[data-field="complaint"]').value;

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
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || row.querySelector('[data-field="no"]').value;
						}
					});
				}
			} catch (e) {
				console.error('Error loading Screening data', e);
			}
		}

		loadScreening();

		// Save row
		document.querySelectorAll('#Table11 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};
				const complaint = row.querySelector('[data-field="complaint"]').value;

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
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || row.querySelector('[data-field="no"]').value;
						}
					});
				}
			} catch (e) {
				console.error('Error loading Counselling data', e);
			}
		}

		loadCounselling();

		// Save row
		document.querySelectorAll('#Table12 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};
				const complaint = row.querySelector('[data-field="complaint"]').value;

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
<!-- newborns vital -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>; // PHP variable for current patient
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
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || row.querySelector('[data-field="no"]').value;
						}
					});
				}
			} catch (e) {
				console.error('Error loading Newborn Exams', e);
			}
		}

		loadNewbornExams();

		// Save row
		document.querySelectorAll('#Table13 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};
				const complaint = row.querySelector('[data-field="complaint"]').value;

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
<!-- general examination -->
<script>
	document.addEventListener('DOMContentLoaded', () => {
		const patientId = <?= $patient_id ?>; // PHP variable for patient ID
		const section = 'General examination to look for signs of danger';
		const messageDiv = document.getElementById('Table14-message');

		// Load existing data for table only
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
					// Prefill table rows
					const table = document.getElementById('Table14');
					table.querySelectorAll('tbody tr').forEach(row => {
						const complaint = row.querySelector('[data-field="complaint"]').value;
						if (json.data[complaint]) {
							row.querySelector('[data-field="no"]').value = json.data[complaint].no || '';
							row.querySelector('[data-field="cpon1"]').value = json.data[complaint].cpon1 || '';
							row.querySelector('[data-field="cpon2"]').value = json.data[complaint].cpon2 || '';
							row.querySelector('[data-field="cpon3"]').value = json.data[complaint].cpon3 || '';
							row.querySelector('[data-field="cpon4"]').value = json.data[complaint].cpon4 || '';
							row.querySelector('[data-field="comments"]').value = json.data[complaint].comments || '';
						}
					});
				}
			} catch (err) {
				console.error('Error loading General Exams', err);
			}
		}

		loadGeneralExams();

		// Save row
		document.querySelectorAll('#Table14 .save-row').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const row = e.target.closest('tr');
				const complaint = row.querySelector('[data-field="complaint"]').value;
				const data = {
					no: row.querySelector('[data-field="no"]').value,
					cpon1: row.querySelector('[data-field="cpon1"]').value,
					cpon2: row.querySelector('[data-field="cpon2"]').value,
					cpon3: row.querySelector('[data-field="cpon3"]').value,
					cpon4: row.querySelector('[data-field="cpon4"]').value,
					comments: row.querySelector('[data-field="comments"]').value
				};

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
					console.log('Save response:', json);
					messageDiv.innerHTML = `<div class="alert alert-${json.status === 'success' ? 'success' : 'danger'}">${json.message}</div>`;
				} catch (err) {
					messageDiv.innerHTML = `<div class="alert alert-danger">Error saving data</div>`;
					console.error('Error saving row', err);
				}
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