<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Facility List</title>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link href="../bootstrap/css/jquery.dataTables.min.css">


	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">

</head>
<?php
include "../link.php";
include __DIR__ . '/hie_credential.php';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
	$address_id = 1;
	$hc = $_POST["hc"];
	$fosaid = $_POST["fosaid"];
	if (empty($address_id) || empty($hc) || empty($fosaid)) {
		die("All fields are required.");
	}

	$sql = "UPDATE address SET hc = ?, fosaid = ? WHERE address_id = ?";
	$stmt = $link->prepare($sql);

	if ($stmt) {
		$stmt->bind_param("ssi", $hc, $fosaid, $address_id);
		if ($stmt->execute()) {
			// echo "Record updated successfully.";
		} else {
			echo "Error updating record: " . $stmt->error;
		}
		$stmt->close();
	} else {
		echo "Error preparing statement: " . $link->error;
	}

	$link->close();
}
?>

<body>
	<div class="container-fluid">
		<!-- <h2>Facility List</h2> -->
		<form method="GET" action="" class="row d-flex">
			<div class="col-4">
				<label for="limit">Enter Limit:</label>
				<input class="form-control" type="number" name="limit" value="10" required>
			</div>
			<div class="col-2">
				<label for="limit">.</label>
				<button class="form-control btn btn-primary" type="submit">Get Facilities</button>
			</div>
		</form>

		<?php
		if (isset($_GET['limit'])) {
			$limit = $_GET['limit'];

			// API URL with pagination and limit parameter
			$url = "$hie_url/api/v1/fr?page=1&limit=" . urlencode($limit);

			// Initialize cURL session
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return response as a string

			// Add JWT token in the header (replace with your actual token)
			$token = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiJoaWVtb2gyMDI0QGdtYWlsLmNvbSIsInJvbGUiOiJBRE1JTiIsImlhdCI6MTcyNzE3MzQxOCwiZXhwIjoxNzI3MTc3MDE4fQ.DRTZfsGoSMVTW_eW0ZqWXKfI1PjCCuDom-S55YSrUVg";

			curl_setopt($ch, CURLOPT_HTTPHEADER, [
				'Accept: application/json',
				"x-auth-token: $token"
			]);

			// Execute the request and capture the response
			$response = curl_exec($ch);
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);

			// Handle the response
			if ($httpCode == 200 || $httpCode == 202) {
				$facilities = json_decode($response, true)['data'];

				// echo "<h3>Facility Details (Limit: $limit)</h3>"; 
		?>
				<hr>
				<table id='facilitiesTable' class='display'>
					<thead>
						<tr>
							<th>Code</th>
							<th>Facility Name</th>
							<th>Type</th>
							<th>Province</th>
							<th>District</th>
							<th>Sector</th>
							<th>Status</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody>
				<?php
				foreach ($facilities as $facility) {
					echo "<tr>";
					echo "<td>{$facility['code']}</td>";
					echo "<td>{$facility['name']}</td>";
					echo "<td>{$facility['type']}</td>";
					echo "<td>{$facility['province']['name']}</td>";
					echo "<td>{$facility['district']['name']}</td>";
					echo "<td>{$facility['sector']['name']}</td>";
					echo "<td>{$facility['status']}</td>";
					echo "<td>";
					echo '<form action="" method="post">';
					echo "<input type='hidden' name='fosaid' value='{$facility['code']}' >";
					echo "<input type='hidden' name='hc' value='{$facility['name']}' >";
					echo '<button style="submit" class="btn btn-info m-1" ><span>OK</span></button>';
					echo '</form>';
					echo "</td>";
					echo "</tr>";
				}
				echo "</tbody></table>";
			} else {
				echo "<p>Failed to fetch facilities. HTTP Status Code: $httpCode</p>";
				echo "<pre>$response</pre>"; // Display response for debugging
			}
		}
				?>
	</div>

	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
	<script>
		$(document).ready(function() {
			$('#facilitiesTable').DataTable();
		});
	</script>
</body>

</html>