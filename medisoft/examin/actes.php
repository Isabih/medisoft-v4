<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="refresh" content="">
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>.::ALL-INCOMES</title>
<?php 
error_reporting(E_ERROR | E_PARSE);
session_start();
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 
?>
<?php
    include('../link.php');
?>
<style>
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
  content: '>>';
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

.cl{
 padding: 5px; 
 position: absolute; 
 left: 5px; 
 top: 100px;
}
.cl1 {box-shadow: 0px 0px 10px 0px #000;
		background-color:#C5E2E2;
 padding: 5px; 
 border-radius: 10px; 
 box-shadow: 20px; 
 position: absolute; 
 left: 400px; 
 top: 120px;
}
.cl2 {box-shadow: 0px 0px 10px 0px #000;
		background-color:#C5E2E2;
 padding: 5px; 
 border-radius: 10px; 
 box-shadow: 20px; 
 position: absolute; 
 left: 200px; 
 top: 120px;
}
.style1 {
	font-size: 16px;
	font-weight: bold;
}
</style>
</head>
<body bgcolor="">
  <?php
$torder=0;
$tot=0;
$t=0;
?>
<div style="position: absolute; background-color: #FEFEFE; width: 761px; height: 734px; overflow: auto; left: 9px; top: 16px;">
<table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
  <form action="actes.php" method="post">
    <tr>
      <td>Period:&nbsp;&nbsp;&nbsp; From&nbsp;</td>
      <td><input type="date" value="<?php echo date('Y-m-d') ?>" name="p1">
      &nbsp;&nbsp;To
      <input type="date" value="<?php echo date('Y-m-d');?>" name="p2">
      </td>
      <td><button class="button" ><span>OK</span></button></td>
    </tr>
  </form>
</table>
  <hr /> 
  <table width="404" border="1" cellpadding="2" cellspacing="1" bordercolor="#000000" style="font-size:15px; border-collapse: collapse;" width ="0">
    <tr bgcolor="#AAD5FF">
      <?php 
        error_reporting(E_ERROR | E_PARSE);
        if(isset($_POST['p1'])&&($_POST['p2']))
          { 
          $p1=$_POST['p1'];
          $p2=$_POST['p2'];
          echo'<th colspan="4">Du '.$p1.'&nbsp; Au &nbsp;'.$p2.'</th>';
          }
      ?> 
    </tr>
    <tr bgcolor="#CCCCCC"> </tr>
    <tr bgcolor="#CCCCCC">
      <td rowspan="2"><strong><center>No</center></strong></td>
      <td colspan="3" align="center"><strong>ACTS</strong></td> 
    </tr>
      <td><strong>Item </strong></td>
      <td><strong><center>quantity</center></strong></td>
      <td><strong><center>Total</center></strong></td>	  	 	  
        <?php 	            			
          $i=0;
          $firstprev=0;
          $tot=0;
          $t=0;
          $ggtot=0;
          $analy = "SELECT DISTINCT item  FROM orders WHERE date BETWEEN '$p1' AND '$p2' ORDER BY item ASC";
          $retvalanaly = mysqli_query($link,$analy);
            if(! $retvalanaly )
              { die('Could not get data: ' . mysqli_error($link));   }                         
                while($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC))
                  {					 			
                    $tot=0;
                    $gtot=0;
                    $item=$rowanaly['item'];
                    $j=0;	
                    $qtte2=0;		
                    $analy1 = "SELECT quantity,unityp,type  FROM orders WHERE  item='$item' AND date BETWEEN '$p1' AND '$p2'";
                    $retvalanaly1 = mysqli_query($link,$analy1);
                    if(! $retvalanaly1 )
                    { die('Could not get data: ' . mysqli_error($link));   }                         
                      while($rowanaly1 = mysqli_fetch_array($retvalanaly1, MYSQLI_ASSOC))
                      {
                        $j++;											 
                        $cli=$rowanaly1['client_id'];
                        $insu=$rowanaly1['insurance'];
                        $type=$rowanaly1['type'];
                        if($insu=='MUSA' && $type=='ambulance')
                        {									 							 
                          $qtte=$rowanaly1['quantity'];
                          $qtte2+=$qtte;
                          $tot=($rowanaly1['quantity']*$rowanaly1['unityp'])/10;									 
                          $gtot+=$tot;	
                        }
                        else
                        {
                          $qtte=$rowanaly1['quantity'];
                          $qtte2+=$qtte;
                          $tot=$rowanaly1['quantity']*$rowanaly1['unityp'];									 
                          $gtot+=$tot;
                        }									 																 								
                      }
                      $i++;									
                    if($type=='soins' || $type=='ambulance' || $type=='consultation' || $type=='laboratoire' || $type=='hospitalisation')
                      {
                      $produc = "SELECT DISTINCT orders.item,act FROM orders,acts WHERE orders.item=acts.act_id AND orders.item='$item' AND orders.date BETWEEN '$p1' AND '$p2' ";
                      $retv = mysqli_query($link, $produc);
                      if(! $retv )
                      {   die('Could not get data: ' . mysqli_error($link));   }                         
                      while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                      {							 
                        echo'<tr><td><center>'.$i.'</center></td><td>'.$rw['act'].'</td><td><center>'.$qtte2.'</center></td><td><font color="#000000"><strong><center>'.$gtot.'</center></strong></font></td></tr>';
                      }
                    }
                    $ggtot+=$gtot; 								 									 
                    echo '</tr>';
                  }
                echo'<tr bgcolor="#CCCCCC">
            <th colspan="2">TOTAL</th>   
            <td bgcolor="ccccc"><strong></strong></td>
            <td bgcolor="ccccc"><strong><center>'.$ggtot.'</center></strong></td>
            </tr>'; 
          //$paid=$ggtot;
        ?>
  </table>
</div>
<br />
</div>
</div>
</body>
</html>