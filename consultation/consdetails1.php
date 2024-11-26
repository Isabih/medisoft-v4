<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
</head>
<body>
<?php
	session_start();
	include('../link.php');
	$code =$_REQUEST['product'];

	// $clt = json_decode(file_get_contents('../../database/tables/consommables.json'));
	// $i=0;
	// foreach($clt as $consum):
	// 	if($consum->id == '$code'):
	// 	$prev=$consum->qtty;
	// 	if($consum->qtty>=1)
	// 	{
	// 		echo '<font color="green">';
	// 		echo 'stock:<strong>'.$consum->qtty.'</strong>&nbsp;&nbsp;&nbsp;';
	// 		echo'</font>';
	// 	}
	// 	else
	// 	{
	// 		echo '<font color="#FF0000" size="+3">';					
	// 		echo '<strong>Stock out</strong>&nbsp;&nbsp;&nbsp;';
	// 		echo'</font>';
	// 	}
	// 	endif;
	// endforeach;		   				        						   														  

	$products = "SELECT  qtty FROM consommables  WHERE id='$code'";
	$retval = mysqli_query($link,$products);
	if(! $retval )
	{ die('Could not get data: ' . mysqli_error($link)); }                         
	while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
	{  
		$prev=$row['qtty'];
		if($row['qtty']>=1)
		{
			echo '<font color="green">';
			echo 'stock:<strong>'.$row['qtty'].'</strong>&nbsp;&nbsp;&nbsp;';
			echo'</font>';
		}
		else
		{
			echo '<font color="#FF0000" size="+3">';					
			echo '<strong>Stock out</strong>&nbsp;&nbsp;&nbsp;';
			echo'</font>';
		}
	}
?>
</body>

</html>