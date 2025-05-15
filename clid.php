<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Select Service and Go to Details</title>
</head>

<body>
	<!-- ajusting h4 in ce -->
	<!-- <div class="container-fluid mb-2"> -->
		<h4 class="mb-1 py-2 text-center bg-light">Existing family</h4>

		<table class="table table-bordered table-striped table-sm" style="background-color: #f8f9fa;">
			<thead class="bg-white">
				<tr>
					<th>CODE</th>
					<th>BENEFICIARY</th>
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
						<td><?= htmlspecialchars($clientId) ?></td>
						<td><?= htmlspecialchars($row['beneficiary']) ?></td>
						<td style="white-space: nowrap;"><?= htmlspecialchars($row['upid']) ?></td>
						<td style="white-space: nowrap;"><?= htmlspecialchars($row['insurance_code']) ?></td>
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
								data-select-id="serviceSelect<?= $i ?>">Go</button>
						</td>
					</tr>

				<?php } ?>
			</tbody>
		</table>
	<!-- </div> -->

	<!-- JavaScript -->

</body>

</html>