<?php
include('link.php');
if(isset($_REQUEST['product']))
{					   
$code=$_REQUEST['product'];
$defper = "SELECT * FROM consommables WHERE name_consommable LIKE'%$code%'  LIMIT 1";
        $retvalper = mysqli_query($link,$defper);
        if(! $retvalper )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                 {
				   $sid=$defrowper['id'];				   	    										  
	             }		
				if(!empty($sid))								
				{
					echo'<table width="80%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
                            <tr bgcolor="#CCCCCC" >
                         <td style="width:500px;"><center>CONSUMMABLES</center></td>';
$i=0;
$defper = "SELECT * FROM consommables WHERE name_consommable LIKE'%$code%' AND type='medical' ORDER BY name_consommable ASC LIMIT 1000 ";
        $retvalper = mysqli_query($link,$defper);
        if(! $retvalper )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                 {
				   $pid=$defrowper['id'];				   
				    $i++;					 					 
					 if ($i%2==0)
					   echo'<tr bgcolor="#D9FFD9">';					
					 else
					  echo'<tr>';
				   echo'<form action="" method="post" name="form1" >';				 
				   echo'<td><a href="stockform/stock_form_consum.php?product='.$defrowper['id'].'" target="parent"> '.$i.' - '.$defrowper['name_consommable'].' ------> <font color="blue">'.$defrowper['unit_price'].' Rwf</font></a></td>';				
				   echo'</tr>';   				   				        						   														  
	             }
		 echo'</table>';
		 echo'</form>';
				}
   }
				 
    ?>