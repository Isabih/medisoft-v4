<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
	<meta charset="utf-8">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<script src="../bootstrap/js/jquery.min.js"></script>
	<script src="../bootstrap/js/bootstrap.min.js"></script>
	<script src="js/manage_products.js"></script>
	<?php
	require 'connect.php';
	?>
</head>

<body>
	<div class="container-fluid">
		<div class="container">
			<!-- form content -->
			<?php
			function td($submit, $name)
			{
				echo '<td>';
				echo '<button type="submit" name="' . $submit . '" class="btn btn-info">' . $name . '</button>';
				echo '</td>';
			}
			?>
			<div class="row">
				<div class="col col-md-12">
					<hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
				</div>
				<div class="col col-md-11 table-responsive">
					<form action="export_json.php" method="post">
						<div class="table-responsive">
							<table class="table table-bordered table-striped table-hover">
								<tbody>
									<tr>
										<?php
										td('posologie', 'POSOLOGIES');
										td('users', 'USERS');
										td('sectors', 'SECTORS');
										td('cells', 'CELLS');
										td('cli_cells', 'CLIENTS CELLS');
										?>
									</tr>
								</tbody>
							</table>
						</div>
					</form>
				</div>

			</div>
			<div class="row">
				<div class="col col-md-12">
					<hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
				</div>
				<div class="col col-md-12 table-responsive">
					<div class="table-responsive">
						<form action="export_json.php" method="post">
							<table class="table table-bordered table-striped table-hover">
								<thead>
									<tr>
										<th style="width: 3%;">Services</th>
										<th colspan="2" style="width: 97%;">Export Json</th>
									</tr>
								</thead>
								<tbody>
									<?php
									function button($title, $name)
									{
										echo '<button name="' . $name . '" class="btn btn-info btn-sm m-1"> ';
										echo strtoupper($title);
										echo '</button>';
									}

									function table_json($title)
									{
									?>
										<tr>
											<td>&nbsp;<?= strtoupper($title) ?></td>
											<td colspan="2">&nbsp;
												<div class="row">
													<div class="col col-md-12" style="display:flex;background:none;">
														<?php
														button('Export ' . $title . ' clients', 'json_' . $title . '_clients');
														button('Export ' . $title . ' ', 'json_' . $title . '');
														button('Export ' . $title . ' LABO', 'json_' . $title . '_labo');
														button('Export ' . $title . ' MED', 'json_' . $title . '_med');
														button('Export ' . $title . ' DIAG', 'json_' . $title . '_diag');
														button('Export ' . $title . ' HOSP', 'json_' . $title . '_hosp');
														button('Export ' . $title . ' SOINS', 'json_' . $title . '_soins');
														?>
													</div>
												</div>
											</td>
										</tr>
									<?php
									}
									table_json('opd');
									table_json('ophthalmology');
									table_json('pcmi');
									table_json('dental');
									table_json('ncds');
									table_json('mental');
									?>

								</tbody>
							</table>
						</form>
					</div>
				</div>
			</div>

			<!-- form content end -->
			<hr style="border-top: 2px solid #ff5252;">
		</div>
	</div>
</body>

</html>