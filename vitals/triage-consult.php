<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
	<meta charset="utf-8">
	<title>Reports Dashboard - Medisoft HIS</title>
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<script src="../bootstrap/js/jquery.min.js"></script>
	<script src="../bootstrap/js/bootstrap.min.js"></script>
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="css/home.css">
	<link rel="stylesheet" href="css/triage.css">
	<?php //include(__DIR__ . '/navbar.php'); 
	?>
	<?php
	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(1 | 0);
	session_start();

	include(__DIR__ . '/lib/library.php');
	$services = $_GET['service'];


	?>

	<style>

	</style>

	<div class="modern-reports-container">
		<!-- <div class="container-fluid"> -->
		<div class="reports-header text-center">
			<?php
			require __DIR__ . "/../php/header.php";
			createHeaderTriage('home', 'Reports Dashboard', 'Comprehensive reporting and analytics');

			?>
		</div>

		<div class="row">
			<div class="col-lg-2">
				<div class="sidebar-nav">
					<!-- <h5 class="mb-3" style="color: #2d3748;">Report Categories</h5> -->
					<nav class="nav flex-column">
						<!-- dashboard -->
						<a class="nav-link-re mt-2 active" href="#" data-target="today_list_vital">
							<i class="fas fa-chart-pie nav-icon"></i>
							Today's List
						</a>
						<!-- detailed item -->

						<a class="nav-link-re mt-2" href="#" data-target="finder">
							<i class="fas fa-file nav-icon"></i>
							Invoice finder
						</a>
						<a class="nav-link-re mt-2" href="#" data-target="souches">
							<i class="fas fa-donate nav-icon"></i>
							Souches
						</a>
						<a class="nav-link-re mt-2" href="#" data-target="analysis">
							<i class="fas fa-chart-line nav-icon"></i>
							Analysis
						</a>
						<a class="nav-link-re mt-2" href="#" data-target="debts">
							<i class="fas fa-bookmark nav-icon"></i>
							Debts
						</a>
						<a class="nav-link-re mt-2" href="#" data-target="deleted">
							<i class="fas fa-eraser nav-icon"></i>
							Deleted
						</a>
						<a class="nav-link-re mt-2" href="#" data-target="received">
							<i class="fas fa-newspaper nav-icon"></i>
							Received Clients
						</a>
					</nav>
				</div>
			</div>

			<div class="col-lg-10">
				<div class="content-panel border border-secondary">
					<iframe id="content-frame" class="content-iframe" src="today_list_vital.php?service=<?= $services ?>"></iframe>
				</div>
			</div>
		</div>
		<!-- </div> -->
	</div>

	<script>
		document.addEventListener('DOMContentLoaded', function() {
			const navLinks = document.querySelectorAll('.nav-link-re');
			const contentFrame = document.getElementById('content-frame');

			const reportUrls = {
				'today_list_vital': 'today_list_vital.php',
				// 'details': 'analysis.php',
				// 'collection_tools': 'new-cashier.php',
				'finder': 'journal/invoice_finder.php',
				'souches': 'journal/souches_report.php',
				'analysis': 'journal/analysis_report.php',
				'debts': 'journal/debts.php',
				// 'users': 'usersx.php',
				'deleted': 'journal/deleted_report.php',
				'received': 'journal/receiveduser_report.php'
			};

			navLinks.forEach(link => {
				link.addEventListener('click', function(e) {
					e.preventDefault();

					// Remove active class from all links
					navLinks.forEach(l => l.classList.remove('active'));

					// Add active class to clicked link
					this.classList.add('active');

					// Update iframe source
					const target = this.getAttribute('data-target');
					if (reportUrls[target]) {
						contentFrame.src = reportUrls[target] + '?service=<?= $services ?>';
					}
				});
			});
		});
	</script>

	<?php include(__DIR__ . '/foot.php'); ?>