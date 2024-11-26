<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon"/>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>.:EXAMS REPORTS:.</title>
	</head>
	<body>
		<?php
			//error_reporting(E_ERROR | E_PARSE);
			include('../link.php');
			$choice=$_POST['item'];
			$date1=$_POST['date1'];
			$date2=$_POST['date2'];
			if ($choice=='stool')	
			include('stool.php');
			elseif ($choice=='ecbu')	
			include('ecbu.php');
			elseif ($choice=='nfs')	
			include('nfs.php');
			elseif ($choice=='cpn')	
			include('cpn.php');
			elseif ($choice=='biochimie')	
			include('biochimie.php');
			elseif ($choice=='vl')	
			include('vl.php');
			elseif ($choice=='rpr')	
			include('rpr.php');
			elseif ($choice=='cd4')	
			include('cd4.php');
			elseif ($choice=='hepatitis')	
			include('hepatitis.php');
			elseif ($choice=='hiv')	
			include('hiv.php');
			elseif ($choice=='Selles/Stool')	
			include('selle.php');
			else 
			include('ge.php');
		?>
	</body>
</html>