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
			<span>Mother's Exams</span>
		</div>
		<div class="card-body">
			<table id="Table6">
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
					<tr>
						<input type="hidden" id="client_id" value="<?php echo $_GET['client_id']; ?>">
						<input type="hidden" id="user_id" value="<?php echo $_SESSION['user_id']; ?>">
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table6')">Add Row</button>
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
						<th>comments</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table7')">Add Row</button>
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
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table8')">Add Row</button>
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
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table9')">Add Row</button>
		</div>
	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Genital Exam and Danger signs</span>
		</div>
		<div class="card-body">
			<table id="Table10">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table10')">Add Row</button>
		</div>
	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Screening</span>
		</div>
		<div class="card-body">
			<table id="Table11">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table11')">Add Row</button>
		</div>
	</div>
	
	<script>
		function addRow(tableId) {
			const table = document.getElementById(tableId).getElementsByTagName('tbody')[0];
			const newRow = table.rows[0].cloneNode(true);
			newRow.querySelectorAll('input').forEach(input => input.value = '');
			newRow.removeAttribute('data-id'); // no record yet
			table.appendChild(newRow);
		}

		// Save row on blur
		document.addEventListener('blur', function(e) {
			if (e.target.tagName === 'INPUT') {
				const row = e.target.closest('tr');
				if (!row) return;

				const table = e.target.closest('table');
				const section = table.parentElement.parentElement.querySelector('.card-header span').innerText;
				const inputs = row.querySelectorAll('input');
				const clientId = document.getElementById('client_id').value;
				const userId = document.getElementById('user_id').value;

				const data = {
					id: row.dataset.id || '',
					section: section,
					complaint: inputs[1]?.value || '',
					cpon1: inputs[2]?.value || '',
					cpon2: inputs[3]?.value || '',
					cpon3: inputs[4]?.value || '',
					cpon4: inputs[5]?.value || '',
					comments: inputs[6]?.value || '',
					client_id: clientId,
					user_id: userId
				};

				// send data
				fetch('../labour-guide/save_cpon.php', {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded'
						},
						body: new URLSearchParams(data)
					})
					.then(res => res.text())
					.then(id => {
						if (!row.dataset.id && !id.startsWith("error")) {
							row.dataset.id = id; // assign database ID to the row
						}
						console.log('Saved ID:', id);
					})
					.catch(err => console.error('Error:', err));
			}
		}, true);

		// Load existing data
		document.addEventListener('DOMContentLoaded', function() {
			const clientId = document.getElementById('client_id').value;
			alert(clientId);
			if (!clientId) return;

			fetch('../labour-guide/get_cpon_data.php?client_id=' + clientId)
				.then(res => res.json())
				.then(rows => {
					if (!Array.isArray(rows)) return;
					rows.forEach(item => {
						const sectionSpan = [...document.querySelectorAll('.card-header span')]
							.find(span => span.innerText === item.section);
						if (!sectionSpan) return;

						const table = sectionSpan.closest('.card').querySelector('tbody');
						const newRow = table.rows[0].cloneNode(true);

						const inputs = newRow.querySelectorAll('input');
						newRow.dataset.id = item.id;
						inputs[0].value = item.id;
						inputs[1].value = item.complaint || '';
						inputs[2].value = item.cpon1 || '';
						inputs[3].value = item.cpon2 || '';
						inputs[4].value = item.cpon3 || '';
						inputs[5].value = item.cpon4 || '';
						if (inputs[6]) inputs[6].value = item.comments || '';

						table.appendChild(newRow);
					});
				})
				.catch(err => console.error('Error loading data:', err));
		});
	</script>


</body>

</html>