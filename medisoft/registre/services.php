<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
include('../link.php');
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: logout.php");
	}
}
$_SESSION['timeout'] = time();
/////////////////////	

if (isset($_POST['opd'])) {
	// $db_name=$_POST['opd'];

	$folder_name = $_POST['db'];

	// Check if the folder already exists
	if (!is_dir($folder_name)) {
		// Create the folder
		if (mkdir('../../database/' . $folder_name)) {

			// echo '<input type="text" name="">';
		} else {
			// echo "Failed to create folder.";
		}
	} else {
		echo "Folder already exists.";
	}
}



?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="refresh" content="">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
	<link rel="stylesheet" href="../css/medisoft.css">
</head>

<body>
	<form action="services.php" method="post">
		<div class="container" style="margin-left:20%;margin-right:20%;">
			<div>
				<label for="">Database name: </label>
				<input type="text" class="form-control" name="db">&nbsp;
				<button class="button" name="opd" style="padding-left: 30px;padding-right:30px;"><span>OK</span></button>
			</div>
			<div>
				<!-- <button class="button" name="pcmi" style="padding-left: 30px;padding-right:30px;"><span>PCMI</span></button> -->
				<!-- <button class="button" name="red" style="padding-left: 30px;padding-right:30px;"><span>RED</span></button> -->
				<!-- <button class="button" name="yellow" style="padding-left: 30px;padding-right:30px;"><span>YELLOW</span></button> -->
			</div>
		</div>
	</form>
	<form action="generator.php" method="POST" target="_blank">
		<center>
			<h3>Select a period</h3>
			<table style="width: 20%; margin-left:20%; ">
				<tr>
					<td>Period:</td>
					<td><select name="periode">
							<?php
							//====connection===
							if (isset($_POST['opd']))
								$db = $_POST['db'];
							if (isset($_POST['pcmi']))
								$db = $_POST['db'];
							if (isset($_POST['red']))
								$db = $_POST['db'];
							if (isset($_POST['yellow']))
								$db = $_POST['db'];
							$conn = mysqli_connect("localhost", "root", "raymond1", $db);

							// ================
							if (isset($_POST['opd']))
								$per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM evaluations_old";
							if (isset($_POST['pcmi']))
								$per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM evaluations";
							if (isset($_POST['red']))
								$per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM evaluations_red";
							if (isset($_POST['yellow']))
								$per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM evaluations_yellow";
							$retvalper = mysqli_query($conn, $per);
							if (!$retvalper) {
								die('Could not get data: ' . mysqli_error($conn));
							}
							while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
								$facmonth = $rowper['d'];
								$year = $rowper['y'];
								if ($facmonth == 11 || $facmonth == 12) {
									$v = $year . '-' . $rowper['d'];
								} else {
									$v = $year . '-0' . $rowper['d'];
								}
								switch ($facmonth) {
									case "1":
										$facmonth = "January";
										break;
									case "2":
										$facmonth = "February";
										break;
									case "3":
										$facmonth = "March";
										break;
									case "4":
										$facmonth = "April";
										break;
									case "5":
										$facmonth = "May";
										break;
									case "6":
										$facmonth = "June";
										break;
									case "7":
										$facmonth = "July";
										break;
									case "8":
										$facmonth = "August";
										break;
									case "9":
										$facmonth = "September";
										break;
									case "10":
										$facmonth = "October";
										break;
									case "11":
										$facmonth = "November";
										break;
									case "12":
										$facmonth = "December";
										break;
									default:
										echo "error:WRONG MONTH";
								}
								echo '<option value="' . $facmonth . '-' . $year . '">' . $facmonth . '-' . $year . '</option>';
							}
							?>
						</select>

						<?php
						if (isset($_POST['opd'])) {

							echo 'OPD';
							echo '<input type="hidden" name="dbname" value="' . $_POST['db'] . '">';
						}
						if (isset($_POST['pcmi'])) {

							echo 'PCMI';
							echo 'PCMI';
						}
						if (isset($_POST['red']))
							echo 'RED';
						if (isset($_POST['yellow']))
							echo 'YELLOW';
						?>
					</td>
					<td>Services:</td>
					<td>
						<select name="service">
							<option value="1">OPD</option>
							<option value="3">OPHTHALMOLOGY</option>
							<option value="7">PCMI</option>
							<option value="9">Dental</option>
							<option value="10">NCDs</option>
							<option value="11">Mental</option>
						</select>
						<?php
							if (isset($_POST['opd']))
							$db = $_POST['db'];
						?>
						<input type="hidden" name="db1" value="<?=$db?>">
					</td>
					<td>
						<select name="diag">
							<option value="diags">Diags</option>
							<option value="diagnostic">Diagnostic</option>
							
						</select>
						
						
					</td>
					<td><button name="service1" class="button"><span>OK</span></button></td>
				</tr>
			</table>
		</center>
	</form>
</body>

</html>