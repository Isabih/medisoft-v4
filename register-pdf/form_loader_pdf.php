<?php include('link.php')  ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
   <head>
      <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
      <title>Untitled Document</title>
   </head>
   <body>
      <?php
         $products1 = "SELECT DISTINCT voucher_no, client_id,date FROM orders WHERE date='$date' AND voucher_no != 0";
         $retval1 = mysqli_query($link,$products1);
         if(! $retval1 )
         {  die('Could not get data: '.mysqli_error($link));  }                         
         while($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
         {
         include('fishe-musa.php');
         echo'<b><hr></b>';										 				 				 
         }
      ?>
      <center> 
      <?php 
         echo '<b style="color:#FFF;">DATE: </b><h6 style="color:#FFF;">'.$date.'</h6>';
         echo '<br>';
         $products = "SELECT COUNT(DISTINCT voucher_no) AS vns FROM orders WHERE  date ='$date' AND voucher_no != 0 ";
         $retval = mysqli_query($link,$products);
         if(! $retval )
         {  die('Could not get data: '.mysqli_error($link));  }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
         {  $vns= $row['vns'];  }				 					
         echo'<b style="color:#FFF;">Number of Forms: </b><h6 style="color:#FFF;">'. $vns.'</h6>';
         echo'<br>';
      ?>
      <br />
      </center>
   </body>
</html>