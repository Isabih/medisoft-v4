<?php
session_start();
if (!$_SESSION['name']) {
	header("Location: login.php");
	exit;
}

include 'link.php';
include 'encounters/hie_credential.php';

if (isset($_GET['action'])) {
	$action = $_GET['action'];
	$query = trim(mysqli_real_escape_string($link, $_GET['q'] ?? ''));

	// 🔹 Fetch from database
	if ($action === 'fetch_suggestions') {
		$sql = "SELECT c.nida, c.district, c.section AS sector, c.cellule AS cell, 
					c.insurance, c.chef AS family_head, c.beneficiary, 
					u.upid, c.age, c.tel, c.client_id
				FROM clients c
				LEFT JOIN upids u ON u.client_id = c.client_id
				WHERE c.nida LIKE '%$query%' OR c.beneficiary LIKE '%$query%' 
				LIMIT 10";

		$result = mysqli_query($link, $sql);
		$suggestions = [];

		if ($result && mysqli_num_rows($result) > 0) {
			while ($row = mysqli_fetch_assoc($result)) {
				$dob = !empty($row['age']) ? date("Y-m-d", strtotime($row['age'])) : '';

				$suggestions[] = [
					'nida' => $row['nida'],
					'name' => $row['beneficiary'] . ' ' . $row['family_head'],
					'full_name' => $row['beneficiary'],
					'district' => $row['district'],
					'sector' => $row['sector'],
					'cell' => $row['cell'],
					'insurance' => $row['insurance'],
					'chef' => $row['family_head'],
					'dob' => $dob,
					'upid' => $row['upid'],
					'tel' => $row['tel'],
					'code' => $row['client_id'],
					'status' => 'found'
				];
			}
		}

		echo json_encode($suggestions);
		exit;
	}

	// 🔹 Fetch from API if not found in DB
	if ($action === 'fetch_from_api') {
		include 'link.php';
		$result = $link->query("SELECT MAX(client_id) AS last_id FROM clients");
$row = $result->fetch_assoc();
$lastId = $row['last_id'] ?? 0;
$nextId = $lastId + 1;
$temp = "TP" . $datePart . formatNumberTemp($nextId);
// $url_for_testing = "http://197.243.24.138:5001";
$official_url = "https://devhie.moh.gov.rw:5000";

// $password_for_testing = "medisoft@hie2024";
$official_password = "Medisoft@hie2025";

// $username_for_testing = "medisoft";
$official_username = "MRS_MEDISOFT";

// $hie_url = $url_for_testing;
$hie_url = $official_url;

// $hie_password = $password_for_testing;
$hie_password = $official_password;

// $hie_username = $username_for_testing;
$hie_username = $official_username;

		$username = $hie_username;
		$password = $hie_password;
		$url = $hie_url . '/api/v1/citizens/getCitizen';

		$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
		$fid = $result->fetch_assoc()['fosaid'];
		$fosaid = formatNumber($fid);
		$documentType = (strlen($query) == 16) ? "NID" : "TEMP";

		$data = json_encode([
			"documentType" => $documentType,
			"documentNumber" => $query,
			"fosaid" => $fosaid
		]);

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'Content-Length: ' . strlen($data)
		]);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		// 🔹 Debugging API Response
		file_put_contents("api_debug.log", "API Response: " . $response . "\n", FILE_APPEND);

		// Handle API errors
		if ($httpCode != 200 || empty($response)) {
			echo json_encode([
				'status' => 'error',
				'message' => "API Request Failed: HTTP Code $httpCode. Error: $curlError",
				'raw_response' => htmlentities($response)
			]);
			exit;
		}

		$apiResult = json_decode($response, true);
		if (!$apiResult || json_last_error() !== JSON_ERROR_NONE) {
			echo json_encode([
				'status' => 'error',
				'message' => 'Invalid JSON response: ' . json_last_error_msg(),
				'raw_response' => htmlentities($response)
			]);
			exit;
		}

		if ($apiResult['status'] === 'ok') {
			$apiData = $apiResult['data'];
			$dob = !empty($apiData['dateOfBirth']) ? date("Y-m-d", strtotime($apiData['dateOfBirth'])) : '';

			echo json_encode([
				'status' => 'ok',
				'nida' => $apiData['documentNumber'],
				'name' => $apiData['surName'] . ' ' . $apiData['postNames'],
				'full_name' => $apiData['surName'] . ' ' . $apiData['postNames'],
				'district' => $apiData['domicileDistrict'],
				'sector' => $apiData['domicileSector'],
				'cell' => $apiData['domicileCell'],
				'insurance' => '',
				'chef' => $apiData['fatherName'],
				'dob' => $dob,
				'upid' => $apiData['upi']
			]);
			exit;
		}
	}
}
?>


