<?php

	echo'<table border="1" style="font-size:15px; border-collapse: collapse;width:660px;" cellspacing="0" cellpadding="0">
                            <tr bgcolor="#CCCCCC" style="font-weight:bold;">
								<td>BENEFICARY</td>
								<td>CODE</td>						   							 
								<td colspan="">AGE</td>
								<td colspan="">SEX</td>
								<td colspan="">REG DATE</td>
								<td colspan=""></td>
							</tr>						   						   						   
						   ';
						   
$code=$_REQUEST['client'];
$i=0;
$defper = "SELECT * FROM clients WHERE insurance_code ='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  ORDER BY client_id DESC LIMIT 1000 ";
        $retvalper = mysqli_query($link,$defper);
        if(! $retvalper )
           {
               die('Could not get data: ' . mysqli_error($link));
            }    
          
           
         while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                 {
				   $id=$defrowper['client_id'];
				   
				    $i++;
					 
					 
					 if ($i%2==0)
					   echo'<tr bgcolor="#D9FFD9">';
					
					 else
					  echo'<tr>';
				   echo'<form action="pharmacy.php" method="post" target="_parent">';
				   echo'<td>'.strtoupper($defrowper['beneficiary']).'</td>';
				   echo'<td>'.$id.'</td>';
				   echo'<td style="width:80px;">'.$defrowper['age'].'</td>';
				   echo'<td>'.$defrowper['sex'].'</td>';
				   echo'<td style="width:60px;"><input type="hidden" name="code" value="'.$id.'">
				   <input type="date" name="date" size="6" value="'.date('Y-m-d').'"></td>';
				   echo' <td style="width:30px;"><button class="button" onclick="switchVisible();" ><span>+ </span></button></td>';
				   echo'</form>';
				   echo'</tr>';
   
				   
				        
						   
						
										  
	             }
		 echo'</table>';
	
   
				 
    ?>



