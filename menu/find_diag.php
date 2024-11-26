<?php
error_reporting(1|0);
include('../link.php');
if(isset($_REQUEST['product']))
{					   
$code=$_REQUEST['product'];
$insu=$_REQUEST['insu'];
$id=$_REQUEST['id'];
$date1=$_REQUEST['date'];
$date=date('Y-m-d',strtotime($date1));
$defper = "SELECT * FROM diagnostic WHERE id='$code' OR icd='$code' OR diagnostic LIKE'%$code%'  LIMIT 1";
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
$defper = "SELECT * FROM diagnostic WHERE id ='$code' OR icd='$code' OR diagnostic LIKE'%$code%'  ORDER BY id DESC LIMIT 1000 ";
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
				
	

   }
				 
    ?>