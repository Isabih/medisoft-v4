<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Laboratory</title>
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
	<?php

	include "../link.php";
	// $sql = "SELECT * FROM acts WHERE type = 'laboratoire' AND unit_label='0.0-0.0 unit' AND less_unit=0 AND great_unit=0 ";
	$sql = "SELECT * FROM acts WHERE type = 'laboratoire' ORDER BY act_id ASC";
	$result = $link->query($sql);
	?>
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
<body>
	<div class="container bg-body">
		<h2>acts</h2>
		<table class="table">
			<thead>
				<tr>
					<th>ID</th>
					<th>Name</th>
					<th>Type</th>
					<th>Less_unit</th>
					<th>Great_unit</th>
					<th>Unit_label</th>
					<th>Action</th>
				</tr>
			</thead>
			<tbody>

				<?php

				if ($result->num_rows > 0) {
					while ($row = $result->fetch_assoc()) {
						$actid = $row['act_id'];
						if ($actid==289 || $actid==288 || $actid==287 || $actid==286 || $actid==285 || $actid==284 || $actid==283 || $actid==282 || $actid==281 || $actid==280 || $actid==278 || $actid==277 || $actid==276 || $actid==275 || $actid==274 || $actid==273 || $actid==272 || $actid==271 || $actid==270 || $actid==269) {
							exams($row);
						}else{
							exams($row);
						}

					}
				}

				function exams($row){

						?>
						<tr>
							<td><?php echo $row['act_id']; ?></td>
							<td><?php echo $row['act']; ?></td>
							<td><?php echo $row['type']; ?></td>
							<td><?php echo $row['less_unit']; ?></td>
							<td><?php echo $row['great_unit']; ?></td>
							<td><?php echo $row['unit_label']; ?></td>
							<td><a class="btn btn-info" href="edit_labor.php?id=<?php echo $row['act_id']; ?>">Edit</a></td>
						</tr>

						<?php       
						
					}
				?>

			</tbody>
		</table>
	</div>
</body>

</html>