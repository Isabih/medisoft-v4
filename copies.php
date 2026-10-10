<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>RELEVE DE CAISSE</title>
</head>

<body>
	<?php
	error_reporting(E_ERROR | E_PARSE);
	include(__DIR__ . '/link.php');
	$choice = $_POST['item'];
	$date = $_POST['date'];

	if ($choice == 'souche')
		include(__DIR__ . '/souche_loader.php');
	else
		include(__DIR__ . '/releve.php');
	?>
</body>

</html>