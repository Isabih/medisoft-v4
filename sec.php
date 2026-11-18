<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
</head>

<body>
	<?php
	include(__DIR__ . '/link.php');
	if (isset($_REQUEST['district'])) {
		$code = $_REQUEST['district'];
		$products = "SELECT distrcode FROM district WHERE distrname='$code'";
		$retval = mysqli_query($link, $products);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			$code = $row['distrcode'];
		}

		$products = "SELECT musasec FROM healthc WHERE distrcode='$code'";
		echo '<select style="width:380px;" name="section" required>';
		echo '<option  value=""></option>';
		$retval = mysqli_query($link, $products);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			echo '<option  value="' . $row['musasec'] . '">' . $row['musasec'] . '</option>';
		}
		echo '<option  value="">-----------------</option>';
		echo '<option  value=""><strong>NON TROUVE</strong></option>';
		echo '</select>';
	}

	if (isset($_REQUEST['districtp'])) {
		$codep = $_REQUEST['districtp'];
		$products = "SELECT district_id FROM districts_client WHERE district='$codep'";
		$retval = mysqli_query($link, $products);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			$codeu = $row['district_id'];
		}

		$products = "SELECT sector,sector_id FROM sectors_client WHERE district_id='$codeu'";
		echo '<select style="width:380px;" name="sector" onchange="getVotepa(this.value)" required>';
		echo '<option  value=""></option>';
		$retval = mysqli_query($link, $products);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			echo '<option  value="' . $row['sector_id'] . '">' . $row['sector'] . '</option>';
		}
		echo '<option  value="">-----------------</option>';
		echo '<option  value=""><strong>NON TROUVE</strong></option>';
		echo '</select>';
	}

	if (isset($_REQUEST['sectorp'])) {
		$codepa = $_REQUEST['sectorp'];
		$products = "SELECT cell,cell_id FROM cells_client WHERE sector_id='$codepa'";
		echo '<select style="width:380px;" name="cell" onchange="getVotepad(this.value)" required>';
		echo '<option  value=""></option>';
		$retval = mysqli_query($link, $products);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			echo '<option  value="' . $row['cell_id'] . '">' . $row['cell'] . '</option>';
		}
		echo '<option  value="">-----------------</option>';
		echo '<option  value=""><strong>NON TROUVE</strong></option>';
		echo '</select>';
	}

	if (isset($_REQUEST['cellp'])) {
		$codepad = $_REQUEST['cellp'];
		$products = "SELECT village,village_id FROM villages WHERE cell_id='$codepad'";
		echo '<select style="width:380px;" name="village" required>';
		echo '<option  value=""></option>';
		$retval = mysqli_query($link, $products);
		if (!$retval) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
			echo '<option  value="' . $row['village_id'] . '">' . $row['village'] . '</option>';
		}
		echo '<option  value="">-----------------</option>';
		echo '<option  value=""><strong>NON TROUVE</strong></option>';
		echo '</select>';
	}
	?>
</body>

</html>