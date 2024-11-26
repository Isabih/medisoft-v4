<?php
// include('head.php');
// include 'lib/library.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['documentType'], $_POST['documentNumber'])) {
		// Handle UPID generation
		$documentType = $_POST['documentType'];
		$documentNumber = $_POST['documentNumber'];

		// API credentials and URL
		$username = 'medisoft';
		$password = 'medisoft@hie2024';
		$url = 'http://197.243.24.138:5001/api/v1/citizens/getCitizen';

		// Prepare the payload
		$data = json_encode([
			"documentType" => $documentType,
			"documentNumber" => $documentNumber,
			"fosaid" => "0022"
		]);

		// Initialize cURL session
		$ch = curl_init($url);

		// Set cURL options
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'Content-Length: ' . strlen($data)
		]);

		// Execute the request
		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($httpCode == 200) {
			$result = json_decode($response, true);

			if ($result['status'] === 'ok') {
				$citizen = $result['data'];
				$upid = htmlspecialchars($citizen['upi']);
				$name = htmlspecialchars($citizen['postNames'] . " " . $citizen['surName']);
				$sex = htmlspecialchars($citizen['sex']);
				$dob = htmlspecialchars($citizen['dateOfBirth']);
				$place = htmlspecialchars($citizen['placeOfBirth']);
			} else {
				$error = "Check your ID and try again.";
			}
		} else {
			$error = "Failed to generate UPID. Please check internet and try again: $httpCode.";
		}
	}
}
?>

<head>
	<meta charset="utf-8">
	<title>.::Home::.</title>
	<link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
	<script src="bootstrap/js/jquery.min.js"></script>
	<script src="bootstrap/js/bootstrap.min.js"></script>
	<link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="css/home.css">

	<style>
		body {
			margin: 0;
			padding: 0;
			background-image: url('img/31.jpg');
			background-size: cover;
			background-attachment: fixed;
			font-family: 'Arial', sans-serif;
			line-height: 1.6;
		}

		fieldset {
			border: 1px solid #c0c0c0;
			margin-bottom: 20px;
			padding: 20px;
		}

		legend {
			font-size: 1.2em;
		}

		p {
			font-size: 0.9em;
		}
	</style>
</head>

