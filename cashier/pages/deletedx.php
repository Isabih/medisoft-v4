<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="refresh" content="">
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link href="dist/css/style.min.css" rel="stylesheet">
<title>.::MEDICAMENTS</title>
<?php 
error_reporting(E_ERROR | E_PARSE);
session_start();
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 
?>
<?php
include('../../link.php');
if (isset($_POST["order"])) 
{
$user=$_SESSION['name'];
$prod=$_POST['pro'];
$qtty=$_POST['qtty'];
$deletet=$_POST['order'];
$code=$_POST['client2'];
$id=$_POST['id'];
$type=$_POST['type'];
$unityp=$_POST['unityp'];
$insured=$_POST['insured'];
$date=date('Y-m-d');
$period=date("F-Y", strtotime($date));
 mysqli_query ($link,"DELETE FROM recyclebin WHERE order_id=$deletet");
 
 mysqli_query ($link,"INSERT INTO orders (client_id,item, type, quantity, unityp, period, date, status, insured, user) 
                               VALUES ($id,'$prod', '$type', $qtty, $unityp, '$period', '$date','0', '$insured', '$user')");
}

$tdue=0;
function gaby($insu, $code, $date,$cat)
{
	include('link1.php');	
					  $tottm=0;
					  $tot_insured=0;
					  $tot_not_insured=0;
					  $tot=0;					  					  
					  global $due;
					  global $reason;
					  $due=0;
					 $histo = "SELECT * FROM recyclebin WHERE client_id=$code AND date='$date' AND status=0";// get the date 
                                $retval1 = mysqli_query($con,$histo);
                                    if(! $retval1 )
                                        {
                                      die('Could not get data: ' . mysqli_error($con));
                                        }               
                              while($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                                       {										 
											   $verified=$row1['verified'];
											   $item=$row1['item'];
											   $type=$row1['type'];
											   $qtty=$row1['quantity'];
											   $order=$row1['order_id'];
											   $unitp=$row1['unityp'];
											   $reason=$row1['reason'];											   
											   $tot=$row1['unityp']*$qtty;
											   
									 if ($insu=='MUSA') 
											    {													
													if($type=='ambulance' && strpos($item, 'TM') !== false)
												       {
												     $qtty=0;
													 mysqli_query($con,"UPDATE orders SET type='TM' WHERE order_id=$order");
												       }													   													
											 }  
											  if ($row1['insured']==1)
													   {											   
												        $tot_insured+=$row1['unityp']*$qtty;
													   }
													   
											  if ($row1['insured']==0)
													   {											   
												        $tot_not_insured+=$row1['unityp']*$qtty;
													   }
											   
											   if ($type=='TM')
													   {
														   $tottm+=$row1['unityp']*$qtty;
													   }													   																					
											   													   
			if($type=='soins' || $type=='ambulance' || $type=='consultation' || $type=='laboratoire' || $type=='hospitalisation')
            {
$produc="SELECT acts.act,recyclebin.quantity,recyclebin.unityp FROM recyclebin,acts WHERE recyclebin.item=acts.act_id AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con)); }              
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['act'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
								
			 if($type=='med')
            {
$produc="SELECT products.description,recyclebin.quantity,recyclebin.unityp FROM recyclebin,products WHERE recyclebin.item=products.prod_id AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con)); }                         
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['description'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
									
			if($type=='consommable')
            {
$produc="SELECT consommables.name_consommable,recyclebin.quantity,recyclebin.unityp FROM recyclebin,consommables WHERE recyclebin.item=consommables.id AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0 AND recyclebin.order_id='$order'";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con)); }    
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {   echo '-'.$rw['name_consommable'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
									
			if($type=='TM')
            {
$produc="SELECT recyclebin.item,recyclebin.quantity,recyclebin.unityp FROM recyclebin WHERE recyclebin.type='TM' AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con));  }    
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['item'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
			}
			
			if($type=='Receipt')
            {
$produc="SELECT recyclebin.item,recyclebin.quantity,recyclebin.unityp FROM recyclebin WHERE recyclebin.type='Receipt' AND recyclebin.item='$item' AND recyclebin.client_id='$code' AND recyclebin.date='$date' AND recyclebin.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {  die('Could not get data:' . mysqli_error($con));  }    
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {  echo '-'.$rw['item'].'<br>'; }
			}
			
										} 	   
											   
									if ($insu=='MUSA')	
									  {
										$ticket=$tottm;
										$due=$tot_not_insured;										
									  }
									  elseif ($insu=='PRIVE')									  
									  {
										$due=$tot;										
									  }	
									 else
									   {										   
										$ticket=$tot_insured*($cat/100); 
										$due=$ticket+$tot_not_insured;
									   }																								   																												
					}
?>
<style>
.button {border:hidden;display:inline-block;border-radius:4px;background-color:#069;color:#FFF;text-align:center;font-size:16px;padding:7px;width:auto;transition:all 0.5s;
  cursor: pointer; margin: 2px;}
.button span {cursor: pointer;display: inline-block;position: relative;transition: 0.5s;}
.button span:after {content: 'OK'; position: absolute; opacity: 0; top: 0; right: -20px; transition: 0.5s;}
/* .button:hover span {padding-right: 25px;} */
.button:hover span:after { opacity: 1; right: 0;}
input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
.cl{padding: 5px; position: absolute; left: 5px; top: 100px;}
.cl1 {box-shadow: 0px 0px 10px 0px #000;background-color:#C5E2E2;padding: 5px;border-radius: 10px;box-shadow: 20px;position: absolute;left: 400px;top: 120px;}
.cl2 {box-shadow: 0px 0px 10px 0px #000;background-color:#C5E2E2;padding: 5px;border-radius: 10px;box-shadow: 20px;position: absolute;left: 200px;top: 120px;}
.style1 {font-size: 16px;font-weight: bold;}
</style>
</head>
<body>
<h3> By Date</h3>
<table width="0" bgcolor="#CCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
 <form action="deletedx.php" method="post">
  <tr>
    <td>DATE:&nbsp;&nbsp;&nbsp; Du</td>
    <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p1"></td>
    <td><button class="button" ><span>OK</span></button></td>
  </tr>
 </form>
</table><br>

<div style="background-color:#E1F0F0; width: 100%; height: 273px; overflow: auto;">
<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;">
<tr bgcolor="#FFFFFF"><td colspan="9"> <center><font color="#FF0000"><strong>DELETED ITEMS</strong></font></center></td></tr>
<tr bgcolor="#CCCCCC">
   <td><strong>No</strong></td>
   <td><strong>CODE</strong></td>
   <td><strong>BENEFICIARY</strong></td>
   <td><strong>INSURANCE</strong></td>
   <td><strong>ITEMS</strong></td>
   <td><strong>TYPE</strong></td>   
   <td><strong>TOTAL TO BE PAID<br />(TM+not insured items)</strong></td>
   <td><strong>REASON</strong></td>
   <td><strong>USER</strong></td>     
</tr>
<?php
if(isset($_POST['p1']))
                     {					 
						$p1=$_POST['p1'];						
					 }
else 
 {
 $p1=date('Y-m-d');
 }
					   // $p2=$_POST['p2'];
$i=0;
$analy = "SELECT  DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, recyclebin.date, recyclebin.type, recyclebin.item, recyclebin.user FROM clients, recyclebin WHERE clients.client_id=recyclebin.client_id AND recyclebin.date='$p1'  ORDER BY recyclebin.time DESC";
        $retvalanaly = mysqli_query($link,$analy);
        if(! $retvalanaly )
           {  die('Could not get data: ' . mysqli_error($link));    }                         
         while($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC))
                 {					 
					 $code=$rowanaly['client_id'];
					 $codechecker=$code;
					 $insu=$rowanaly['insurance'];
					 $date=$rowanaly['date'];
					 $cat=$rowanaly['categorie'];
					 $user=$rowanaly['user'];					 
					 $i++;
					 if($check!=$codechecker)
					 {
					 if ($i%2==0)
					  echo'<tr bgcolor="#FCFCFC">';
					  else
					   echo'<tr bgcolor="">';
					  echo'<td>'.$i.'</td>';
                      echo' <td>'.$rowanaly['client_id'].'</td>';
                      echo'<td>'.$rowanaly['beneficiary'].'</td>';
                      echo'<td>'.$rowanaly['insurance'].'</td>';
                      echo'<td>';//items
				
					  gaby($insu,$code,$date,$cat);
					  
					  echo'</td>';
					  echo'<td>'.$rowanaly['type'].'</td>';					  
					  echo'<td>'.$due.'</td>';
                      echo'<td>'.$reason.'</td>';
					  echo'<td>'.$user.'</td>';					  
					  echo'</tr>';
					  $tdue+=$due;
					  $check=$codechecker;
				 }
				 }
?>
</table>
</div><br /><br /><br /><br />
<?php if ($tdue>=1) ?>
<h4>TOTAL:<font color="#FF0000"><?php echo $tdue; ?> FRW</font></h4>
</body>
</html>