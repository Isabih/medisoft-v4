<?php
include('../link.php');
if(isset($_REQUEST['id']))
{	
$id =$_REQUEST['id']; 
$date =$_REQUEST['date'];
$pro1 = "SELECT cache FROM orders WHERE client_id=$id AND orders.date = '$date' ORDER BY cache LIMIT 1";
$reta1 = mysqli_query($link, $pro1);
if (!$reta1) { die('Could not get data: ' . mysqli_error($link)); }
while ($roc1 = mysqli_fetch_array($reta1, MYSQLI_ASSOC)) { 
  // if(mysqli_num_rows($reta1)>0){}
  $cache=$roc1['cache'];
  if($cache==0){
	echo '<input type="hidden" name="clientid" value="'.$id.'" />';
	echo '<span style="position:absolute;left:625px;opacity:0.8;top:260px;background-color:#f00;height:25px;border-radius:20px;color:#fff;padding:0px 10px;">Uncompleted!</span>';
	echo '<button style="position:absolute;left:740px;top:260px;border-radius:5px;background-color:#069;color:#fff;height:20px;">Complete</button>';
  }elseif($cache==1 || $cache==3){
	echo '<input type="hidden" name="clientid2" value="'.$id.'" />';
	echo '<span style="position:absolute;left:625px;opacity:0.8; top: 260px;background-color:green;height:25px;border-radius:20px;color:#fff;padding:0px 10px;">Completed!</span>';
	// echo '<button style="position:absolute; left: 740px; top: 260px;">Update</button>';
  }elseif($cache==2){
	echo '<input type="hidden" name="clientid3" value="'.$id.'" />';
	echo '<span style="position:absolute;left:580px;opacity:0.8;top:260px;background-color:green;height:25px;border-radius:20px;color:#fff;padding:0px 10px;">Under Modification!</span>';
	echo '<button style="position:absolute;left:740px;top:260px;border-radius:5px;background-color:#069;color:#fff;height:20px;">Update!</button>';
  }
}
}
?>