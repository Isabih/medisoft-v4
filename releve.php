<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
</head>
<body>
<?php
$med1 = "SELECT *  FROM address ";
$retvalmed1 = mysqli_query($link,$med1);
if(! $retvalmed1 )
{ die('Could not get data: ' . mysqli_error($link)); }    
while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
{
$ds=$rowmed1['district'];
$hc=$rowmed1['hc'];
}
?>
REPUBLIC OF RWANDA <br />
<img src="img/header.JPG" /><br />
MINISTRY OF HEALTH<br />
<?php echo strtoupper($ds); ?>  DISTRICT<br />
<?php echo strtoupper($hc); ?>  HC<br />
<h2> RELEVE DE CAISSE DU  <?php echo $date   ?></h2>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" bordercolor="#999999" cellspacing="0" cellpadding="0">
  <tr bgcolor="#CCCCCC">
    <td><strong>No</strong></td>
    <td><strong>CLIENT NAME</strong></td>
    <td><strong>CLIENT CODE</strong></td>
    <td><strong>RECEIPT ID</strong></td>
    <td><strong>ITEMS</strong></td>
    <td ><strong>TOTAL</strong></td>
    <td ><strong>USER</strong></td>
  </tr>
  <?php
  ini_set('memory_limit', '5000M');
  ini_set('max_execution_time', 0);
  $i=0;
  $gtot=0;
  $products = "SELECT DISTINCT receipt_id,client_name,client_id,user FROM receipt WHERE date='$date' AND active NOT IN(0,2)";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {
               die('Could not get data: '. mysqli_error($link));
            }        
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {
  $i++;
  echo'<tr>';
   echo' <td>'.$i.'</td>';
   echo' <td>'.$row['client_name'].'</td>';
   echo' <td>'.$row['client_id'].'</td>';
   echo' <td>'.$row['receipt_id'].'</td>';
  echo'  <td>';  
  $t=0;
  $tot=0;
/*    $products1 = "SELECT item, unitp, type, qtty,insurance FROM receipt,clients WHERE clients.client_id=receipt.client_id AND receipt_id=".$row['receipt_id']."  AND unitp>0 AND receipt.client_id=".$row['client_id']."";
        $retval1 = mysqli_query($link,$products1);
        if(! $retval1 )
           {
               die('Could not get data: '. mysqli_error($link));
            }                      
         while($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                 {
					 if($row1['type']=='ambulance' && $row1['insurance']=='MUSA')
					 {
						echo $row1['item'];
						echo '(['.$row1['qtty'].'x';
						echo $row1['unitp'];
						echo']/10=';
						echo ($row1['unitp']*$row1['qtty'])/10 .')';
						$t=($row1['unitp']*$row1['qtty'])/10;
						$tot+=$t;					
						echo '<br>'; 
					 }
					 elseif($row1['type']=='ambulance')
					 {
						echo $row1['item'];
						echo '('.$row1['qtty'].'x';
						echo $row1['unitp'];
						echo'=';
						echo $row1['unitp']*$row1['qtty'].')';
						$t=$row1['unitp']*$row1['qtty'];
						$tot+=$t;					
						echo '<br>';
					 }
					 else
					 {
						echo $row1['item'];
						echo '('.$row1['qtty'].'x';
						echo $row1['unitp'];
						echo'=';
						echo $row1['unitp']*$row1['qtty'].')';
						$t=$row1['unitp']*$row1['qtty'];
						$tot+=$t;					
						echo '<br>'; 
					 }
				 }  */
				 
				     $products1 = "SELECT item, type, unitp, qtty FROM receipt WHERE receipt_id=".$row['receipt_id']."  AND unitp>0 AND active NOT IN (0,2) AND client_id=".$row['client_id']."";
        $retval1 = mysqli_query($link,$products1);
        if(! $retval1 )
           {  die('Could not get data: '. mysqli_error($link));    }                         
         while($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                 {
					 $typ=$row1['type'];
					 $itm=$row1['item'];		
		if($typ=='consommable')
		{
$produc = "SELECT consommables.name_consommable, receipt.qtty, receipt.unitp FROM receipt,consommables WHERE receipt.item=consommables.id AND receipt.item='$itm' AND receipt.receipt_id=".$row['receipt_id']." ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {    die('Could not get data: ' . mysqli_error($link));    }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {		
					echo $rw['name_consommable'].'('.$rw['qtty'].'x'.$rw['unitp'].'='. $rw['unitp']*$rw['qtty'].')<br>';
				 }
    }
    if($typ=='Remboursement')
		{
$produc = "SELECT  receipt.qtty, receipt.unitp,receipt.item FROM receipt WHERE receipt.item='$itm' AND receipt.receipt_id=".$row['receipt_id']." ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {    die('Could not get data: ' . mysqli_error($link));    }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {		
					echo $rw['item'].'('.$rw['qtty'].'x'.$rw['unitp'].'='. $rw['unitp']*$rw['qtty'].')<br>';
				 }
		}
						
		if($typ=='med')
		{
$produc = "SELECT products.description, receipt.qtty, receipt.unitp FROM receipt,products WHERE receipt.item=products.prod_id AND receipt.item='$itm' AND receipt.receipt_id=".$row['receipt_id']." ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {   die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {		
					echo $rw['description'].'('.$rw['qtty'].'x'.$rw['unitp'].'='. $rw['unitp']*$rw['qtty'].')<br>';
				 }
		}
						
		if($typ=='TM' && $itm=='MUSA-TM')
		{
$produc = "SELECT receipt.item, receipt.qtty, receipt.unitp FROM receipt WHERE receipt.type='TM' AND receipt.item='MUSA-TM' AND receipt.receipt_id=".$row['receipt_id']." ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           { die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {		
					echo $rw['item'].'('.$rw['qtty'].'x'.$rw['unitp'].'='. $rw['unitp']*$rw['qtty'].')<br>';
				 }
		}
		
		if($typ=='TM' && $itm!=='MUSA-TM')
		{
$produc = "SELECT receipt.item, receipt.qtty, receipt.unitp, acts.act FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.type='TM' AND receipt.item='$itm' AND receipt.receipt_id=".$row['receipt_id']." ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {		
					echo 'TM-'.$rw['act'].'('.$rw['qtty'].'x'.$rw['unitp'].')x10%='. $rw['unitp']*$rw['qtty'].'<br>';
				 }
		}
		
		if($typ=='TM' && strpos($itm, 'TM') !== false)
  		{
$produc = "SELECT item, qtty, unitp FROM receipt WHERE type IN ('TM-AMB','TM') AND item LIKE '%TM-%' AND receipt_id=".$row['receipt_id']." ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 { echo '-'.$rw['item'].'('.$rw['qtty'].'*'.$rw['unitp'].')='.$rw['unitp']*$rw['qtty'].'<br>'; }	  
  		}
						
		if($typ=='soins' || $typ=='ambulance' || $typ=='consultation' || $typ=='laboratoire' || $typ=='hospitalisation')
		{
$produc = "SELECT acts.act, receipt.qtty, receipt.unitp FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.item='$itm' AND receipt.receipt_id=".$row['receipt_id']." ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));   }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {		
					echo $rw['act'].'('.$rw['qtty'].'x'.$rw['unitp'].'='. $rw['unitp']*$rw['qtty'].')<br>';
				 }
		}				
					// if($typ=='TM' && $itm==117 || $itm==121)
					// {
					// $t=$row1['unitp']*$row1['qtty']*0.1;
					// $tot+=$t;	
					// }else{
					$t=$row1['unitp']*$row1['qtty'];
					$tot+=$t;
					// }
				 }  
  $gtot+=$tot;    
  echo'</td>';  
  echo'  <td>'.$tot.'</td>';
   echo' <td>'.$row['user'].'</td>';
 echo' </tr>';        
				}
								
function dette($date1)//show cash  in dettes
  {	  
	  include('link1.php');	  
   $gtotal=0;
	$products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE  date ='$date1'";
        $retval = mysqli_query($con,$products);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($con));
            }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {			   			 
	            $total_dettes= $row['total_dette'];				
				 }				 				 				 				 
					// if ($total_dettes>0)
					 //echo $total_dettes.'  FRW';
					// else 
					// echo 0;    
   $_SESSION['tdette']=$total_dettes;   
   return $total_dettes;   
} //end of show cash  in dettes																
  ?>      
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>Total en Caisse</td>
    <td><?php echo $gtot ?></td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>Dette</td>
    <td><?php echo dette($date) ?></td>
    <td></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td><strong>Total</strong> </td>
    <td><strong><?php echo $gtot + dette($date) ?>  FRW</strong></td>
    <td>&nbsp;</td>
  </tr>
</table>

<h3>Nom, prenom et Signature du caissiere</h3>
............................................................<br />
............................................................
<h3>Nom, prenom et Signature du Comptable</h3>
............................................................<br />
............................................................
<h3>Nom, prenom et Signature du Titulaire</h3>
............................................................<br />
............................................................

</body>
</html>