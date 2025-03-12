<?php
// include('head.php');
// include 'lib/library.php';
session_start();
if (!$_SESSION['name']) {
	header("Location: login.php");
	exit;
}
include 'link.php';

include 'insurances/create_upids.php';

// Handle AJAX request for suggestions
if (isset($_GET['action']) && $_GET['action'] === 'fetch_suggestions') {
	include 'link.php'; // Ensure database connection

	$query = trim(mysqli_real_escape_string($link, $_GET['q'] ?? ''));
	$sql = "SELECT nida, CONCAT(beneficiary, ' ', chef) AS name 
            FROM clients 
            WHERE nida LIKE '%$query%' LIMIT 10";

	$result = mysqli_query($link, $sql);
	$suggestions = [];
	if ($result) {
		while ($row = mysqli_fetch_assoc($result)) {
			$suggestions[] = ['nida' => $row['nida'], 'name' => $row['name']];
		}
	}
	echo json_encode($suggestions);
	exit;
}

$usr=$_SESSION['name'];
$select_query = "SELECT * FROM users WHERE fullname='$usr'";
$select_query_run = mysqli_query($link,$select_query);		
		if($select_query_run)
		{
			if(mysqli_num_rows($select_query_run) > 0)
			{
				$row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC);				
				$use_id=$row['id'];
				$fullname=$row['fullname'];
				$post=$row['post'];
				$username=$row['username'];
				$password=$row['password'];
				$levels=$row['levels'];
			}
			else
			{ die('Error in the SELECT query' . mysqli_error($link));	}
		}

//////////////////////////////////////Inventory////////////////////////////////////////////////////
$user=$use_id;
$datei=date('Y-m-d');
$mf=date('m',strtotime($datei));
$de=date('d',strtotime($datei));
$lastde=date('t',strtotime($datei));

//the day to execute the code or to insert
if($de == 01){
  
  $previous_date = date("Y-m-d", strtotime ( '-1 month' , strtotime ( $datei ) )) ;
  $previous_month = date('m',strtotime($previous_date));
  $previous_year = date('Y',strtotime($previous_date));
  $previous_days=cal_days_in_month(CAL_GREGORIAN,$previous_month,$previous_year);
  $my_desire_date = date(''.$previous_year.'-'.$previous_month.'-'.$previous_days.'');

  //date adjustment test
  // echo "date of :".$datei."\n its previous_date :".$previous_date."\n my_desired_date:".$my_desire_date; 

  // inserting here
  $qry="SELECT DISTINCT prod_id FROM stock";
  $qry_run=mysqli_query($link,$qry);
  if(!$qry_run){die("Could not Select data: ".mysqli_error($link));}	
     while($row=mysqli_fetch_assoc($qry_run))
     {		
        $prid=$row['prod_id'];
        $qr="SELECT * FROM stock WHERE prod_id=$prid ORDER BY stock_id DESC LIMIT 1";
        $qr_run=mysqli_query($link,$qr);
        if(!$qr_run){die("Could not Select data: ".mysqli_error($link));}				
        while($rw=mysqli_fetch_assoc($qr_run))
        {		
        $bchn=$rw['batchno'];
        $exdt=$rw['expdate'];
        $balan=$rw['balance'];
        
        $q="SELECT * FROM stock WHERE prod_id=$prid AND date='$my_desire_date' AND from_to='Inventory' ORDER BY stock_id DESC";
        $qr=mysqli_query($link,$q);
        if(!$qr){die("Could not Select data: ".mysqli_error($link));}
        if(mysqli_num_rows($qr)>0)
        {}else{
        $iz=mysqli_query($link,"INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$my_desire_date','Inventory','$bchn','$exdt',$balan,$user)"); 
        if(! $iz ){  die('Could not Insert data1: ' . mysqli_error($link)); }   	
        }


        }
      }
 
	  // consummables here
	  $qry_con="SELECT DISTINCT consum_id FROM stock_consum";
	  $qry_con_run=mysqli_query($link,$qry_con);
	  if(!$qry_con_run){die("Could not Select data: ".mysqli_error($link));}	
		 while($row=mysqli_fetch_assoc($qry_con_run))
		 {		
			$conid=$row['consum_id'];
			$qrc="SELECT * FROM stock_consum WHERE consum_id=$conid ORDER BY stock_id DESC LIMIT 1";
			$qrc_run=mysqli_query($link,$qrc);
			if(!$qrc_run){die("Could not Select data: ".mysqli_error($link));}				
			while($rw=mysqli_fetch_assoc($qrc_run))
			{		
			$bchn=$rw['batchno'];
			$exdt=$rw['expdate'];
			$balan=$rw['balance'];
			
			$qc="SELECT * FROM stock_consum WHERE consum_id=$conid AND date='$my_desire_date' AND from_to='Inventory' ORDER BY stock_id DESC";
			$qcr=mysqli_query($link,$qc);
			if(!$qcr){die("Could not Select data: ".mysqli_error($link));}
			if(mysqli_num_rows($qcr)>0)
			{}else{
			$izc=mysqli_query($link,"INSERT INTO stock_consum(consum_id,date,from_to,batchno,expdate,balance,user) VALUES ($conid,'$my_desire_date','Inventory','$bchn','$exdt',$balan,$user)"); 
			if(! $izc ){  die('Could not Insert data1: ' . mysqli_error($link)); }   	
			}
			}
		  }  
   
}

