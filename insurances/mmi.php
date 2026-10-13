<?php
include __DIR__ . '/../link.php';
require __DIR__ . '/php/insert_upids.php';

?>

<head>
	<meta charset="utf-8">
	<title>.::MMI::.</title>
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<script src="../bootstrap/js/jquery.min.js"></script>
	<script src="../bootstrap/js/bootstrap.min.js"></script>
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="../css/home.css">

	<style>
		body {
			margin: 0;
			padding: 0;
			background-image: url('../img/31.jpg');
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
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
	<div class="container-fluid bg-info" style="overflow-y:auto;">
		<div class="container">
			<!-- header section -->
			<?php
			require "../php/header.php";
			createHeaderInsurances('home', 'MMI', 'Military Medical Insurance');
			require "manage_insurance.php";
			?>
			<!-- header section end -->
			<form method="POST" action="../details.php" class="row m-3 p-3" style="height: 440px;" name="form1" onsubmit="return stringlength(document.form1.abc)">
				<div class="col-5">
					<?php date_location(); ?>
					<input type="text" name="tel" id="" class="form-control m-1" placeholder="Telephone">
					<div class="d-flex m-1">
						<input type="text" name="serie" id="" class="form-control m-1" placeholder="No. de feuille	" required>
						<input type="text" name="insurance_code" id="" class="form-control m-1" placeholder="No. d'affiliation	" required>
					</div>
					<input type="text" name="adherent" id="" class="form-control m-1" placeholder="Adherant	">
					<!-- <input type="text" name="" id="" class="form-control m-1" placeholder="Departement affectaire"> -->
					<select style="font-size:13px;" class="form-control m-1" style="font-size:16px;" name="categorie" required>
						<option value="0">0%</option>
						<option value="5">5%</option>
						<option value="10">10%</option>
						<option value="15" selected>15%</option>
						<option value="20">20%</option>
					</select>
					<div class="d-flex m-1">

					</div>
				</div>
				<div class="col-5">
					<?php data_from_rhie($link, $name_rhie, $id_rhie, $dob_rhie, $sex_rhie); ?>
				</div>
				<div class="col-12">
					<button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button>
					<input type="hidden" name="insurance" value="MMI" />

				</div>
			</form>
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
	<script src="location.js"></script>

	<?php include(__DIR__ . '/../foot.php'); ?>