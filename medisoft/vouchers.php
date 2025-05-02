<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>

<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Facture MUSA</title>
</head>
<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php 

session_start();


?>

<?php
include('link.php');
$period=$_GET['p'];


$facyear= date("Y", strtotime($period));
$facmonth =mb_substr($period, 0, 3);
$where=mb_substr($period,9, 15);
switch ($facmonth)
 {
    case "Jan":
        $facmonth="Janvier";
        break;
    case "Feb":
        $facmonth="Fevrier";
        break;
    case "Mar":
        $facmonth="Mars";
        break;
		
	 case "Apr":
        $facmonth="Avril";
        break;
	 case "May":
        $facmonth="Mai";
        break;
	 case "Jun":
        $facmonth="Juin";
        break;
	 case "Jul":
        $facmonth="Juillet";
        break;
	case "Aug":
        $facmonth="Août";
        break;
	case "Sep":
        $facmonth="Septembre";
        break;
	case "Oct":
        $facmonth="Octobre";
        break;
	case "Nov":
        $facmonth="Novembre";
        break;
	case "Dec":
        $facmonth="Decembre";
        break;
						
    default:
        echo "error:WRONG MONTH";
}


?>
<body>
<!--<table width="0" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td width="222" scope="col"><b>PROVINCE/MVK</b></td>
    <th width="17" scope="col">&nbsp;</th>
    <th width="188" scope="col">&nbsp;</th>
  </tr>
  <tr>
    <td scope="row"><b>ADMINISTRATIVE DISTRICT</b></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td scope="row"><b>HEALTH FACILITY<b></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td scope="row"><b>CODE/HEALTH FACILITY</b></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
</table>-->

<br />



<hr />
  <div class="col-md-5 form-group d-flex m-2">
    <!-- <label class="font-weight-bold" for="">Search &emsp;</label> -->
    <input type="text" class="form-control" placeholder="Search Product" id="searchInput">
  </div>

