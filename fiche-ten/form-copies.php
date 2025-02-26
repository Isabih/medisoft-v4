
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<link rel="shortcut icon" href="../img//favicon.ico" type="image/x-icon"/>
		<?php
			error_reporting(E_ERROR | E_PARSE);
			include('../link.php');
			$choice=$_POST['item'];
			$date=$_POST['date'];				
		?>
		<title>MUSA FORMS | DATE: <?php echo $date; ?></title>    
	</head>
	<body style="background-color:#666;">
		<?php			
			if ($choice=='souche')			  
			include('form_loader.php');		
		?>
	</body>
</html>