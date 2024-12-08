<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="refresh" content="">
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>.::MEDICAMENTS</title>
<?php 
error_reporting(E_ERROR | E_PARSE);
session_start();
if(!$_SESSION['name']){
    header("Location: login.php");
    exit;
} 
$name=$_SESSION['name'];
?>
<?php
include('link.php');
?>
<style>
.coment:hover{
		box-shadow: 0px 0px 10px 0px #000;
		background-color:#C5E2E2;		
}
.button {
	border:hidden;
  display: inline-block;
  border-radius: 4px;
  background-color:#069;
  color: #FFFFFF;
  text-align: center;
  font-size: 16px;
  padding: 7px;
  width: auto;
  transition: all 0.5s;
  cursor: pointer;
  margin: 2px;
}
.button span {
  cursor: pointer;
  display: inline-block;
  position: relative;
  transition: 0.5s;
}
.button span:after {
  content: '»';
  position: absolute;
  opacity: 0;
  top: 0;
  right: -20px;
  transition: 0.5s;
}
.button:hover span {
  padding-right: 25px;
}
.button:hover span:after {
  opacity: 1;
  right: 0;
}
input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
</style>
</head>
<body bgcolor="">
<?php	
	if(isset($_POST['receipt']))
                     {						 
						 $receipt=$_POST['receipt'];
						 $i=1;
						$tm=0;
	$products = "SELECT * FROM receipt WHERE receipt_id = $receipt LIMIT 1 ";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {			   
			   $id=$row['client_id'];
			   $date=$row['date'];
			   $cname=$row['client_name'];
			   $name=$_SESSION['name'];			   
			   $tm2=mb_substr($row['item'], 0, 2);
			   if ($tm2=='TM')
			   {    if ($tm==0)
				   $tm=$row['unitp'];
			   }
			echo '<strong>Name:</strong>'.$row['client_name'].'<br>';
			echo '<strong>Date:</strong>'.$row['date'].'<br>';
			echo '<strong>Receipt#:</strong>'.$row['receipt_id'].'<br>'; 			   			
				 }
				 }				 				 				 
	?>            
    <br />
<?php    
if(isset($_POST['receipt']))                     {    
echo ' <table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
		<tr bgcolor="#D7D7D7">
		  <td><strong>NO.</strong></td>
		  <td><strong>Item description</strong></td>
		  <td><strong>Qtty</strong></td>
		  <td><strong>U. Price</strong></td>
		  <td><strong>Total</strong></td>
		</tr>';						 
						 $receipt=$_POST['receipt'];
						 $gt=0;
						 $i=1;
						 $active=1;				
	$products = "SELECT * FROM receipt WHERE receipt_id =$receipt";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {  die('Could not get data: ' . mysqli_error($link));   }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {			   
				 $itm=$row['item'];
			   	 $typ=$row['type'];
				 $oid=$row['active'];			 
			   if($typ=='consommable')
		{
$produc = "SELECT consommables.name_consommable, receipt.qtty, receipt.unitp FROM receipt,consommables WHERE receipt.item=consommables.id AND receipt.item='$itm' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {			   			   
	echo '<tr><td>'.$i++.'</td><td>'.$rw['name_consommable'].'</td><td>'.$rw['qtty'].'</td><td>'.$rw['unitp'].'</td><td>'.$rw['qtty']*$rw['unitp'].'</td>';
				 }
		}
		
		
		
		if($typ=='med')
		{
$produc = "SELECT products.description, receipt.qtty, receipt.unitp FROM receipt,products WHERE receipt.item=products.prod_id AND receipt.item='$itm' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {			   			   
	echo '<tr><td>'.$i++.'</td><td>'.$rw['description'].'</td><td>'.$rw['qtty'].'</td><td>'.$rw['unitp'].'</td><td>'.$rw['qtty']*$rw['unitp'].'</td>';
				 }
		}
		
		
		
		if($typ=='TM')
		{
$produc = "SELECT receipt.item, receipt.qtty, receipt.unitp FROM receipt WHERE receipt.type='TM' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {	$itmz=$rw['item'];		   
				 if($itmz=='MUSA-TM')			   
	{echo '<tr><td>'.$i++.'</td><td>'.$rw['item'].'</td><td>'.$rw['qtty'].'</td><td>'.$rw['unitp'].'</td><td>'.$rw['qtty']*$rw['unitp'].'</td>';}
					else
	{echo '<tr><td>'.$i++.'</td><td>TM-Ambulance</td><td>'.$rw['qtty'].'</td><td>'.$rw['unitp'].'</td><td>'.$rw['qtty']*$rw['unitp'].'</td>';}
				 }
		}
		
		
		
		if($typ=='soins' || $typ=='ambulance' || $typ=='consultation' || $typ=='laboratoire' || $typ=='hospitalisation')
		{
$produc="SELECT acts.act,receipt.qtty,receipt.unitp FROM receipt,acts WHERE receipt.item=acts.act_id AND receipt.item='$itm' AND receipt.receipt_id=$receipt AND receipt.active=$oid ";
        $retv = mysqli_query($link, $produc);
        if(! $retv )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {			   			   
					if($itm==10 || $itm==11 || $itm==12 || $itm==113 || $itm==114 || $itm==115 || $itm==110 || $itm==111 || $itm==112 || $itm==127 || $itm==125 || $itm==124 || $itm==126 || $itm==133 || $itm==130 || $itm==131 || $itm==132){}else
					{
	echo '<tr><td>'.$i++.'</td><td>'.$rw['act'].'</td><td>'.$rw['qtty'].'</td><td>'.$rw['unitp'].'</td><td>'.$rw['qtty']*$rw['unitp'].'</td>';
					}
				 }
		}    
				if ($row['active']==0)
				      $reason=$row['why'];				   
					  $tot=$row['qtty']*$row['unitp'];
					  $gt+=$tot;			   
				 }
				}
	?>
  <tr>
    <td colspan="4"><strong> <?php 	if(isset($_POST['receipt']))   {  echo' TOTAL';	 }   ?></strong></td>   
    <td><strong> <?php  if(isset($_POST['receipt']))  {	echo $gt; }	 ?></strong></td>
  </tr>