<table style="font-size:13px; border-collapse: collapse;" widtd ="0" border="1" bordercolor="#999999" cellspacing="0" cellpadding="0">
  <tr>
  <th  bgcolor="#DDEEFF" style=" text-transform:uppercase; height:40px; font-size:16px;" colspan="22">S U M M A R Y   OF  V O U C H E R S    F O R   R W A N D A  S O C I A L  S E C U R I T Y  B O A D (R S S B) / CBHI/  <?php echo ''.$facmonth.'-'.$facyear ?></th>
  </tr>
  
  
  
  <tr bgcolor="">
    <td  scope="col"><strong>No</strong></td >
    <td  scope="col"><strong>VOUCHER No</strong></td >
    <td  scope="col"><strong>CODE</strong></td >
    <td  scope="col"><strong>DATE</strong></td >
    <td  scope="col"><strong>MEMBER'S CATEGORY</strong></td >
    <td  scope="col"><strong>BENEFICIARY'S NAMES </strong></td >
   <td  scope="col"><strong>ID NUMBER /  APPLICATION  NUMBER OF  BENEFICIARY</strong></td >
     <td  scope="col"><strong>BENEFICIARY'S AGE</strong></td >
    <td  scope="col"><strong>BENEFICIARY'S SEX</strong></td >
    <td  scope="col"><strong>HEAD HOUSEHOLD'S NAMES </strong></td >
    <td  scope="col"><strong>ID NUMBER /  APPLICATION  NUMBER OF  HEAD OF  HOUSEHOLD</strong></td >
    <td  scope="col"><strong>COST FOR CONSULTATION</strong></td >
   <td  scope="col"><strong>COST FOR LABORATORY TESTS</strong></td >
    <td  scope="col"><strong>COST FOR MEDICAL IMAGING</strong></td >
    <td  scope="col"><strong>COST FOR HOSPITALISATION</strong></td >
    <td  scope="col"><strong>COST FOR PROCEDURES AND MATERIALS</strong></td >
    <td  scope="col"><strong>COST FOR AMBULANCE</strong></td >
    <td  scope="col"><strong>COST FOR OTHER CONSUMABLES</strong></td >
    <td  scope="col"><strong>COST FOR MEDECINES</strong></td >
     <td  scope="col"><strong>TOTAL AMOUNT</strong></td >
    <td  scope="col"><strong>DETERRENT FEES</strong></td >
    <td  scope="col"><strong>TOTAL AMOUNT TO BE PAID</strong></td >
    <!--<td  scope="col"><strong>AMOUNT AFTER VERIFICATION</strong></td >-->

  </tr>
  
  <tr bgcolor="" style=" font-size:10px;">
    <td  scope="col"></td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">&nbsp;</td >
    <td  scope="col">100%</td >
    <td  scope="col">100%</td >
    <td  scope="col">100%</td >
    <td  scope="col">100%</td >
    <td  scope="col">100%</td >
    <td  scope="col">100%</td >
    <td  scope="col">100%</td >
    <td  scope="col">100%</td >
    <td  scope="col">200RWF/0%/10%</td >
    <td  scope="col">TOTAL AMOUNT -DETERRENT FEES</td >
    <td  scope="col"></td >

  </tr>
  
  <tbody id="tableBody">
  
  <?php
  //$period='July-2018';
  
  //$period=date("F-Y", strtotime($date));
  $date=date("Y-m-d", strtotime($period));
  $date2=date("Y-m-t", strtotime($period));
 // echo $date;
                    $i=0;
					
					  
																  $t=0;
                                                                  $gtcons=0;
																  $gtlab=0;
																  $gtimg=0;
																  $gthosp=0;
																  $gtacts=0;
																  $gtconso=0;
																  $gtmed=0;
																  $gtamb=0;
																  $i_gtamb=0;
																  $gtmoderateur=0;
																  $ggt1=0;
																  $ggt=0;
																  $gass=0;
					
					                                              $cons=0;
																  $lab=0;
																  $img=0;
																  $hosp=0;
																  $acts=0;
																  $conso=0;
																  $med=0;
																  $amb=0;
																  $t_amb=0;
																  $moderateur=0;
																  
																  
					while($date<=$date2)
					   {
					                                             
					   $facture1 = "SELECT DISTINCT orders.voucher_no,orders.client_id, orders.date, clients.categorie, clients.beneficiary, clients.famille, clients.age, clients.sex, clients.chef, clients.insurance_code FROM orders RIGHT JOIN clients ON orders.client_id=clients.client_id WHERE orders.period='$period' AND orders.date='$date' AND clients.insurance='MUSA' AND orders.voucher_no != 0 AND (orders.insured=1 OR orders.item='MUSA-TM') ORDER BY orders.voucher_no ASC ";
                                             $retvalfac1 = mysqli_query($link,$facture1);
                                             if(! $retvalfac1 )
                                              {
                                               die('Could not get data: ' . mysqli_error($link));
                                              }    
          
           
                                                 while($rowfac1 = mysqli_fetch_array($retvalfac1, MYSQLI_ASSOC))
                                                        {										 
                                                           $i++;
                                                           echo '<tr>';
                                                           echo'<td>'.$i.'</td>';
														   echo'<td>'.$rowfac1['voucher_no'].'</td>';
														   echo'<td>'.$rowfac1['client_id'].'</td>';
														   $code=$rowfac1['client_id'];
														   echo'<td>'.$rowfac1['date'].'</td>';
														   echo'<td>'.$rowfac1['categorie'].'</td>';
														   $categorie=$rowfac1['categorie'];
														   echo'<td>'.$rowfac1['beneficiary'].'</td>';
														   echo'<td>'.$rowfac1['famille'].'&nbsp</td>';
														   echo'<td>'.$rowfac1['age'].'</td>';
														   echo'<td>'.$rowfac1['sex'].'</td>';
														   echo'<td>'.$rowfac1['chef'].'</td>';
														   echo'<td>'.$rowfac1['insurance_code'].'&nbsp</td>';
														  
														         
																 $tcons=0;
																  $tlab=0;
																  $timg=0;
																  $thosp=0;
																  $tacts=0;
																  $tconso=0;
																  $tmed=0;
																  $tamb=0;
																  $i_tamb=0;
																  $tmoderateur=0;
																  $moderateur=0;
																  $gt=0;
																  $ass=0;
																  $acc=0;
																  $cat=0;
														   
														         $facture = "SELECT * FROM orders WHERE client_id=$code AND date='$date'";
                                                                       $retvalfac = mysqli_query($link,$facture);
                                                                       if(! $retvalfac )
                                                                                {
                                                                            die('Could not get data: ' . mysqli_error($link));
                                                                                }    
          
           
                                                                            while($rowfac = mysqli_fetch_array($retvalfac, MYSQLI_ASSOC))
                                                                                    {
			                                                                        
																		if ($rowfac['type']=='TM'&& $rowfac['insured']==0 && $rowfac['item']=='MUSA-TM')	
															                              {
																							  
																                            $moderateur=$rowfac['unityp'];  
																                            $tmoderateur+=$moderateur; 
																							
															                              }
																					
																					
																					if ($rowfac['insured']==1)
																					{
																					$dt=$rowfac['type'];
																					if ($rowfac['type']=='consultation')	
															                              {
																                            $cons=$rowfac['quantity']*$rowfac['unityp'];  
																                            $tcons+=$cons; 
															                              }
																				    elseif ($rowfac['type']=='laboratoire')	
															                              {
																                            $lab=$rowfac['quantity']*$rowfac['unityp'];  
																                            $tlab+=$lab; 
															                              }
																					elseif ($rowfac['type']=='img')	
															                              {
																                            $img=$rowfac['quantity']*$rowfac['unityp'];  
																                            $timg+=$img; 
															                              }
																				     elseif ($rowfac['type']=='hospitalisation')	
															                              {
																                            $hosp=$rowfac['quantity']*$rowfac['unityp'];  
																                            $thosp+=$hosp; 
															                              }
																					  elseif ($rowfac['type']=='soins')	
															                              {
																						    $acts=$rowfac['quantity']*$rowfac['unityp'];  
																                            $tacts+=$acts;																				 
															                              }
																					   elseif ($rowfac['type']=='consommable')	
															                              {
																							  
																                            $conso=$rowfac['quantity']*$rowfac['unityp'];  
																                            $tconso+=$conso; 
															                              }
																						elseif ($rowfac['type']=='med')	
															                              {
																                            $med=$rowfac['quantity']*$rowfac['unityp'];  
																                            $tmed+=$med; 
															                              }
																						
																						 elseif ($rowfac['type']=='ambulance')	
															                              {
																                            $amb=$rowfac['quantity']*$rowfac['unityp'];  
																                            $tamb+=$amb;
																							
																							if ($categorie>1)
																							 {
																						        $i_amb=$rowfac['quantity']*$rowfac['unityp'];  
																                                $i_tamb+=$i_amb;
																							 }
																							
																							 
															                              }
																				     	}
																					
																					  }
																					  
																   $gt=$tcons+$tlab+$timg+$thosp+$tacts+$tconso+$tmed+$tamb;
																 
																 
																 $tm=$moderateur;
																 
														
															    
																 $gt1=$gt-$tm;
																 
																											 
															
																 
																 
																 
																 
																  if ($tamb>0 && $categorie>1)
																 {
																 $tm1=$tamb*0.1;
																 $tm=$tm+$tm1;
																 $gt1=$gt-$tm;
																 $t++;
																 }
														   
														   
														          $ass=$tm;
																  $gtcons+=$tcons;
																  $gtlab+=$tlab;
																  $gtimg+=$timg;
																  $gthosp+=$thosp;
																  $gtacts+=$tacts;
																  $gtconso+=$tconso;
																  $gtmed+=$tmed;
																  $gtamb+=$tamb;
																  $i_gtamb+=$i_tamb;
																  $gtmoderateur+=$tmoderateur;
																  $ggt+=$gt;
																  $ggt1+=$gt1;
																  $gass+=$ass;
														   
														        echo'<td>'.$tcons.'</td>';
														        echo'<td>'.$tlab.'</td>';	
																echo'<td>'.$timg.'</td>';
																echo'<td>'.$thosp.'</td>';
																echo'<td>'.$tacts.'</td>';	
																echo'<td>'.$tamb.'</td>';
																echo'<td>'.$tconso.'</td>';	
																echo'<td>'.$tmed.'</td>';	
														        echo'<td>'.$gt.'</td>';
																echo'<td>'.$ass.'</td>';
																echo'<td>'.$gt1.'</td>';
																echo'<td></td>';
														   echo '</tr>';
  
														}
														
					
					    $date++;
					   }
  
													     
														 
														
					$i_gtamb=$i_gtamb*0.1;
					$gass=$i_gtamb+$gtmoderateur;	
											
			?>
  
  <tr>
    <td colspan="11" bgcolor="#DDEEFF"><strong>TOTAL</strong></td>
    
    
    <strong><td><?php echo $gtcons ?></td>
    <td><?php echo $gtlab ?></td>
    <td><?php echo $gtimg ?><?php // echo $tmed; ?></td>
    <td><?php echo $gthosp ?></td>
    <td><?php echo $gtacts ?></td>
     <td><?php echo $gtamb ?></td>
    <td><?php echo $gtconso ?></td>
    <td><?php echo $gtmed ?></td>
    <td> <?php echo $ggt ?></td>
    <td><?php echo $gass ?></td>
    <td> <?php echo $ggt1 ?></td>
    <td> </td>

    
    </strong>
  </tr>
  </tbody>

   <?php 
   $grand=$gtcons+$gtlab+$gtimg+$gthosp+$gtacts+$gtconso; 
   $grandmed=$gtmed;  
   ?>
