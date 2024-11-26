<?php
	error_reporting(1|0);
	include('../link.php');
	if(isset($_REQUEST['product'])){
							
		$code=$_REQUEST['product'];
		$insu=$_REQUEST['insu'];
		$id=$_REQUEST['id'];
			// $qry=mysqli_query($link,"SELECT insurance_code FROM clients WHERE client_id='$id'");
			// if(!$qry){ die('Could not get data:'.mysqli_error($link)); }
			// while($row=mysqli_fetch_array($qry,MYSQLI_ASSOC))
			// {                                        
			// 	$insurance_code=$row['insurance_code'];
			// }
		$uid=$_REQUEST['uid'];			
			// $qry_run=mysqli_query($link,"SELECT fullname FROM users WHERE id='$uid'");
			// if(!$qry_run){ die('Could not get data:'.mysqli_error($link)); }
			// while($rows=mysqli_fetch_array($qry_run,MYSQLI_ASSOC))
			// {                                        
			// 	$nurse=$rows['fullname'];
			// }
		$date1=$_REQUEST['date'];
		$date=date('Y-m-d',strtotime($date1));
		// $pack = '{
		// 	"name": "scrape_diag",
		// 	"version": "1.0.0",
		// 	"description": "",
		// 	"main": "index.js",
		// 	"scripts": {
		// 	  "start": "set id='.$insurance_code.' && set nurse='.$nurse.' && set date='.$date.' && set diag='.$code.' && node index.js"
		// 	},
		// 	"keywords": [],
		// 	"author": "",
		// 	"license": "ISC",
		// 	"dependencies": {
		// 		"puppeteer": "^19.8.0"
		// 	}
		//   }';
		  
		//   $file = '../scrap/package.json';
		//   file_put_contents($file, $pack);

		//   include('../scrap/index.php');
		//   $op = shell_exec('npm start');
		//   echo $op.' done';

			// $file_path = '../scrap/diags.json';
			// $last_modified = filemtime($file_path);
			// date_default_timezone_set('Africa/Cairo');
			// echo "The time in New York is: " . date('h:i A');
			// $now = date('his');
			// // $update_interval = 60;
			// echo '<script>alert("'.$now.'")</script>';
			// // while (true) {
			// // Wait for the specified interval
			// // sleep($update_interval);
			// // echo 'hello';  
			// if (filemtime($file_path) > $last_modified) {
			// 	// File has been updated, save the new modification time
			// 	echo '<script>alert("Hello 1 '.$last_modified.'")</script>';
			// 	$last_modified = filemtime($file_path);        
			// 	$op = shell_exec('npm start');
			// 	echo $op;
			// }else{
			// 	echo '<script>alert("Hello 2 '.$last_modified.'")</script>';
			// }
			// }

		$defper = "SELECT * FROM diagnostic WHERE diagnostic LIKE'%$code%'  LIMIT 1";
        $retvalper = mysqli_query($link,$defper);
        if(! $retvalper ){ die('Could not get data: ' . mysqli_error($link)); }                         
		while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
		{
			$sid=$defrowper['id'];				   	    										  
		}		
		if(!empty($sid))								
		{
			echo'<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
			<tr bgcolor="#CCCCCC" >
			<td style="width:500px;"><center>DIAGNOSTICS</center></td>';
			$i=0;
			$defper = "SELECT * FROM diagnostic WHERE diagnostic LIKE'%$code%'  ORDER BY diagnostic ASC LIMIT 1000 ";
			$retvalper = mysqli_query($link,$defper);
			if(! $retvalper ){ die('Could not get data: ' . mysqli_error($link)); }                         
			while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
			{
				$pid=$defrowper['id'];		
				$dig=$defrowper['diagnostic'];		   
				$i++;					 					 
				if ($i%2==0)
				echo'<tr bgcolor="#D9FFD9">';					
				else
				echo'<tr>';
				echo'<form action="" method="post" name="form1" >';				  			   
				echo' <td><span onclick="selectCountry('.$pid.');" class="button4">'.$defrowper['diagnostic'].'</span></td>';				  				   
				echo'</tr>';   				   				        						   														  
			}
			echo'</table>';
			echo'</form>';
		}
		
		// $file = '../scrap/package.json';
		// $dg = '../scrap/diags.json';
		// file_put_contents($file, $pack);
		// // $diagn=file_get_contents($file);
		// $diagn = json_decode(file_get_contents('../scrap/diags.json'));
		
		// echo'<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		// <tr bgcolor="#CCCCCC" >
		// <td style="width:500px;"><center>DIAGNOSTICS</center></td>';
		// $i=0;
		// if($code){

		// 	foreach($diagn as $d=>$gr){	   
		// 		$num =count($gr->diag);
		// 		for($k=1;$k<=$num;$k++)	{
		// 			if ($k%2==0)
		// 			echo'<tr bgcolor="#D9FFD9">';					
		// 			else
		// 			echo'<tr>';
		// 			echo'<form action="" method="post" name="form1" >';	
		// 			echo' <td><span onclick="selectCountry('.$k.');" class="button4">'.$gr->diag[$k].'</span></td>';				  				   
		// 			echo'</tr>';  
		// 		}
		// 	}
		// }
		// echo'</table>';
		// echo'</form>';
		
	}
	
?>

