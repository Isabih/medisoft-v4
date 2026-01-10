<?php
session_start();
if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
	exit;
}
include __DIR__ . '/../link_base_url.php';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
	<meta charset="utf-8">
	<title>Laboratory - Result</title>
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<script src="../js/jquery.js"></script>
	<script src="../bootstrap/js/bootstrap.min.js"></script>
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="../css/home.css">
	<link rel="stylesheet" href="../css/sidenav.css">

	<style>
		body {
			margin: 0;
			padding: 0;
			background-image: url('../img/31.jpg');
			background-size: cover;
			background-attachment: fixed;
			font-family: 'Arial', sans-serif;
		}
	</style>
	<script>
		const base_url = "<?= BASE_URL ?>";
	</script>
</head>

<body>
	<div class="container-fluid ">
		<div class="container">

			<!-- header section -->
			<?php
			include __DIR__ . '/../link.php';
			include __DIR__ . '/../link1.php';
			include __DIR__ . '/../link2.php';
			require "../php/header.php";
			require "sections/manage_laboratory.php";
			require "php/manage_laboratory.php";
			createHeaderlaboratory('home', $_SESSION['name'], $_SESSION['post']);
			?>
			<!-- header section end -->

			<!-- content section -->
			<div class="row">
				<div class="col-md-4 col-sm-12 sidebar">
					<?php include __DIR__ . '/../lib/section/inservice-labo.php'; ?>

					<?php
					$dateTime1 = new DateTime('2024-04-22 1:07:55');
					$dateTime2 = new DateTime();
					$difference = $dateTime1->diff($dateTime2);

					if (isset($_POST['submit'])) {
						$service = $_GET["service"];
						$code = $_GET["code"];
						$date = $_GET["date"];
						$insu = $_GET["insu"];
						$pending = $_GET["pending"];
					} elseif (isset($_POST['search'])) {
						$service = $_POST["service"];
						$code = $_POST["code"];
						if (empty($date))
							$date = date('Y-m-d');
						else
							$date = $_POST["date"];
						$insu = $_POST["insu"];
						$pending = $_POST["pending"];
					} elseif (isset($_POST['date'])) {
						$service = $_POST["service"];
						$code = $_POST["code"];
						$date = $_POST["date"];
						$insu = $_POST["insurance"];
						$pending = 0;
					} else {
						$date = date('Y-m-d');
						$service = 0;
						$code = 0;
						$pending = 0;
						$insu = "";
					}

					/* =======================
					   ✅ ADDED: SERVER SIDE PAYMENT GATE FOR PRIVE
					   ======================= */
					$paidCandidates = [
						__DIR__ . '/php/manage_pointage.php',
						__DIR__ . '/../php/manage_pointage.php',
						__DIR__ . '/../pharmacy/php/manage_pointage.php',
						__DIR__ . '/../../pharmacy/php/manage_pointage.php',
						__DIR__ . '/../../../pharmacy/php/manage_pointage.php',
					];

					foreach ($paidCandidates as $f) {
						if (file_exists($f)) {
							require_once $f;
							break;
						}
					}

					if (!function_exists('isPrive')) {
						function isPrive($insu)
						{
							return strtoupper(trim((string)$insu)) === 'PRIVE';
						}
					}

					$blockPrive = false;
					if (!empty($code) && !empty($date) && isPrive($insu)) {
						if (function_exists('paid')) {
							$blockPrive = (paid($link, $code, $date) != 0);
						} else {
							$blockPrive = true; // secure default
						}
					}
					?>
				</div>

				<div class="col-md-8 col-sm-12 mainContent">
					<div class="row">
						<div class="col-md-12 border border-primary rounded bg-white mt-0" style="height: 570px;overflow:auto;">
							<?php
							require_once __DIR__ . '/sections/patient.php';

							// ✅ If PRIVE not paid, do NOT show results
							if ($blockPrive) {
								echo '<div class="p-4">
										<label class="shadow m-4 p-2 bg-danger rounded">
											<font size=+2 color=white>Not PAID (return to reception first to pay)</font>
										</label>
									  </div>';
							} else {
								card_laboratory($link, $insu, $code, $date, $service);
							}
							?>
						</div>
					</div>

					<div class="col-md-12 bg-info rounded m-1">
						<div class="row">
							<div class="col-md-3 m-2 d-flex" id="sms_result">
								<form action="?code=<?= $code ?>&service=<?= $service ?>&pending=<?= $pending ?>&insu=<?= $insu ?>" method="post" class="d-flex">
									<?php discharge($link, $code, $date); ?>
								</form>

								<form action="?code=<?= $code ?>&service=<?= $service ?>&pending=<?= $pending ?>&insu=<?= $insu ?>&date=<?= $date ?>" method="post" class="d-flex">
									<?php sending_sms($link, $code, $date); ?>
								</form>
							</div>

							<div class="col-md-2 m-2">
								<b>Pending</b>:
								<font color="salmon" size=+1>
									<span style="background:indigo;padding:3px;border-radius: 4px; margin:3px;">
										<?= $pending; ?>
									</span>
								</font>
							</div>

							<?php diag_nurse($link, $code); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<script>
		const searchInput = document.getElementById('searchInput');
		const tableBody = document.getElementById('tableBody');

		if (searchInput && tableBody) {
			searchInput.addEventListener('input', function() {
				const searchValue = this.value.toLowerCase();
				const rows = tableBody.getElementsByTagName('tr');
				for (let i = 0; i < rows.length; i++) {
					const row = rows[i];
					const cells = row.getElementsByTagName('td');
					let found = false;
					for (let j = 0; j < cells.length; j++) {
						const cellValue = cells[j].textContent.toLowerCase();
						if (cellValue.includes(searchValue)) {
							found = true;
							break;
						}
					}
					row.style.display = found ? '' : 'none';
				}
			});
		}
	</script>

	<script type="text/javascript" src="../js/jquery.js"></script>
	<script type="text/javascript" src="../bootstrap/js/bootstrap.js"></script>
</body>

</html>