<!--  <tr>
    <td bgcolor="#CCCCCC">&nbsp;</td >
    <td bgcolor="#CCCCCC">&nbsp;</td>
    <td bgcolor="#CCCCCC">&nbsp;</td>
    <td bgcolor="#CCCCCC">&nbsp;</td>
    <td bgcolor="#CCCCCC">&nbsp;</td>
    <td bgcolor="#CCCCCC">&nbsp;</td>
    <td bgcolor="#CCCCCC">&nbsp;</td>
    <td bgcolor="#CCCCCC">&nbsp;</td>
    <td bgcolor="#CCCCCC"><strong>TOTAL</strong></td>
    <td></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td><?php echo $grand ?></td>
    <td><?php echo $grandmed ?></td>
    <td><?php echo ($grand+$grandmed)*85/100 ?></td>
    <td>&nbsp;</td>
  </tr>
--></table>
</body>
<script type="text/javascript">
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('tableBody');

    searchInput.addEventListener('input', function() {
      const searchValue = this.value.toLowerCase();

      // Loop through each row in the table body
      const rows = tableBody.getElementsByTagName('tr');
      for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');

        // Check if any cell in the row contains the search value
        let found = false;
        for (let j = 0; j < cells.length; j++) {
          const cellValue = cells[j].textContent.toLowerCase();
          if (cellValue.includes(searchValue)) {
            found = true;
            break;
          }
        }

        // Show or hide the row based on search result
        if (found) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      }
    });
  </script>
</html>