<?php require_once __DIR__ . '/../../../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">

<head>
	<?php
	include __DIR__ . '/../../../link_base_url.php';
	?>
	<meta charset="utf-8">
	<title>.::Home::.</title>
	<!-- <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css"> -->
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="bootstrap/css/jquery.dataTables.min.css">
	<script src="<?= ms_vendor('jquery') ?>"></script>
	<script src="bootstrap/js/bootstrap.min.js"></script>
	<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
	<link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="css/home.css">
	<!-- Shared age formatter: plain years from age 1, months under a year, days
	     under a month. Loaded before list_patient.js and every page script so
	     they can all call window.formatAgeDisplay(). Display only - the numeric
	     age field it sits beside is what clinical checks still read. -->
	<script src="app/views/js/age_display.js?v=<?= @filemtime(__DIR__ . '/../js/age_display.js') ?: '1' ?>"></script>
	<script src="app/views/js/list_patient.js?v=<?= @filemtime(__DIR__ . '/../js/list_patient.js') ?: '1' ?>"></script>
	<!-- <script src="app/views/js/get_eligible.js"></script> -->
	<script type="text/javascript" src="script.js"></script>
	<script type="text/javascript" src="scrape_login/suggestions.js"></script>
	<script type="text/javascript" src="app/views/js/getvote.js"></script>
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

		.red-placeholder::placeholder:before {
			content: "*";
			color: salmon;
			/* Set color of placeholder text */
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
		var filePath = 'scrape_login/assets/familyInfo.json';
		var previousModifiedTime = null;

		// Function to check if file is updated
		function checkFileUpdated(callback) {
			var xhr = new XMLHttpRequest();
			xhr.open('GET', filePath, true);
			xhr.onreadystatechange = function() {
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

		const base_url = "<?= BASE_URL ?>";
	</script>
        <?php require_once __DIR__ . '/../../../lang/i18n_tag.php'; ?>
</head>