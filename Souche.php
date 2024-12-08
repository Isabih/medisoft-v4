<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
</head>
<body>
<?php
$receipt=$row1['receipt_id'];
$client_id=$row1['client_id'];
$cname=$row1['client_name'];
$med1 = "SELECT * FROM address ";
$retvalmed1 = mysqli_query($link,$med1);
if(! $retvalmed1 )
	   { die('Could not get data: '.mysqli_error($link));  }                         
	  while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
			  {
				 $ds=$rowmed1['district'];
				 $hc=$rowmed1['hc'];
			   }						   
?>
<center>
<font size="-2" face="Tahoma, Geneva, sans-serif">
<?php 
echo '*****<em>COPY</em>*****<br><br>'; 
?>
REPUBLIC OF RWANDA <br />
MINISTRY OF HEALTH<br />
<?php echo strtoupper($ds); ?>  DISTRICT<br />
<?php echo strtoupper($hc); ?>  HC<br />
-------------------------------------<br />
    RECEIPT #: <?php echo $receipt; ?><br />
-------------------------------------<br />
CLIENT(#:<?php echo $client_id; ?>) <br />
<?php  echo $cname; ?><br />

-------------------------------------<br />
<?php				 
$med=0;
$tot_not=0;
$products = "SELECT * FROM receipt WHERE receipt_id=$receipt AND unitp>0 ";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {   die('Could not get data: '.mysqli_error($link));    }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {			   
			    $type=$row['type'];
			    $item=$row['item'];			   
				$oid=$row['active'];
			   
			   if($type=='consommable')
  {
$produc = "SELECT consommables.name_consommable, receipt.qtty, receipt.unitp FROM receipt,consommables WHERE receipt.item=consommables.id AND receipt.item='$item' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {	echo ''.$rw['name_consommable'].'('.$rw['qtty'].'*'.$rw['unitp'].')='.$rw['unitp']*$rw['qtty'].'<br>';  }
  }
      
   if($type=='med')
  {
$produc = "SELECT products.description, receipt.qtty, receipt.unitp FROM receipt,products WHERE receipt.item=products.prod_id AND receipt.item='$item' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {   echo ''.$rw['description'].'('.$rw['qtty'].'*'.$rw['unitp'].')='.$rw['unitp']*$rw['qtty'].'<br>';	 }
  }
  
    
  if($type=='TM' && $item=='MUSA-TM')
  {
$produc = "SELECT receipt.item, receipt.qtty, receipt.unitp FROM receipt WHERE receipt.type='TM' AND receipt.item='MUSA-TM' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo ''.$rw['item'].'('.$rw['qtty'].'*'.$rw['unitp'].')='.$rw['unitp']*$rw['qtty'].'<br>'; }
  }
  
    
  if($type=='TM' && $item!=='MUSA-TM')
  {
$produc = "SELECT receipt.item, receipt.qtty, receipt.unitp, acts.act FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.type='TM' AND receipt.item='$item' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo 'TM-'.$rw['act'].'('.$rw['qtty'].'*'.$rw['unitp'].')='.$rw['unitp']*$rw['qtty'].'<br>'; }
  }
  
  if($type=='TM' && strpos($item, 'TM') !== false)
  {
$produc = "SELECT receipt.item, receipt.qtty, receipt.unitp FROM receipt WHERE receipt.type='TM' AND receipt.item LIKE '%TM-%' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo ''.$rw['item'].'('.$rw['qtty'].'*'.$rw['unitp'].')='.$rw['unitp']*$rw['qtty'].'<br>'; }	  
  }
    
  if($type=='soins' || $type=='ambulance' || $type=='consultation' || $type=='laboratoire' || $type=='hospitalisation')
  {
$produc="SELECT acts.act,receipt.qtty,receipt.unitp FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.item='$item' AND receipt.receipt_id=$receipt AND receipt.active=$oid";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {  die('Could not get data: ' . mysqli_error($link));  }    
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo ''.$rw['act'].'('.$rw['qtty'].'*'.$rw['unitp'].')='.$rw['unitp']*$rw['qtty'].'<br>'; }
  }	          				
				$tot=$row['qtty']*$row['unitp'];
				$med+=$tot;
				$date=$row['date'];
				$user=$row['user'];			    
				 }
    ?>           
<strong>TOTAL: <?php 
 echo $med+$tot_not;  
 $bt=$med+$tot_not;
 $bigt +=$bt;  
 ?> FRW</strong><br />
-------------------------------------<br />
Date: <?php  echo $date; ?><br />
-------------------------------------<br />
By:<?php  echo $user; ?><br />
</font>
</center>
</body>
</html>