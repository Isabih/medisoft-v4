<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>.:EXAMS REPORTS:.</title>
</head>

<body>
	<?php
	//error_reporting(E_ERROR | E_PARSE);
	include(__DIR__ . '/../link.php');
	$choice = $_POST['item'];
	$date1 = $_POST['date1'];
	$date2 = $_POST['date2'];
	if ($choice == 'stool')
		include(__DIR__ . '/stool.php');
	elseif ($choice == 'ecbu')
		include(__DIR__ . '/ecbu.php');
	elseif ($choice == 'nfs')
		include(__DIR__ . '/nfs.php');
	elseif ($choice == 'cpn')
		include(__DIR__ . '/cpn.php');
	elseif ($choice == 'biochimie')
		include(__DIR__ . '/biochimie.php');
	elseif ($choice == 'vl')
		include(__DIR__ . '/vl.php');
	elseif ($choice == 'rpr')
		include(__DIR__ . '/rpr.php');
	elseif ($choice == 'cd4')
		include(__DIR__ . '/cd4.php');
	elseif ($choice == 'hepatitis')
		include(__DIR__ . '/hepatitis.php');
	elseif ($choice == 'hiv')
		include(__DIR__ . '/hiv.php');
	elseif ($choice == 'Selles/Stool')
		include(__DIR__ . '/selle.php');
	else
		include(__DIR__ . '/ge.php');
	?>
</body>

</html>