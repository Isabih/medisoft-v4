<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>.:EXAMS REPORTS:.</title>
</head>

<body>
	<?php
	//error_reporting(E_ERROR | E_PARSE);
	ini_set('memory_limit', '5000M');
	ini_set('max_execution_time', 0);
	error_reporting(1 | 0);
	include(__DIR__ . '/../link.php');
	$choice = $_POST['item_id'];
	$date1 = $_POST['date1'];
	$date2 = $_POST['date2'];

	include(__DIR__ . '/exrep3.php');
	?>
</body>

</html>