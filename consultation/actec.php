<?php 
error_reporting(E_ERROR | E_PARSE);
session_start();
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<!--<meta http-equiv="refresh" content="3" >-->
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
<script>
function getVote1(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp=new XMLHttpRequest();
  } else {  // code for IE6, IE5
    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange=function() {
    if (xmlhttp.readyState==4 && xmlhttp.status==200) {
      document.getElementById("poll2").innerHTML=xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET","consdetails1.php?product="+int,true);
  xmlhttp.send();
}
</script>
<style>
.button {
	border:hidden;
  display: inline-block;
  border-radius: 4px;
  background-color:#096;
  color: #FFFFFF;
  text-align: center;
  font-size: 16px;
  padding: 10px;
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
.button1 {	
  border:hidden;
  display: inline-block;
  border-radius: 4px;
  color: #FFFFFF;
  text-align: center;
  font-size: 16px;
  padding: 3px;
  width: auto;
  transition: all 0.5s;
  cursor: pointer;
  margin: 2px;
  background-image:url(img/print-button.png);
  background-repeat:no-repeat;
}
.button1 span {
  cursor: pointer;
  display: inline-block;
  position: relative;
  transition: 0.5s;
}
.button:hover span:after {
  opacity: 1;
  right: 0;
}
.test:hover{ background-color:#F4F4F4;}
input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
</style>
</head>
<?php
 include('../link.php');
	$id=$_GET['id'];
	$date=$_GET['date'];
	$pid=$_GET['product'];
	$insu=$_GET['insu'];
	$service=$_GET['service'];
?>
<body>
<center>   
   <form action="consoadd.php" method="POST">
<table>
   <tr>
   <?php
      $clt = json_decode(file_get_contents('../../database/tables/consommables.json'));
      foreach($clt as $consult):
        if($consult->id == $pid){

          $pro=$consult->name;
          $proid=$consult->id;
        }
      endforeach;

   $defper = "SELECT * FROM consommables WHERE id ='$pid'";
        $retvalper = mysqli_query($link,$defper);
        if(! $retvalper )
           {  die('Could not get data: ' . mysqli_error($link));   }                         
         while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                 {
				   $pro=$defrowper['name_consommable'];
				   $proid=$defrowper['id'];
				 }
   ?>
   <td>   
     <input type="text" style="width:300px;" value="<?php echo $pro; ?>" name="product" onmousemove="getVote1(<?php echo $proid; ?>)"/>		
     <input type="hidden" value="<?php echo $insu ?>" name="insu" />
     <input type="hidden" value="<?php echo $id; ?>" name="id" />
     <input type="hidden" value="<?php echo $date; ?>" name="date" />
     <input type="hidden" value="<?php echo $service; ?>" name="service" />
   <td><input type="text" size="3" placeholder='Qtté' name="qtty" /></td>
   <td><button class="button" ><span>+</span></button></td></td>
   </form>  
   </td>     
   </tr>
</table>
</form>
   <div id="poll2"></div>
   </center>
</body>
</html>