<head>
	<meta charset="utf-8">
	<title>.::Home::.</title>
	<link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link href="bootstrap/css/jquery.dataTables.min.css">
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
	<script>
		function senddata(event) {
			event.preventDefault();
			let username = event.target.username.value;
			let password = event.target.pswd.value;
			// let loginBtn = getElementById('login_btn');    
			var xhttp = new XMLHttpRequest();
			xhttp.onreadystatechange = function () {
				if (xhttp.readyState = 4 && xhttp.status == 200) {
					console.log(xhttp.responseText);
				}
			};
			xhttp.open("GET", "scrape_login/sending.php?username=" + username + "&password=" + password, true);
			xhttp.send();
		}
	</script>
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
			<div class="card border border-white" style=" overflow:hidden;">
				<div class="card-body">
					<div class="row">
						<div class="col-4">
							<form method="POST" action="" class="input-group mb-3 shadow-sm">
								<input type="text" name="client" id="" class="form-control border border-secondary"
									placeholder="find existing Patient (eg:1198800000000000)">
								<div class="input-group-append">
									<button name="search_upid" class="btn btn-outline-info" type="submit">
										<i class="fas fa-search"></i>
									</button>
								</div>
							</form>
						</div>
						<div class="col-2">
							<?php if (isset($_POST['search_upid'])): ?>
								<form action="" method="post">
									<input type="hidden" name="client2" value="">
									<button class="btn btn-info"><span>New Patient </span></button>
								</form>
							<?php endif; ?>
						</div>
						<div class="col-5">
							<form action="details.php" method="post" onsubmit="ale(event)" id="formabc"
								class="input-group mb-3 shadow-sm rounded">
								<input type="text" size="50" name="code" id=""
									class="form-control border border-secondary rounded mr-1"
									placeholder="Old case (code:567)">
								<input type="date" name="date" id="" value="<?php echo date('Y-m-d') ?>"
									class="form-control border border-secondary ml-1">
								<div class="input-group-append">
									<input type="hidden" name="nida" id="" value="1111">
									<button class="btn btn-outline-info" type="submit">OK</button>
								</div>
							</form>
						</div>
					</div>
					<div class="row m-1 p-3">
						<?php if (!isset($_POST['search_upid'])): ?>
							<div class="col">
								<?php if (!isset($upid) || !isset($_POST['skip_to_insurance'])): ?>
									<form method="POST" action="" class="" name="form1"
										onsubmit="return stringlength(document.form1.documentNumber,16,16)">
										<h6>Generate UPID for New Patient</h6>
										<!-- Select Document Type: -->
										<label for="documentType"></label>
										<select name="documentType" id="documentType" class="form-control" required
											onchange="handleDocumentTypeChange()">
											<option value="">-- Select Document Type --</option>
											<?php if (isset($_POST['existing'])): ?>
												<option value="NID">National ID</option>
												<option value="TEMPID">No Document</option>
											<?php else: ?>
												<option value="NID">National ID</option>
												<option value="UPI">UPID</option>
												<option value="NID_APP_NO">NID Application Number</option>
												<option value="NIN">NIN</option>
												<option value="Passport">Passport</option>
												<option value="ForeignerID">Foreigner ID</option>
												<option value="TEMPID">No Document</option>
											<?php endif; ?>
										</select>
										<!-- Enter Document Number: -->
										<label for="documentNumber"></label>
										<?php if (isset($_POST['existing'])): ?>
											<?php if (strlen($_POST['nida']) >= 16): ?>
												<input class="form-control" type="text" name="documentNumber" id="documentNumber"
													value="<?= $_POST['nida'] ?>" placeholder="e.g., 1193100000000" required>
											<?php else: ?>
												<div id="documentNumberContainer" class="position-relative mt-3">
													<input class="form-control" type="text" name="documentNumber" id="documentNumber"
														placeholder="e.g., 1193000000000" maxlength="16" required
														oninput="fetchSuggestions(this.value)">
													<ul id="suggestionsList" class="list-group position-absolute w-100"
														style="z-index: 1000; display: none;"></ul>
												</div>
											<?php endif; ?>
											<input type="hidden" name="code" value="<?= $_POST['code'] ?>">
											<input type="hidden" name="date" value="<?= $_POST['date'] ?>">
										<?php else: ?>
											<div id="documentNumberContainer" class="position-relative mt-3">
												<input class="form-control" type="text" name="documentNumber" id="documentNumber"
													placeholder="e.g., 1193000000000" maxlength="16" required
													oninput="fetchSuggestions(this.value)">
												<ul id="suggestionsList" class="list-group position-absolute w-100"
													style="z-index: 1000; display: none;"></ul>
											</div>
										<?php endif; ?>
										<button type="submit" class="mt-5 btn btn-primary">New Patient</button>
									</form>

								</div>
								<form method="POST" action="" name="form1" class="container mt-4">
									<h6 class="text-center mb-4">New Patient Registration</h6>
									<div class="card p-4 border border-secondary">
										<div class="row">
											<!-- Left Column -->
											<div class="col-md-6">



												<!-- National ID (NID) -->


												<!-- Insurance Dropdown -->
												<div class="mb-3">
													<label class="form-label">Insurance</label>
													<select class="form-control" name="insurance" id="insurance" required
														onchange="toggleFamilyHead()">
														<option value="">Select Insurance</option>
														<?php
														include 'link.php';
														$query = "SELECT id, used_name, name FROM insurance";
														$result = mysqli_query($link, $query);
														while ($row = mysqli_fetch_assoc($result)) {
															echo "<option value='" . $row['used_name'] . "'>" . $row['name'] . "</option>";
														}
														?>
													</select>
												</div>

												<!-- Family Head NID (Visible only for MUTUELLE(CBHI)/MUSA) -->
												<div class="mb-3" id="familyHeadContainer" style="display: none;">
													<label for="familyHeadNID" class="form-label">Family Head NID</label>
													<input class="form-control" type="text" name="familyHeadNID"
														id="familyHeadNID" placeholder="Enter Family Head NID">
												</div>
												<!-- Category -->
												<div class="mb-3">
													<label for="category" class="form-label">Category</label>
													<input class="form-control" type="text" name="category" id="category"
														placeholder="Enter category" required>
												</div>

												<!-- Date (Default to Today) -->
												<div class="mb-3">
													<label for="date" class="form-label">Date</label>
													<input class="form-control" type="date" name="date" id="date"
														value="<?php echo date('Y-m-d'); ?>" required>
												</div>




												<!-- Date of Birth (DOB) -->
												<div class="mb-3">
													<label class="form-label">Date of Birth</label>
													<div class="d-flex gap-2">
														<select class="form-control" name="dob_day" id="dob_day" required>
															<option value="">Day</option>
															<?php for ($i = 1; $i <= 31; $i++)
																echo "<option value='$i'>$i</option>"; ?>
														</select>
														<select class="form-control" name="dob_month" id="dob_month"
															required>
															<option value="">Month</option>
															<?php for ($i = 1; $i <= 12; $i++)
																echo "<option value='$i'>$i</option>"; ?>
														</select>
														<select class="form-control" name="dob_year" id="dob_year" required>
															<option value="">Year</option>
															<?php for ($i = date('Y'); $i >= 1900; $i--)
																echo "<option value='$i'>$i</option>"; ?>
														</select>
													</div>
												</div>

												<!-- Phone Number -->
												<div class="mb-3">
													<label for="phone" class="form-label">Phone Number</label>
													<input class="form-control" type="text" name="phone" id="phone"
														placeholder="Enter phone number" required>
												</div>
											</div>

											<!-- Right Column -->
											<div class="col-md-6">


												<!-- Full Name Field -->
												<div class="mb-3">
													<label class="form-label">Full Name</label>
													<input class="form-control" type="text" name="fullName" id="fullName"
														placeholder="Enter Full Name" required>
												</div>

												<!-- Prisoner -->
												<div class="mb-3">
													<label class="form-label">Prisoner</label>
													<select class="form-control" name="prisoner" id="prisoner" required>
														<option value="No">No</option>
														<option value="Yes">Yes</option>
													</select>
												</div>

												<!-- Gender -->
												<div class="mb-3">
													<label class="form-label">Gender</label>
													<select class="form-control" name="gender" id="gender" required>
														<option value="Male">Male</option>
														<option value="Female">Female</option>
														<option value="Other">Other</option>
													</select>
												</div>

												<!-- Disability -->
												<div class="mb-3">
													<label class="form-label">Disability</label>
													<select class="form-control" name="disability" id="disability" required>
														<option value="No">No</option>
														<option value="Yes">Yes</option>
													</select>
												</div>

												<!-- Client Code -->
												<div class="mb-3">
													<label for="code" class="form-label">Beneficiary ID</label>
													<input class="form-control" type="text" name="code" id="code"
														placeholder="Get patient Code" readonly>
												</div>

												<!-- upid -->
												<div class="mb-3">
													<label for="beneficiaryID" class="form-label">UPID</label>
													<input class="form-control" type="text" name="upid" id="upid"
														placeholder="Grobal patient ID" readonly>
												</div>
											</div>
										</div>

										<!-- Location Fields -->
										<div class="mb-3">
											<label class="form-label">Location</label>
											<div class="row">
												<div class="col-md-3">
													<input class="form-control" type="text" name="district" id="district"
														placeholder="Enter District" required>
												</div>
												<div class="col-md-3">
													<input class="form-control" type="text" name="sector" id="sector"
														placeholder="Enter Sector" required>
												</div>
												<div class="col-md-3">
													<input class="form-control" type="text" name="cell" id="cell"
														placeholder="Enter Cell" required>
												</div>
												<div class="col-md-3">
													<input class="form-control" type="text" name="village" id="village"
														placeholder="Enter Village" required>
												</div>
											</div>
										</div>

										<!-- Auto-fill Fields from Database with Suggestions -->
										<script>
											function fetchSuggestions(value) {
												if (value.length = 0) {
													document.getElementById('suggestionsList').style.display = 'none';
													document.getElementById('fetchApiButton').style.display = 'none';
													return;
												}

												fetch(`homex.php?action=fetch_suggestions&q=${value}`)
													.then(response => response.json())
													.then(data => {
														let suggestionsList = document.getElementById('suggestionsList');
														suggestionsList.innerHTML = "";

														if (data.length > 0 && data[0].status === "found") {
															suggestionsList.style.display = 'block';
															document.getElementById('fetchApiButton').style.display = 'none';

															data.forEach(client => {
																let li = document.createElement('li');
																li.classList.add('list-group-item', 'list-group-item-action');
																li.textContent = `${client.nida} - ${client.name}`;

																li.onclick = function () {
																	fillForm(client);
																	suggestionsList.style.display = 'none';
																};

																suggestionsList.appendChild(li);
															});
														} else {
															suggestionsList.style.display = 'none';
															document.getElementById('fetchApiButton').style.display = 'block';
														}
													})
													.catch(error => console.error('Error fetching suggestions:', error));
											}

											function fetchFromAPI() {
												let nida = document.getElementById('documentNumber').value;

												fetch(`homex.php?action=fetch_from_api&q=${nida}`)
													.then(response => response.json())
													.then(client => {
														if (client.status === "ok") {
															fillForm(client);
														} else {
															alert("No data found in API.");
														}
													})
													.catch(error => console.error('Error fetching from API:', error));
											}

											function fillForm(client) {
												document.getElementById('fullName').value = client.full_name;
												document.getElementById('district').value = client.district;
												document.getElementById('sector').value = client.sector;
												document.getElementById('cell').value = client.cell;
												document.getElementById('insurance').value = client.insurance;
												document.getElementById('familyHeadNID').value = client.chef;
												document.getElementById('upid').value = client.upid;

												let dob = new Date(client.dob);
												document.getElementById('dob_day').value = dob.getDate();
												document.getElementById('dob_month').value = dob.getMonth() + 1;
												document.getElementById('dob_year').value = dob.getFullYear();
											}


										</script>


										<div class="text-center">
											<button type="submit" class="mt-3 btn btn-primary">Register Patient</button>
										</div>
									</div>
								</form>

							</div>
							<!-- Todays no paid patient section  -->
							<fieldset class="col-5 shadow-sm rounded" style="overflow-y: scroll; height: 340px;">
								<legend>
									<font color=salmon>TODAY'S NOT PAID CLIENTS</font>
								</legend>
								<div class="col-md-12 form-group d-flex mt-2">
									<input type="text" class="form-control border border-warning" placeholder="Search "
										id="searchInput">
								</div>
								<table class="table">
									<tr>
										<th><strong>No</strong></th>
										<th><strong>CODE</strong></th>
										<th><strong>BENEFICIARY</strong></th>
										<th><strong>INSURANCE</strong></th>
										<th><strong>Action</strong></th>
									</tr>
									<tbody id="tableBody">
										<?php
										$p1 = date('Y-m-d');
										// $k = insured($link, $code, $date);
										$i = 0;
										$analy = "SELECT DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, orders.date,orders.insured FROM clients, orders WHERE clients.client_id=orders.client_id AND orders.date='$p1' AND item NOT IN(288) AND orders.status!=1 ORDER BY orders.date DESC";

										$retvalanaly = mysqli_query($link, $analy);
										if (!$retvalanaly) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
											$code = $rowanaly['client_id'];
											$insu = $rowanaly['insurance'];
											$insured = $rowanaly['insured'];
											$date = $rowanaly['date'];
											$cat = $rowanaly['categorie'];
											$i++;
											if ($insu == 'MUSA' && $insured > 0) {
												waitinglist($i, $rowanaly, $code, $date);
											} elseif ($insu != 'MUSA') {
												if ($i % 2 == 0)
													echo '<tr bgcolor="#F1F1F1">';
												else
													echo '<tr bgcolor="">';
												echo '<td>' . $i . '</td>';
												echo ' <td>' . $rowanaly['client_id'] . '</td>';
												echo '<td>' . $rowanaly['beneficiary'] . '</td>';
												echo '<td>' . $rowanaly['insurance'] . '</td>';
												echo '<td>';
												echo '<form action="details.php" method="post">';
												echo '<input type="hidden" name="code" value="' . $code . '" >';
												echo '<input type="hidden" name="date" value="' . $date . '" >';
												echo '<input type="hidden" name="loss" value="1" >';
												echo '<button style="submit" class="btn btn-info m-1" ><span>OK</span></button>';
												echo '</form>';
												echo '</td>';
												echo '</tr>';
											}
										}

										function waitinglist($i, $rowanaly, $code, $date)
										{

											if ($i % 2 == 0)
												echo '<tr bgcolor="#F1F1F1">';
											else
												echo '<tr bgcolor="">';
											echo '<td>' . $i . '</td>';
											echo ' <td>' . $rowanaly['client_id'] . '</td>';
											echo '<td>' . $rowanaly['beneficiary'] . '</td>';
											echo '<td>' . $rowanaly['insurance'] . '</td>';
											echo '<td>';
											echo '<form action="" method="post">';
											echo '<input type="hidden" name="code" value="' . $code . '" >';
											echo '<input type="hidden" name="date" value="' . $date . '" >';
											echo '<input type="hidden" name="loss" value="1" >';
											echo '<button style="submit" class="btn btn-info m-1" ><span>OK</span></button>';
											echo '</form>';
											echo '</td>';
											echo '</tr>';
										}

										function insured($link, $code, $date)
										{
											$insure = mysqli_query($link, "SELECT orders.insured FROM orders,clients WHERE orders.client_id=$code AND orders.date='$date' AND insured=0 AND insurance='MUSA'");
											$avail_insu = mysqli_num_rows($insure);

											return $avail_insu;
										}
										?>
									</tbody>
								</table>
							</fieldset>

						<?php else: ?>
							<!-- Searched patient table display -->
							<div class="col mx-1 bg-light" style="height: 720px; overflow-y:scroll;">

								<table class="table table-striped-columns" id="existingTable" class="display">
									<thead>
										<tr>
											<th>CODE</th>
											<th>UPID</th>
											<th>NIDA</th>
											<th>BENEFICIARY</th>
											<th>INSURANCE</th>
											<th>CATEGORY</th>
											<!-- <th>CHEF DE F.</th> -->
											<th>AGE</th>
											<th>SEX</th>
											<th>DATE</th>
											<th>Action</th>
											<th>Update</th>
										</tr>
									</thead>
									<tbody>
										<?php
										$code = $_POST['client'];

										// **Single Query: Get client details and UPID together**
										$query = "SELECT clients.client_id,clients.nida,clients.beneficiary,clients.insurance,clients.categorie,clients.chef,clients.age,clients.sex,clients.date,upids.upid FROM clients LEFT JOIN upids ON clients.client_id = upids.client_id WHERE clients.nida = '$code' OR clients.client_id = '$code' OR upids.upid = '$code' OR clients.beneficiary LIKE '%$code%' ORDER BY clients.client_id DESC LIMIT 20";

										$result = mysqli_query($link, $query);
										if (!$result) {
											die('Could not get data: ' . mysqli_error($link));
										}

										$i = 0;
										while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
											$i++;
											$nida = $row['nida'];
											echo ($i % 2 == 0) ? '<tr>' : '<tr bgcolor="#D9FFD9">';
											$upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_number='$nida'");
											$upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);
											if ($upid == 0) {
												// echo '<span>alert("This Patient has no UPID")</span>';
												echo '<form action="" method="post" target="_parent">';
											} else {
												echo '<form action="details.php" method="post" target="_parent">';
											}
											echo '<td>' . htmlspecialchars($row['client_id']) . '</td>';
											echo '<td>' . (!empty($upid['upid']) ? htmlspecialchars($upid['upid']) : '<span class="text-danger">N/A</span>') . '</td>'; // UPID is optional
											echo '<td>' . (!empty($row['nida']) ? htmlspecialchars($row['nida']) : '<span class="text-danger">N/A</span>') . '</td>';
											echo '<td>' . htmlspecialchars($row['beneficiary']) . '</td>';
											echo '<td>' . htmlspecialchars($row['insurance']) . '</td>';
											echo '<td>' . htmlspecialchars($row['categorie']) . '</td>';
											// echo '<td>' . htmlspecialchars($row['chef']) . '</td>';
											echo '<td>' . htmlspecialchars($row['age']) . '</td>';
											echo '<td>' . htmlspecialchars($row['sex']) . '</td>';
											// echo '<td>' . htmlspecialchars($row['date']) . '</td>';
											echo '<td><input type="date" name="date" class="form-control" size="8" value="' . date('Y-m-d') . '"></td>';
											echo '<td>';
											echo '<input type="hidden" name="insu" value="' . htmlspecialchars($row['insurance']) . '">';
											echo '<input type="hidden" name="code" value="' . htmlspecialchars($row['client_id']) . '">';
											echo '<input type="hidden" name="upid" value="' . htmlspecialchars($row['upid'] ?? '') . '">';
											echo '<input type="hidden" name="nida" value="' . htmlspecialchars($row['nida']) . '">';
											echo '<button class="btn btn-success" name="existing"><span>OK</span></button>';
											echo '</form>';
											echo '</td>';
											echo '<td><a style="text-decoration:none;" class="btn btn-warning" href="nu1.php?client_id2=' . htmlspecialchars($row['client_id']) . '"><span>Update</span></a></td>';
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
	<?php
	function insuranceForm($btname, $action, $upid, $documentType, $documentNumber, $name, $sex, $dob, $place)
	{
		?>
		<form method="POST" action="<?= $action ?>" id="insuranceForm" class="m-1" target="_parent">
			<input class="form-control m-1" type="hidden" name="insuranceOption" id="insuranceDropdown"
				value="<?= $action ?>">
			<input class="form-control m-1" type="hidden" name="upid_rhie" value="<?= $upid ?>">
			<?php // if ($documentType == 'TEMPID'): 
				?>
			<!-- <input class="form-control m-1" type="text" name="name_rhie" value="" placeholder="BENEFICIARY NAME" required>
				<select class="form-control m-1" name="sex_rhie" id="sex_rhie" required>
					<option value="">-- Select Sex --</option>
					<option value="M">Male</option>
					<option value="F">Female</option>
				</select>
				<input class="form-control m-1" type="date" name="dob_rhie" value="" placeholder="Date of birth" required>
				<input class="form-control m-1" type="hidden" name="code" value="<?= $_POST['code'] ?>"> -->
			<?php //else: 
				?>
			<input class="form-control m-1" type="hidden" name="code" value="<?= $_POST['code'] ?>">
			<input class="form-control m-1" type="hidden" name="date" value="<?= $_POST['date'] ?>">
			<input class="form-control m-1" type="hidden" name="name_rhie" value="<?= $name ?>">
			<input class="form-control m-1" type="hidden" name="sex_rhie" value="<?= $sex ?>">
			<input class="form-control m-1" type="hidden" name="dob_rhie" value="<?= $dob ?>">
			<?php //endif 
				?>
			<input class="form-control m-1" type="hidden" name="id_rhie" value="<?= $documentNumber ?>">
			<input class="form-control m-1" type="hidden" name="doc_type_rhie" value="<?= $documentType ?>">
			<input class="form-control m-1" type="hidden" name="place_rhie" value="<?= $place ?>">
			<button type="submit" class="btn btn-primary"><?= $btname ?></button>
		</form>
		<?php
	}
	?>

	<script>
		const insuranceForm = document.getElementById('insuranceForm');
		const insuranceDropdown = document.getElementById('insuranceDropdown');

		document.getElementById('insuranceForm').addEventListener('submit', function (e) {
			e.preventDefault();
			const selectedLink = document.getElementById('insuranceDropdown').value;
			if (selectedLink) {
				this.action = selectedLink;
				// alert(this.action);
				this.method = "POST";
				this.submit();
			} else {
				alert('Please select an insurance option.');
			}
		});
	</script>

	<script>
		const searchInput = document.getElementById('searchInput');
		const tableBody = document.getElementById('tableBody');
		searchInput.addEventListener('input', function () {
			const searchValue = this.value.toLowerCase();

			// Loop through each row in the table body
			const rows = tableBody.getElementsByTagName('tr');
			for (let i = 0; i < rows.length; i++) {
				const row = rows[i];
				const cells = row.getElementsByTagName('td');

				// Check if any cell in the row contains the search value
				let found = false;
				for (let j = 0; j < cells.length; j++) {
					const cellValue = cells[j].textContent.toLowerCase();
					if (cellValue.includes(searchValue)) {
						found = true;
						break;
					}
				}

				// Show or hide the row based on search result
				if (found) {
					row.style.display = '';
				} else {
					row.style.display = 'none';
				}
			}
		});
	</script>

	<script>
		function toggleFamilyHead() {
			let insurance = document.getElementById("insurance").value;
			let familyHeadContainer = document.getElementById("familyHeadContainer");

			if (insurance === "MUSA") {
				familyHeadContainer.style.display = "block";
			} else {
				familyHeadContainer.style.display = "none";
			}
		}
	</script>




	<?php include('foot.php'); ?>