/////////////////////////////////////End-Inventory/////////////////////////////////////////////////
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
			xhttp.onreadystatechange = function() {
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
			<div class="card border border-white" style="height: 740px; overflow:hidden;">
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
									<button class="btn btn-info"><span>Generate UPID </span></button>
								</form>
							<?php endif; ?>
						</div>
						<div class="col-5">
							<form action="details.php" method="post" onsubmit="ale(event)" id="formabc"
								class="input-group mb-3 shadow-sm rounded">
								<input type="text" size="50" name="code" id="" class="form-control border border-secondary rounded mr-1"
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
													value="<?= $_POST['nida'] ?>" placeholder="e.g., 1193000000000" required>
											<?php else: ?>
												<div id="documentNumberContainer" class="position-relative mt-3">
													<input class="form-control" type="text" name="documentNumber" id="documentNumber"
														placeholder="e.g., 1193000000000" maxlength="16" required oninput="fetchSuggestions(this.value)">
													<ul id="suggestionsList" class="list-group position-absolute w-100"
														style="z-index: 1000; display: none;"></ul>
												</div>
											<?php endif; ?>
											<input type="hidden" name="code" value="<?= $_POST['code'] ?>">
											<input type="hidden" name="date" value="<?= $_POST['date'] ?>">
										<?php else: ?>
											<div id="documentNumberContainer" class="position-relative mt-3">
												<input class="form-control" type="text" name="documentNumber" id="documentNumber"
													placeholder="e.g., 1193000000000" maxlength="16" required oninput="fetchSuggestions(this.value)">
												<ul id="suggestionsList" class="list-group position-absolute w-100"
													style="z-index: 1000; display: none;"></ul>
											</div>
										<?php endif; ?>
										<button type="submit" class="mt-5 btn btn-primary">Generate UPID</button>
									</form>
								<?php endif; ?>
								<?php if (isset($upid) || isset($_POST['skip_to_insurance'])): ?>
									<?php if (!empty($_POST['code'])) {
										echo "Patient Exist as Code " . $_POST['code'] . "";
										insuranceForm('Details', 'details.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
									} else {
										echo '<div class="d-flex">';
										insuranceForm('MUTUELLE(CBHI)', 'insurances/musa.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										insuranceForm('RSSB(RAMA)', 'insurances/rssb.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										echo '</div>';
										echo '<div class="d-flex">';
										insuranceForm('MMI', 'insurances/mmi.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										insuranceForm('PRIME', 'insurances/prime.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										insuranceForm('PRIVE', 'insurances/prive.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										echo '</div>';
										echo '<div class="d-flex">';
										insuranceForm('RADIANT', 'insurances/radiant.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										insuranceForm('SANLAM', 'insurances/sanlam.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										echo '</div>';
										echo '<div class="d-flex">';
										insuranceForm('INDIGENTS', 'insurances/indigents.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										insuranceForm('PRISONER', 'insurances/prisoner.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										echo '</div>';
										echo '<div class="d-flex">';
										insuranceForm('UR', 'insurances/ur.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										insuranceForm('UBF', 'insurances/ubf.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										insuranceForm('EDEN CARE', 'insurances/eden.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										echo '</div>';
										echo '<div class="d-flex">';
										insuranceForm('Save the Children', 'insurances/children.php', $upid, $documentType, $documentNumber, $name, $sex, $dob, $place);
										echo '</div>';
									}
									?>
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
									<!-- <button type="submit" class="btn btn-primary" id="continueBtn">Continue</button> -->
								<?php endif; ?>
							</fieldset>
							<fieldset class="col-5 shadow-sm rounded" style="overflow-y: scroll; height: 340px;">
								<legend>
									<font color=salmon>TODAY'S NOT PAID CLIENTS</font>
								</legend>
								<div class="col-md-12 form-group d-flex mt-2">
									<input type="text" class="form-control border border-warning" placeholder="Search " id="searchInput">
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
			<input class="form-control m-1" type="hidden" name="insuranceOption" id="insuranceDropdown" value="<?= $action ?>">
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

		document.getElementById('insuranceForm').addEventListener('submit', function(e) {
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
		searchInput.addEventListener('input', function() {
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
		function handleDocumentTypeChange() {
			const documentType = document.getElementById('documentType').value;
			const documentNumberContainer = document.getElementById('documentNumberContainer');
			const documentNumberInput = document.getElementById('documentNumber');

			if (documentType === 'TEMPID') {
				// Hide the input and set its value to 0
				documentNumberContainer.style.display = 'none';
				documentNumberInput.value = '1111111111111111';
			} else {
				// Show the input and clear its value
				documentNumberContainer.style.display = 'block';
				documentNumberInput.value = '';
			}
		}

		function validateForm() {
			const documentType = document.getElementById('documentType').value;
			const documentNumberInput = document.getElementById('documentNumber');

			// Skip validation if 'No Document' is selected
			if (documentType === 'TEMPID') {
				return true;
			}

			// Ensure document number is 16 characters
			if (documentNumberInput.value.length !== 16) {
				alert("Document Number must be exactly 16 characters.");
				return false;
			}

			return true;
		}

		// Fetch suggestions as the user types in the document number field
		function fetchSuggestions(query) {
			const suggestionsList = document.getElementById('suggestionsList');
			suggestionsList.innerHTML = '';
			suggestionsList.style.display = 'none';

			if (query.length < 3) return; // Fetch suggestions only after 3 characters

			fetch(`?action=fetch_suggestions&q=${encodeURIComponent(query)}`)
				.then(response => response.json())
				.then(data => {
					if (data.length > 0) {
						suggestionsList.style.display = 'block';
						data.forEach(item => {
							const li = document.createElement('li');
							li.className = 'list-group-item list-group-item-action';
							li.textContent = `${item.nida} (${item.name})`;
							li.onclick = () => selectSuggestion(item.nida);
							suggestionsList.appendChild(li);
						});
					} else {
						const li = document.createElement('li');
						li.className = 'list-group-item text-danger';
						li.textContent = 'No client found';
						suggestionsList.appendChild(li);
						suggestionsList.style.display = 'block';
					}
				})
				.catch(err => console.error('Error fetching suggestions:', err));
		}

		// Set the selected suggestion in the Document Number field
		function selectSuggestion(nida) {
			document.getElementById('documentNumber').value = nida;
			document.getElementById('suggestionsList').style.display = 'none';
		}
	</script>

	<?php include('foot.php'); ?>