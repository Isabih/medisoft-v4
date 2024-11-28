<?php
include '../link.php';
require 'php/insert_upids.php';

?>

<head>
	<meta charset="utf-8">
	<title>.::MUSA::.</title>
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<script src="../bootstrap/js/jquery.min.js"></script>
	<script src="../bootstrap/js/bootstrap.min.js"></script>
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="../css/home.css">
	<script type="text/javascript" src="../script.js"></script>
	<script src="../scrape_login/suggestions.js"></script>
	<script type="text/javascript" src="getvote.js"></script>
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
	<script>
		var filePath = '../scrape_login/assets/familyInfo.json';
		var previousModifiedTime = null;

		// Function to check if file is updated
		function checkFileUpdated(callback) {
			var xhr = new XMLHttpRequest();
			xhr.open('GET', filePath, true);
			xhr.onreadystatechange = function () {
				if (xhr.readyState === 4 && xhr.status === 200) {
					var modifiedTime = xhr.getResponseHeader('Last-Modified');
					if (modifiedTime !== previousModifiedTime) {
						callback('0');
					} else {
						callback('1');
					}
					previousModifiedTime = modifiedTime;
				}
			};
			xhr.send();
		}
	</script>
</head>

<body>
	<div class="container-fluid bg-info">
		<div class="container">
			<!-- header section -->
			<?php
			require "../php/header.php";
			require "manage_insurance.php";
			createHeaderInsurances('home', 'MUSA', 'Mutuelle de Sante(CBHI)');
			function sanitizeInput($data)
			{
				return htmlspecialchars(trim($data));
			}

			$file = '../scrape_login/assets/' . DIRECTORY_SEPARATOR . 'familyInfo.json';
			$familyInfo = json_decode(file_get_contents('../scrape_login/assets/familyInfo.json'));
			?>
			<!-- header section end -->
			<!-- <div class="row mx-2 rounded"
				style="border-bottom: 2px solid #09f; box-shadow: 0 5px 10px 0 rgba(0, 0, 0, 0.3);">
				<div class="col-5">
					<form method="POST" action="musax.php" onsubmit="senddata(event);alert('You are logged in..!')"
						class="mt-1">
						<div class="row">
							<div class="col-sm-4">
								<input type="text" class="form-control" placeholder="Tel" name="username" id="username"
									value="">
							</div>
							<div class="col-sm-4">
								<input type="password" class="form-control" placeholder="Enter password" name="pswd"
									id="pswd" value="">
							</div>
							<div class="col-sm-4">
								<button type="submit" id="login_btn" class="btn btn-primary">Login</button>
							</div>
						</div>
					</form>
				</div>
				<div class="col-2">
					<a href="../kwivuza.php" target="_blank" class="btn btn-light" style="border: 1px solid #09F; ">
						RSSB Kwivuza
					</a>
				</div>

			</div> -->
			<form method="POST" class="row m-3 p-3" style="height: 480px;" role="form" action="../details.php"
				name="form1" onsubmit="return stringlength(document.form1.insurance_code,16,16)"
				style="overflow-y:auto;">
				<div class="col-3">
					<?php
					if (file_exists($file)):
						?>
						<?php
						$id = $familyInfo[0]->id;
						if (empty($id))
							echo '<input style="font-size:13px;" class="form-control m-1" autocomplete="off" value="" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" required />';
						else
							echo '<input style="font-size:13px;" class="form-control m-1" autocomplete="off" value="' . $id . '" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" required />';
					else:
						?>
						<input style="font-size:13px;" class="form-control m-1" autocomplete="off" value="" type="text"
							size="50" name="insurance_code" onKeyup="getVote2(this.value)"
							placeholder="ID number/ Application Number(if no ID)" required autofocus="autofocus" />
					<?php endif; ?>
					<input id="benes_name" type="text" size="50" class="form-control m-1" placeholder="Select a Name"
						name="beneficiary" onclick="showSuggestions(this.value, 'bene');" autocomplete="off">
					<div id="bene_suggestions" class="list-group position-fixed"
						style="z-index: 1; width: 32%; overflow: auto; max-height: 200px;background:#069;"></div>
					<?php date_location(); ?>
					<div class="d-flex m-1">
						<input type="text" name="tel" id="" class="form-control m-1" placeholder="Telephone">
						<input type="text" name="categorie" id="" class="form-control m-1" placeholder="Category">
					</div>
					<div class="d-flex m-1">
						<span class="bg-light mr-5">Prisoner</span>
						Yes<input type="checkbox" value="yes" name="prisoner" class="mx-2">&emsp;&emsp;&emsp;
						No<input type="checkbox" value="no" name="prisoner" class="mx-2">
					</div>
				</div>
				<div class="col-3">
					<div id="benes_eligibility" class="form-control mb-4"
						style="background: none;border:none;color:green;height:20px;"></div>
					<input id="benes_chef" type="text" class="form-control bg-light m-1" name="chef"
						placeholder="NOM DU CHEF DE MENAGE">
					<?php data_from_rhie_musa($name_rhie, $id_rhie, $dob_rhie, $sex_rhie); ?>
					<input type="text" name="disability" id="" class="form-control m-1" placeholder="Disability">
				</div>
				<div class="col-5">
					<div id="poll2"
						style="z-index:99;border:0px solid #069;height:40vh;width:715px;margin-top:-6px;font-size:4px;color:#000;overflow:auto;">
					</div>
				</div>
				<div class="col-12">
					<input type="hidden" name="insurance" value="MUSA" />
					<button class="btn btn-primary mb-3 mt-2"
						lick="return stringleng(document.form1.abc)"><span>Save</span></button>

				</div>
			</form>
		</div>
	</div>
	<div class="col-lg-5">

	</div>
	<script>
		const insuranceForm = document.getElementById('insuranceForm');
		const insuranceDropdown = document.getElementById('insuranceDropdown');

		insuranceForm.addEventListener('submit', function (e) {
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

	<?php include('../foot.php'); ?>