<body>
	<div class="container-fluid bg-info" style="overflow-y:auto;">
		<div class="container">
			<!-- header section -->
			<?php
			require 'link.php';
			require "php/header.php";
			createHeaderHome('home', 'Home', 'Insurance & UPID generate');
			?>
			<!-- header section end -->
			<div class="card border border-white" style="height: 470px;">
				<div class="card-body">
					<div class="row">
						<div class="col-4">
							<form method="POST" action="" class="input-group mb-3 shadow-sm">
								<input type="text" name="client" id="" class="form-control border border-secondary" placeholder="find existing Patient (eg:1198800000000000)">
								<div class="input-group-append">
									<button name="search_upid" class="btn btn-outline-info" type="submit"><i class="fas fa-search"></i></button>
								</div>
							</form>
						</div>
						<div class="col-2">
						<?php if (isset($_POST['search_upid'])): ?>
							<form action="" method="post">
								<input type="hidden" name="client2" value="">
								<button class="btn btn-info"><span>Generate UPID </span></button>
							</form>
							<?php endif;?>
						</div>
						<div class="col-5">
							<div class="input-group mb-3 shadow-sm rounded">
								<input type="text" size="50" name="" id="" class="form-control border border-secondary rounded mr-1" placeholder="Old case (code:567)">
								<input type="date" name="" id="" value="<?php echo date('Y-m-d') ?>" class="form-control border border-secondary ml-1">
								<div class="input-group-append">
									<button class="btn btn-outline-info" type="button">OK</button>
								</div>
							</div>
						</div>
					</div>
					<div class="row m-1 p-3">
						<?php if (!isset($_POST['search_upid'])): ?>
							<div class="col">
								<?php if (!isset($upid)): ?>
									<form method="POST" action="" class="">
										<h6>Generate UPID for New Patient</h6>
										<!-- Select Document Type: -->
										<label for="documentType"></label>
										<select name="documentType" id="documentType" class="form-control" required>
											<option value="">-- Select Document Type --</option>
											<option value="NID">National ID</option>
											<option value="UPID">UPID</option>
											<option value="NID_APP_NO">NID Application Number</option>
											<option value="NIN">NIN</option>
											<option value="Passport">Passport</option>
											<option value="ForeignerID">Foreigner ID</option>
											<option value="TEMP">No Document</option>
										</select>
										<!-- Enter Document Number: -->
										<label for="documentNumber"></label>
										<input class="form-control" type="text" name="documentNumber" id="documentNumber" placeholder="e.g., 1193270010390056" required>
										<button type="submit" class="mt-5 btn btn-primary">Generate UPID</button>
									</form>
								<?php endif; ?>
								<?php if (isset($upid)): ?>
									<form id="insuranceForm" method="POST" action="">
										<input type="hidden" name="upid_rhie" value="<?= $upid ?>">
										<input type="hidden" name="name_rhie" value="<?= $name ?>">
										<input type="hidden" name="sex_rhie" value="<?= $sex ?>">
										<input type="hidden" name="dob_rhie" value="<?= $dob ?>">
										<input type="hidden" name="place_rhie" value="<?= $place ?>">
										<input type="hidden" name="id_rhie" value="<?= $documentNumber ?>">
										<input type="hidden" name="doc_type_rhie" value="<?= $documentType ?>">

										<!-- <div id="insuranceSection" class="mb-3"> -->
										<select id="insuranceDropdown" name="insuranceOption" class="my-4 form-control" required>
											<option value="">-- Select an Insurance --</option>
											<option value="insurances/musa.php">MUTUELLE(CBHI)</option>
											<option value="insurances/rssb.php">RSSB(RAMA)</option>
											<option value="insurances/mmi.php">MMI</option>
											<option value="insurances/prime.php">PRIME</option>
											<option value="insurances/radiant.php">RADIANT</option>
											<option value="insurances/sanlam.php">SANLAM</option>
											<option value="insurances/indigents.php">INDIGENTS</option>
											<option value="insurances/prive.php">PRIVE</option>
											<option value="insurances/ur.php">MIS.UR</option>
											<option value="insurances/children.php">SAVE THE CHILDREN</option>
											<option value="insurances/ubf.php">UBF</option>
											<option value="insurances/prisoner.php">PRISONER</option>
											<option value="insurances/eden.php">EDEN CARE</option>
										</select>
										<!-- </div> -->
										<!-- <div class="d-flex justify-content-center"> -->
										<button type="submit" class="btn btn-primary" id="continueBtn">Continue</button>
										<!-- </div> -->
									</form>
								<?php endif; ?>
							</div>
							<fieldset class="col mx-4 rounded">
								<?php if (isset($upid)): ?>
									<legend>UPID Generated</legend>
									<p><strong>UPID:</strong><?= $upid ?></p>
									<p><strong><?= $documentType ?>:</strong> <?= $documentNumber ?></p>
									<p><strong>Name:</strong> <?= $name ?></p>
									<p><strong>Sex:</strong> <?= $sex ?></p>
									<p><strong>Date and Place of Birth: <br></strong> <?= $dob . ' - ' . $place ?></p>
								<?php else: ?>
									<legend>Search or Generate UPID</legend>
								<?php endif; ?>
								<?php if (isset($error)): ?>
									<div class="alert alert-danger mt-3"><?= $error ?></div>
								<?php endif; ?>
							</fieldset>
							<fieldset class="col-5 shadow-sm rounded" style="overflow-y: scroll; height: 340px;">
								<legend>
									<font color=salmon>Ready to pay and go home</font>
								</legend>
								<table class="table">
									<tr>
										<th>Code</th>
										<th>Name</th>
										<th>Amount</th>
										<th>Action</th>
									</tr>
									<tr>
										<td>345</td>
										<td>Mukasa Emmanuel</td>
										<td>300</td>
										<td class="p-1"><span class="badge badge-info p-2" type="button">ok</span></td>
									</tr>
									<tr>
										<td>345</td>
										<td>Mukamwiza Emmanuella</td>
										<td>300</td>
										<td class="p-1"><span class="badge badge-info p-2" type="button">ok</span></td>
									</tr>
									<tr>
										<td>345</td>
										<td>Mukasa Emmanuel</td>
										<td>300</td>
										<td class="p-1"><span class="badge badge-info p-2" type="button">ok</span></td>
									</tr>
									<tr>
										<td>345</td>
										<td>Mukasa Emmanuel</td>
										<td>300</td>
										<td class="p-1"><span class="badge badge-info p-2" type="button">ok</span></td>
									</tr>
									<tr>
										<td>345</td>
										<td>Mukasa Emmanuel</td>
										<td>300</td>
										<td class="p-1"><span class="badge badge-info p-2" type="button">ok</span></td>
									</tr>
									<tr>
										<td>345</td>
										<td>Mukasa Emmanuel</td>
										<td>300</td>
										<td class="p-1"><span class="badge badge-info p-2" type="button">ok</span></td>
									</tr>
									<tr>
										<td>345</td>
										<td>Mukasa Emmanuel</td>
										<td>300</td>
										<td class="p-1"><span class="badge badge-info p-2" type="button">ok</span></td>
									</tr>
								</table>
							</fieldset>
						<?php else: ?>
							<div class="col mx-1 bg-light" style="height: 320px; overflow-y:scroll;">
								<table class="table table-striped-columns">
									<tbody>
										<tr>
											<th>CODE</th>
											<th>BENEFICARY</th>
											<th>NIDA </th>
											<th>INSURANCE </th>
											<th colspan="">CAT</th>
											<th colspan="">CHEF DE F.</th>
											<th colspan="">AGE</th>
											<th colspan="">SEXE</th>
											<th colspan="">REG DATE</th>
											<th></th>
										</tr>
										<?php
										$code = $_POST['client'];
										$i = 0;
										$defper = "SELECT * FROM clients WHERE nida ='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  ORDER BY client_id DESC LIMIT 1000 ";
										$retvalper = mysqli_query($link, $defper);
										if (!$retvalper) {
											die('Could not get data: ' . mysqli_error($link));
										}

										while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
											$id = $defrowper['client_id'];
											$client_id = $defrowper['client_id'];
											$insurance = $defrowper['insurance'];
											$i++;
											echo '<tbody id="tableBody">';
											if ($i % 2 == 0)
												echo '<tr>';
											else
												echo '<tr bgcolor="#D9FFD9">';
											echo '<form action="details.php" method="post" target="_parent">';
											echo '<td>' . $id . '</td>';
											echo '<td>' . $defrowper['beneficiary'] . '</td>';
											echo '<td>' . $defrowper['nida'] . '</td>';
											echo '<td>' . $defrowper['insurance'] . '</td>';
											echo '<td>' . $defrowper['categorie'] . '</td>';
											echo '<td>' . $defrowper['chef'] . '</td>';
											echo '<td>' . $defrowper['age'] . '</td>';
											echo '<td>' . $defrowper['sex'] . '</td>';
											echo '<td>' . $defrowper['date'] . '</td>';
											echo '<td><input type="hidden" name="code" value="' . $id . '"><input type="date" name="date" class="form-control" size="8" value="' . date('Y-m-d') . '"></td>';
											echo ' <td><button class="btn btn-success" ><span>Ok </span></button></td>';
											echo '</form>';
											echo '<td><a style="text-decoration:none;" class="btn btn-warning" href="nu1.php?client_id2=' . $client_id . '"<span>Update </span> </a></td>';
											echo '</tr>';
										}
										?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<script>
		const insuranceForm = document.getElementById('insuranceForm');
		const insuranceDropdown = document.getElementById('insuranceDropdown');

		insuranceForm.addEventListener('submit', function(e) {
			e.preventDefault();
			const selectedLink = insuranceDropdown.value;

			if (selectedLink) {
				// Redirect to the selected page with POST data
				insuranceForm.action = selectedLink;
				insuranceForm.method = "POST";
				insuranceForm.submit();
			} else {
				alert('Please select an insurance option.');
			}
		});
	</script>
	<?php include('foot.php'); ?>