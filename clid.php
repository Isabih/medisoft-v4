<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Select Service and Go to Details</title>
	<!-- jQuery (required for AJAX) -->
	<!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->
	<!-- Optional: Bootstrap CSS (for better styling) -->
	<!-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"> -->
</head>
<body>

<div class="container-fluid mt-4">
	<!-- <h4 class="mb-3">Select a Service for Patient</h4> -->

	<table class="table table-bordered table-striped table-sm">
		<thead class="thead-light">
			<tr>
				<th>BENEFICIARY</th>
				<th>CODE</th>
				<th>UPID</th>
				<th>INSURANCE CODE</th>
				<th>SERVICE</th>
				<th>ACTION</th>
			</tr>
		</thead>
		<tbody>
		<?php
		include 'link.php';
		include 'encounters/hie_credential.php';

		$code = $_REQUEST['codec'];
		$services = $link->query("SELECT id, service FROM services");

		$sql = "SELECT p.beneficiary, p.patient_id, p.insurance_code, u.upid 
				FROM patients p 
				LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
				WHERE p.insurance_code LIKE '%$code%' 
				AND p.insurance_code != '' AND p.insurance_code IS NOT NULL 
				ORDER BY p.patient_id DESC LIMIT 10";

		$result = mysqli_query($link, $sql);
		if (!$result) {
			die('Could not get data: ' . mysqli_error($link));
		}

		$i = 0;
		while ($row = mysqli_fetch_assoc($result)) {
			$clientId = $row['patient_id'];
			$date = date('Y-m-d');
			$i++;
		?>
			<tr>
				<td><?= htmlspecialchars($row['beneficiary']) ?></td>
				<td><?= htmlspecialchars($clientId) ?></td>
				<td><?= htmlspecialchars($row['upid']) ?></td>
				<td><?= htmlspecialchars($row['insurance_code']) ?></td>
				<td>
					<select id="serviceSelect<?= $i ?>" class="form-control form-control-sm">
						<option value="">Select Service</option>
						<?php foreach ($services as $service): ?>
							<option value="<?= $service['id'] ?>"><?= htmlspecialchars($service['service']) ?></option>
						<?php endforeach; ?>
					</select>
				</td>
				<td>
					<button class="btn btn-success btn-sm go-btn"
						data-client-id="<?= $clientId ?>"
						data-date="<?= $date ?>"
						data-select-id="serviceSelect<?= $i ?>"
					>Go</button>
				</td>
			</tr>
		<?php } ?>
		</tbody>
	</table>
</div>

<!-- JavaScript -->

</body>
</html>
