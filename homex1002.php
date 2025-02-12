<?php
// include('head.php');
// include 'lib/library.php';
session_start();
if (!$_SESSION['name']) {
	header("Location: login.php");
	exit;
}
include 'link.php';

// include 'insurances/create_upids.php';
// include 'insurances/manage_home.php';

// Handle AJAX request for suggestions
if (isset($_GET['action']) && $_GET['action'] === 'fetch_suggestions') {
	// include 'link.php'; // Ensure database connection

	$query = trim(mysqli_real_escape_string($link, $_GET['q'] ?? ''));
	$sql = "SELECT nida, CONCAT(beneficiary, ' ', chef) AS name FROM clients WHERE nida LIKE '%$query%' LIMIT 10";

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
?>

<head>
	<meta charset="utf-8">
	<title>.::Home::.</title>
	<link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/jquery.dataTables.min.css">
	<script src="bootstrap/js/bootstrap.min.js"></script>
	<link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="css/home.css">
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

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
		.result-item { padding: 10px; border-bottom: 1px solid #ddd; cursor: pointer; }
		.results {
      margin-top: 10px;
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
			// require 'link.php';
			require "php/header.php";
			createHeaderHome('home', 'Home', 'Insurance & UPID generate');
			?>
			<div class="card-header rounded ">
				<div class="row">
					<div class="col-4 rounded h5">
						<!-- Find existing patient using: <font size=+1><b>UPID</b> ,<b>ID</b> , <b>Full Name</b> ,<b>Code</b></font> -->
						<input class="form-control border border-secondary rounded" size="" type="text" id="search" placeholder="Search by Full Name, UPID, Client ID, or NIDA...">

					</div>
					<div class="col-3 ml-4">
						<button type="button" class="btn btn-info ml-4"> + Add Patient</button>
					</div>
					<div class="col-4">
						<form action="details.php" method="post" onsubmit="ale(event)" id="formabc" class=" input-group shadow-sm rounded">
							<input type="text" size="50" name="code" id="" class="form-control border border-secondary rounded mr-1" placeholder="Old case (code:567)">
							<input type="date" name="date" id="" value="<?php echo date('Y-m-d') ?>" class="form-control border border-secondary ml-1">
							<div class="input-group-append">
								<input type="hidden" name="nida" id="" value="1111">
								<button class="btn btn-outline-info" type="submit">OK</button>
							</div>
						</form>
					</div>
				</div>
			</div>
			<div class="card-body">
				<div class="row">
					<div class="col-12" style="height: 500px; overflow-y:scroll;">
						<div class="results" id="results"></div>
						<!-- <div class="pagination" id="pagination"></div> -->
					</div>
					<div class="col-4"></div>
				</div>
			</div>
		</div>
	</div>
	<script src="insurances/js/manage_home.js"></script>

	<script>

	</script>

	<?php include('foot.php'); ?>