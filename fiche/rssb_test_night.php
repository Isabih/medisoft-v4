<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php 
error_reporting(E_ERROR | E_PARSE);
session_start();
////////////////////////
$idletime=900;
if(isset($_SESSION['timeout'])){
	$session_life = time() - $_SESSION['timeout'];
	if($session_life > $idletime){
		 header("Location: logout.php");
	}
}
$_SESSION['timeout'] = time();	
/////////////////////
	$id=$_GET['id'];
	$insu=$_GET['insu'];
	$date=$_GET['date'];		
 ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="refresh" content="">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
  <link href="css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
  <!-- <link href="../boot.css" rel="stylesheet" type="text/css"/> -->
<style>
  .button {
  border: hidden;
  display: inline-block;
  border-radius: 4px;
  background-color: #069;
  color: #ffffff;
  text-align: center;
  font-size: 16px;
  padding: 7px;
  width: auto;
  transition: all 0.5s;
  cursor: pointer;
  margin: 2px;
}
</style>
</head>
<body >
  <?php
  if(!empty($p1)){}else{ ?>
<form action="rssb_test_night.php" method="POST">
<center><table>
   <tr>
      <input type="hidden" value="<?php echo $id; ?>" name="id" />
      <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
      <input type="hidden" value="<?php echo $date; ?>" name="date" /> 
      
    <td style="text-align:center;">&nbsp;Periode:&nbsp;&nbsp;From&nbsp;<input type="date" style="border:1px solid#069;height:30px;padding-left:30px;font-size:16px;" size="10" value="<?php echo date('Y-m-d') ?>" name="p1">    
    &nbsp;&nbsp;To
    <input type="date" style="border:1px solid#069;height:30px;padding-left:30px;font-size:16px;" size="10" value="<?php echo date('Y-m-d') ?>" name="p2">
    <button class="button" ><span>OK</span></button></td>
   </tr>  
</table></center>
</form>
<?php } ?>
<hr />        
  <center>
  <?php 
      // error_reporting(E_ERROR | E_PARSE);
	  include('../link.php');
      if(isset($_POST['p1'])&&($_POST['p2']))
        { 
		$service=7;
		$color=$_POST['color'];
        $p1=$_POST['p1'];
        $p2=$_POST['p2'];
        echo'<br><br><br><br><th style="text-align:center;" colspan="15"><span style="font-size:36px;">Data From <i>'.$p1.'</i>&nbsp; To &nbsp;<i>'.$p2.'</i> Collected</span></th>';
        include('../kwivuza/php/test_night.php');
        echo '<span style="font-size:36px;">Successfully !</span>';
        }
      ?> 
  </center>
</body>
</html>