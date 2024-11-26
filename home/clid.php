<?php
include('../link.php');
$code =$_REQUEST['codec'];	
	echo'<table width="98%" border="1" style="font-size:15px; border-collapse: collapse;" bgcolor="#FFFFFF" cellspacing="0" cellpadding="0">
                            <tr bgcolor="#CCCCCC" >
                         <td>BENEFICARY</td>
						 <td>CODE</td>						
                          <td>NSURANCE CODE </td>
                           <td colspan="">CAT</td>
						   <td colspan="">CHEF DE F.</td>
						   <td colspan="">AGE</td>
						   <td colspan="">SEXE</td>
						   <!--<td colspan="">REG DATE</td>	-->
						   <td colspan="">&nbsp;</td>						   						   						   
						   ';						   
//$code=$_POST['client'];
$i=0;
$defper = "SELECT * FROM clients WHERE insurance_code LIKE'%$code%'  ORDER BY client_id DESC LIMIT 1000 ";
        $retvalper = mysqli_query($link,$defper);
        if(! $retvalper )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                 {
				   $id=$defrowper['client_id'];				   
				    $i++;					 					 
					 if ($i%2==0)
					   echo'<tr bgcolor="#D9FFD9">';					
					 else
					  echo'<tr>';
				   echo'<form action="../details.php" method="post" target="_parent">';
				   echo'<td>'.$defrowper['beneficiary'].'</td>';
				   echo'<td>'.$id.'</td>';
				   echo'<td>'.$defrowper['insurance_code'].'</td>';
				   echo'<td>'.$defrowper['categorie'].'</td>';
				   echo'<td>'.$defrowper['chef'].'</td>';
				   echo'<td>'.$defrowper['age'].'</td>';
				   echo'<td>'.$defrowper['sex'].'</td>';
				   //echo'<td>'.$defrowper['date'].'</td>';
  // echo'<td><input type="hidden" name="code" value="'.$id.'"><input type="text" class="xyz" name="date" size="6" value="'.date('Y-m-d').'"></td>';
	   echo' <td><a target="_parent" href="../details.php?code1='.$id.'&date='.date('Y-m-d').'"><button class="button" style="padding-top:0;padding-bottom:0;"><span>Ok </span></button></a></td>';
				   echo'</form>';
				   echo'</tr>';   				   				        						   																
	             }
		 echo'</table>';			   				 
    ?>
