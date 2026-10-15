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
<?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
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

		</div>
	</div>

	<div class="container mt-5 ">
    <div class="card shadow p-4">
        <h4 class="mb-3">Add New Patient</h4>
    
        
        <!-- Fetch Client Section -->
        <div class="mb-3">
            <label class="form-label">Fetch Existing Patient</label>
            <div class="input-group">
                <input type="text" id="fetch_nid" class="form-control" placeholder="Enter National ID">
                <button type="button" class="btn btn-primary" onclick="fetchPatient()">Fetch</button>
            </div>
        </div>

        <form action="/add-patient" method="POST">
            <!-- National ID & Passport Number -->
            <div class="mb-3 row">
                <label class="col-sm-4 col-form-label">National ID & Passport Number</label>
                <div class="col-sm-8">
                    <div class="input-group">
                        <input type="text" name="nid" id="nid" class="form-control" placeholder="Enter national ID number" required>
                        <button type="button" class="btn btn-primary" onclick="fetchFromNIDA()">Fetch from NIDA</button>
                    </div>
                    <input type="text" name="passport_number" id="passport_number" class="form-control mt-2" placeholder="Enter passport number">
                </div>
            </div>
            
            <!-- Full Name & Health Facility -->
            <div class="mb-3 row">
                <label class="col-sm-4 col-form-label">Full Name & Health Facility</label>
                <div class="col-sm-8">
                    <input type="text" name="name" id="name" class="form-control" placeholder="Enter full name" required>
                    <select name="health_facility" id="health_facility" class="form-control mt-2" required>
                        <option value="">Select health facility</option>
                        <!-- Populate health facilities here -->
                    </select>
                </div>
            </div>
            
            <!-- Date of Birth & Gender -->
            <div class="mb-3 row">
                <label class="col-sm-4 col-form-label">Date of Birth & Gender</label>
                <div class="col-sm-8">
                    <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" required>
                    <select name="gender" id="gender" class="form-control mt-2" required>
                        <option value="">Select gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            
            <!-- Address, City & Village -->
            <div class="mb-3 row">
                <label class="col-sm-4 col-form-label">Address, City & Village</label>
                <div class="col-sm-8">
                    <input type="text" name="address" id="address" class="form-control" placeholder="Enter address" required>
                    <input type="text" name="city" id="city" class="form-control mt-2" placeholder="Enter city" required>
                    <input type="text" name="village" id="village" class="form-control mt-2" placeholder="Enter village" required>
                </div>
            </div>
            
            <!-- Phone Number & Email -->
            <div class="mb-3 row">
                <label class="col-sm-4 col-form-label">Phone Number & Email Address</label>
                <div class="col-sm-8">
                    <input type="text" name="phone_number" id="phone_number" class="form-control" placeholder="Enter phone number" required>
                    <input type="email" name="email" id="email" class="form-control mt-2" placeholder="Enter email">
                </div>
            </div>
            
            <!-- Insurances & Family Head NID -->
            <div class="mb-3 row">
                <label class="col-sm-4 col-form-label">Insurances & Family Head NID</label>
                <div class="col-sm-8">
                    <select name="insurances[]" id="insurances" class="form-control" multiple required>
                        <!-- Populate insurances here -->
                    </select>
                    <input type="text" name="family_head_nid" id="family_head_nid" class="form-control mt-2" placeholder="Enter Family Head NID">
                </div>
            </div>
            
            <!-- Submit Button -->
            <div class="text-end">
                <button type="submit" class="btn btn-primary">Add Patient</button>
            </div>
        </form>
    </div>
</div>

<script>
    function fetchPatient() {
        let nid = document.getElementById('fetch_nid').value;
        if (nid.trim() === '') {
            alert('Please enter a National ID');
            return;
        }
        fetch(`/fetch-patient?nid=${nid}`)
            .then(response => response.json())
            .then(data => {
                if (data) {
                    document.getElementById('nid').value = data.nid;
                    document.getElementById('name').value = data.name;
                    document.getElementById('date_of_birth').value = data.date_of_birth;
                    document.getElementById('gender').value = data.gender;
                    document.getElementById('address').value = data.address;
                    document.getElementById('city').value = data.city;
                    document.getElementById('village').value = data.village;
                    document.getElementById('phone_number').value = data.phone_number;
                    document.getElementById('email').value = data.email;
                    document.getElementById('family_head_nid').value = data.family_head_nid;
                } else {
                    alert('Patient not found');
                }
            });
    }
    
    function fetchFromNIDA() {
        let nid = document.getElementById('nid').value;
        if (nid.trim() === '') {
            alert('Please enter a National ID');
            return;
        }
        fetch(`/fetch-from-nida?nid=${nid}`)
            .then(response => response.json())
            .then(data => {
                if (data) {
                    document.getElementById('name').value = data.name;
                    document.getElementById('date_of_birth').value = data.date_of_birth;
                    document.getElementById('gender').value = data.gender;
                } else {
                    alert('Data not found in NIDA');
                }
            });
    }
</script>




	<?php include('foot.php'); ?>