</table>
<?php
if (!empty($reason))
           {
			   echo '<strong> <font color="#FF0000">NB: CANCELED due:&nbsp;</strong>'.$reason.'</font><br><br>';			   
		   }				   				   
	if(isset($_POST['receipt']))
          {
		$_SESSION['cname']=$cname;
		$_SESSION['name']=$name;
		$_SESSION['tm']=$tm;
		$_SESSION['gt']=$gt;
echo'<table border="0"><tr>';
echo '<td><a  href="receipt_copy.php?receipt='.$receipt.' &client_id='.$id.'&cname='.$cname.'"  onclick="return hs.htmlExpand(this, { objectType:'.'iframe'.'} )"><img  src="img/print-button.png" width="24" height="24" /></a></td>';
if($_SESSION['acc']=='accountant' || $_SESSION['titu']=='titulaire' || $_SESSION['adm']=='admin')
{
echo '<td>';
echo'<form action="d.php" method="POST">';
echo'<input type="hidden" name="creceipt" value="'.$receipt.'">';
echo'<input type="hidden" name="gt" value="'.$gt.'">';
echo'<input type="hidden" name="cancel" value="1">';
echo'<button class="button" ><span>Cancel</span></button>';
echo'</form></td><td>';
echo'<form action="d.php" method="POST">';
echo'<input type="hidden" name="creceipt" value="'.$receipt.'">';
echo'<input type="hidden" name="client_id" value="'.$id.'">';
echo'<input type="hidden" name="date" value="'.$date.'">';
echo'<input type="hidden" name="gt" value="'.$gt.'">';
echo'<input type="hidden" name="dette" value="1">';
echo'<button class="button" ><span>Dette</span></button>';
echo'</form>';
echo '</td>';
}
else
echo '<span style="color:green; font-size:20px;"><b>To Cancel a Receipt or to Register a Debt, Ask permission from The Accountant or Titulaire!</b></span>';
}
?>
<div class="coment" style=" padding: 5px; border-radius: 10px; box-shadow: 20px; position: absolute; left: 383px; top: 6px;">
<?php
if(isset($_POST['cancel']))
                     {
						 $creceipt=$_POST['creceipt'];
						  $gt=$_POST['gt'];												
						echo'<br />
<form action="d.php" method="post">
<strong>REASON TO CANCEL (#'.$creceipt.',  Amount: '.$gt.'FRW)</strong><hr>
<input type="hidden" name="receipt" value="'.$creceipt.'" />
<textarea name="why" rows="5" cols="50"></textarea><br />
<button class="button" ><span>Cancel</span></button>
</form>
</div>';	 
					 }					 					 
		if(isset($_POST['why']))
                     {
						 $receipt=$_POST['receipt'];
						 $why=$_POST['why'];
						  mysqli_query($link,"UPDATE receipt SET active ='0', why='$why'  WHERE receipt_id =$receipt");
						  echo'Invoice canceled';
//<!--*****************************************************************************************************************************************************-->						
$products = "SELECT * FROM receipt, clients WHERE receipt.client_id=clients.client_id AND receipt.receipt_id =$receipt";
			 $retval = mysqli_query($link,$products);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }              
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {			  
				$item_rec=$row['item'];
				$qtty_rec=$row['qtty'];
				$unitp_rec=$row['unitp'];
				$tot_rec=$qtty_rec*$unitp_rec;
				$reason_rec=$row['why'];				
				$id_cli=$row['client_id'];
			    $user=$_SESSION['name'];
				$date=date('Y-m-d');
				$period=date("F-Y", strtotime($date));
				$type='Receipt-#'.$receipt;
				$insured_cli=$row['insured'];
				 }						 
			$a= mysqli_query ($link,"INSERT INTO recyclebin (client_id,item, type, quantity, unityp, period, date, status, insured, user,reason) 
                               VALUES ($id_cli,'$type', 'Receipt', 1, $gt, '$period', '$date','0', 0, '$name','$why')");
						if(! $a)
						{
						die('Could not Insert Data '.mysqli_error($link)) ;	
						}						 						 
//<!--*****************************************************************************************************************************************************-->
					 }									 					 
elseif(isset($_POST['dette']))
                     {
					  $creceipt=$_POST['creceipt'];
					  $gt=$_POST['gt'];	
					  $id=$_POST['client_id'];						  					  
  echo'	<strong>ENREGISTRER UNE DETTE</strong><hr>
		<table width="" border="0">
		<form action="d.php" method="post">
		  <tr>
			<td>No.ID</td>
			<td><input type="text" name="nid">
			<input type="hidden" name="receipt" value="'.$creceipt.'">
			<input type="hidden" name="client_id" value="'.$id.'">
			</td>
		  </tr>
		  <tr>
			<td>Tel</td>
			<td><input type="text" name="tel"></td>
		  </tr>
		  <tr>
			<td>District</td>    
			<td><input type="text" name="district"></td>    
		  </tr>
		  <tr style="">
			<td>Secteur</td>
			<td><input type="text" name="sec"></td>
		  </tr>
		  <tr>
			<td>Cellule</td>
			<td><input type="text" name="cell"></td>
		  </tr>
		  <tr>
			<td>Village</td>
			<td><input type="text" name="village"></td>
		  </tr>
		  <tr>
			<td>Montant total à payer</td>
			<td><input type="text" size="15"  value="'.$gt.'" name="amount"></td>
		  </tr>
		  <tr>
			<td>Montant disponible</td>
			<td><input type="text" size="15" name="dispo" required></td>
		  </tr>
		  <tr>
			<td>Date </td>
			<td>	
			<input type="text" size="15" value="'.date('Y-m-d').'" name="date">	
			</td>
		  </tr>  
		  <tr>
			<td>Date de payement</td>
			<td>		
			<input type="text" size="15" value="'.date('Y-m-d').'" name="pdate">		
			</td>
		  </tr>      
		  <tr>
			<td></td>
			<td><button class="button" ><span>Enregistrer</span></button></td>
		  </tr>
		 </form>
		</table>  
						  ';								  
					 }					 					 
 elseif(isset($_POST['dispo']))
     {		
		$client_id=$_POST['client_id'];	 
		$receipt=$_POST['receipt']; 						  
		$nid=$_POST['nid']; 
		$tel=$_POST['tel'];
		$district=$_POST['district']; 
		$sec=$_POST['sec'];
		$cell=$_POST['cell'];
		$village=$_POST['village'];
		$amount=$_POST['amount'];
		$dispo=$_POST['dispo'];
		$reste=$amount-$dispo;
		$pdate=$_POST['pdate'];
		$date=$_POST['date'];
		$user=$_SESSION['name'];
		$period=date("F-Y", strtotime($date));
$a=mysqli_query ($link,"INSERT INTO dettes2 (client_id, receipt_id, nid, tel, district, sector, cell, village, total, paid, reste, pdate, period, date, user) 
                         VALUES ($client_id, $receipt, '$nid', '$tel', '$district', '$sec', '$cell', '$village', $amount, $dispo, $reste , '$pdate', '$period' , '$date','$user')");
						 if(!$a) { die('Could not Insert data: ' . mysqli_error($link)); }
						 else
							$b=mysqli_query($link,"UPDATE receipt SET active ='2'  WHERE receipt_id =$receipt");
							 if(!$b) {	die('Could not get data: ' . mysqli_error($link));  }
							 
$c=mysqli_query ($link,"INSERT INTO receipt (receipt_id,client_id, client_name, item, type, unitp, qtty, date, active, user,why)
 VALUES ($receipt,$client_id, '$cname', 'Remboursement-dette', 'Remboursement', $dispo, 1, '$date', 1,'$user','')");
 if(!$c) { die('Could not Insert data: ' . mysqli_error($link)); }
 
 echo '<p style="font-size:20px; background-color:#F00;">Une dette de:<b>'.$reste.'</b> a été éffectué avec succés!</p>';	  						  
		}				  											  						  
	?>	
</div>
</body>
</html>
