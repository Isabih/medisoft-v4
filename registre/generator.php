<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
	<meta charset="utf-8">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<script src="../bootstrap/js/jquery.min.js"></script>
	<script src="../bootstrap/js/bootstrap.min.js"></script>
	<script src="js/manage_products.js"></script>
	<?php
	error_reporting(1 | 0);

	$periode = $_POST['periode'];
	$serv = $_POST['service'];
	$db = $_POST['dbname'];
	require 'connect.php';
	if ($serv == 1 || $serv == 7)
		require 'queries.php';
	else
		require 'queries_all.php';

	if (isset($_POST['service1'])) {

		$folder_name1 = $_POST['service'];
		$db_name = $_POST['db1'];
		if ($folder_name1 == 1)
			$service = 'opd';
		if ($folder_name1 == 3)
			$service = 'ophthalmology';
		if ($folder_name1 == 7)
			$service = 'pcmi';
		if ($folder_name1 == 9)
			$service = 'dental';
		if ($folder_name1 == 10)
			$service = 'ncds';
		if ($folder_name1 == 11)
			$service = 'mental';
		// Check if the folder already exists
		if (!is_dir($folder_name1)) {
			// Create the folder
			if (mkdir('../../database/' . $db_name . '/' . $service)) {

				echo "Folder created successfully.";
			} else {
				echo "Failed to create folder.";
			}
		} else {
			echo "Folder already exists.";
		}
	}
	?>
</head>

<body>
	<div class="container-fluid">
		<!-- form content -->
		<div class="row m-4">
			<?php
			function tablet($service, $fun, $reset, $periode, $db, $serv)
			{
			?>
				<div class="col col-md-12">
					<hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
				</div>
				<div class="col col-md-11 table-responsive">
					<div class="table-responsive">
						<form action="generator.php" method="post">
							<table class="table table-bordered table-striped table-hover">
								<thead>
									<tr>
										<th style="width: 5%;">View Name</th>
										<!-- <th style="width: 5%;">View Name</th> -->
										<th style="width: 15%;">Create Views <?= $periode ?></th>
										<th style="width: 5%;">Action</th>
									</tr>

								</thead>
								<tbody>
									<tr>
										<td>
											&nbsp;<?= strtoupper($service) ?>
										</td>
										<td>&nbsp;
											<?php $fun($periode, $db, $serv); ?>
										</td>
										<td>&nbsp;
											<button name="<?= $reset ?>" class="btn btn-success btn-sm"> Reset </button>
										</td>
									</tr>
								</tbody>
							</table>
						</form>
					</div>
				</div>
			<?php
			}
			if ($serv == 1)
				$service = 'opd';
			if ($serv == 3)
				$service = 'ophthalmology';
			if ($serv == 7)
				$service = 'pcmi';
			if ($serv == 9)
				$service = 'dental';
			if ($serv == 10)
				$service = 'ncds';
			if ($serv == 11)
				$service = 'mental';
			tablet($service, 'condition_opd', 'reset_opd', $periode, $db, $serv);
			?>

		</div>

		<!-- form content end -->
		<hr class="ml-4" style="border-top: 2px solid #ff5252;">
	</div>
</body>

</html>