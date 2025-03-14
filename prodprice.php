<?php
session_start();
include('link.php');
$code =$_REQUEST['product'];
$products = "SELECT  unit_price FROM products  WHERE prod_id='$code'";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           { die('Could not get data: ' . mysqli_error($link));  }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {  $pv=$row['unit_price'];
				 	$pa=round($pv/1.2,2); 
					echo $pa;
				}
?>
