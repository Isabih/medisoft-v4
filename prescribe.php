<?php
error_reporting(E_ERROR | E_PARSE);
 if(isset($_GET['id']))
     {
    $id=$_GET['id'];
    $date=$_GET['date'];
    $insu=$_GET['insu'];
     }
 ?>
<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
<!--<meta http-equiv="refresh" content="5" >-->
<head>
    <meta http-equiv="refresh" content="10">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
    <link href="assets/libs/flot/css/float-chart.css" rel="stylesheet">
    <script src="vendor/jquery-1.7.1.min.js" type="text/javascript"></script> 
    <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
    <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
        <!-- Custom CSS -->
    <link href="dist/css/style.min.css" rel="stylesheet">
    <title>.::PHARMACIE</title>
    <?php include('link.php')?>
</head>
<body>
<?php
    if(isset($_POST['wid'],$_POST['date']))
    {
        $id=$_POST['wid'];
        $date=$_POST['date'];
        $new=$_POST['quantity'];
        $order=$_POST['order_id'];
        $prod=$_POST['item'];
        $type=$_POST['type'];
        $products = "SELECT quantity FROM orders WHERE client_id=$id AND item = '$prod' AND date='$date' AND order_id=$order";
            $retval = mysqli_query($link,$products);
            if(! $retval )
            {  die('Could not get data1: ' . mysqli_error($link));  }                            
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                { $prev_order=$row['quantity'];}
                if($type=='cons'){
        $med = "SELECT qtty  FROM consommables WHERE id='$prod'";
                }else{
        $med = "SELECT qtty  FROM products WHERE prod_id='$prod'";
                }
            $retvalmed = mysqli_query($link,$med);
            if(! $retvalmed )
                {  die('Could not get data2: ' . mysqli_error($link));   }    
                while($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC))
                    {  $prev_stock=$rowmed['qtty'];   }

            if ($prev_order>=$new)
            {
                mysqli_query ($link,"UPDATE orders SET quantity ='$new'  WHERE client_id ='$id' AND order_id='$order'");//update the stock qtty
                $newqt=$prev_order-$new;
                $newq=$prev_stock+$newqt;//new qtty
                if($type=='cons'){
                mysqli_query ($link,"UPDATE consommables SET qtty ='$newq'  WHERE id ='$prod'");//update the stock qtty
                }else{
                mysqli_query ($link,"UPDATE products SET qtty ='$newq'  WHERE prod_id ='$prod'");//update the stock qtty
                }
            }
    }
?>
        <!-- <div class="card-body" > -->
            <div class="container-fluid">
                <!-- <div class="form-group row"> -->
                    <table style="width:100%; font-size:15px; border-collapse: collapse; top:-12px;"  width="0" border="1" cellspacing="0" cellpadding="0">
                    <?php 
                    //  if(isset($id,$date)&&(!empty($date)))
                    //  {
                    // if($insu=='MUSA')
                    // { 
                    //   $qry = "SELECT status FROM orders WHERE date='$date' AND client_id=$id AND (status=0 OR status='finished') AND insured=1"; 
                    // }else{
                    //   $qry = "SELECT status FROM orders WHERE date='$date' AND client_id=$id AND status='finished' LIMIT 1";
                    // }
                    //      $re = mysqli_query($link,$qry);
                    //      if(! $re ){	die('Could not get data: ' . mysqli_error($link));}    
                    //      if(mysqli_num_rows($re) > 0)
                    //              {	?>
                                        <tr bgcolor="#D2E9FF">
                                            <th scope="col">Medicaments </th>
                                            <th scope="col">Consummables</th>
                                        </tr>
                                        <tr style="font-size:12px;">                                            
                                                <td bgcolor="#F7F7F7" style=" vertical-align: top; text-align: left;">
                                                    <?php 
                                                        $i=0;
                                                        if(isset($id,$date)&& (! empty($date)))
                                                        {
                                                            $code=$id;
                                                            $date=$date;
$products="SELECT * FROM orders,products WHERE orders.item=products.prod_id AND orders.done=0 AND orders.quantity > 0 AND orders.date='$date' AND orders.client_id='$code' AND orders.type='med'";								   
                                                                    $retval = mysqli_query($link,$products);
                                                                    if(! $retval )
                                                                    { die('Could not get data3: ' . mysqli_error($link));  }    
                                                                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                                                        {
                                                                            $i++;
                                                                            $prid=$row['description'];
      echo '<form  action="prescribe.php?id='.$row['client_id'].'&date='.$date.'" method="POST">
 <div style=" border-bottom:1px solid #000;">'.$i.'-<input type="hidden" style="height:10px;" class="form-control" value="'.$row['item'].'" name="item" placeholder="qtty">'.$row['description'].'<b>(<font color="red"> '.$row['quantity'].'</font>)</b>';
                                                                            echo'</label>';
$pos = "SELECT posologie FROM posologie WHERE item='$prid' AND client_id='$code' AND date='$date'";
                $retval1 = mysqli_query($link,$pos);
                if(! $retval1 )
                { die('Could not get data: ' . mysqli_error($link)); }    
                while($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                { $posol=$rowp['posologie']; }		
                echo '<b> (<font color="blue"> '.$posol.'</font>)</b>';	                                                                            
                                                                            echo'
 <input type="text" class="form-control" value="" id="quantity" name=" quantity" placeholder="qtty" style="width:20%; height:20px; margin-top:2px; margin-bottom:2px; display: inline; border: 1px solid #4CAF50;" required="required">
                                     <input type="hidden" class="form-control" value="'.$row['client_id'].'" name="wid" placeholder="qtty">
                                     <input type="hidden" class="form-control" value="'.$date.'" name="date" placeholder="qtty">
                                     <input type="hidden" class="form-control" value="'.$row['order_id'].'" name="order_id" placeholder="qtty">
                                     <input type="hidden" class="form-control" value="med" name="type" placeholder="qtty">
                                                                                <input class="btn-primary" type="submit" value="+" /><br />
                                                                             </form></div>';
                                                                        }
                                                            }                                                                    
                                                    ?>
                                                    </form>
                                                </td>                 
                                                <!-------Consummables-------->
                                                 <td bgcolor="#F7F7F7" style=" vertical-align: top; text-align: left;">
                                                    <?php 
                                                        $i=0;
                                                        if(isset($id,$date)&& (! empty($date)))
                                                        {
                                                            $code=$id;
                                                            $date=$date;
$products="SELECT * FROM orders,consommables WHERE orders.item=consommables.id AND orders.done=0 AND orders.quantity > 0 AND orders.date='$date' AND orders.client_id='$code' AND orders.type='consommable'";								   
                                                                    $retval = mysqli_query($link,$products);
                                                                    if(! $retval )
                                                                    { die('Could not get data3: ' . mysqli_error($link));  }    
                                                                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                                                        {
                                                                            $i++;
																			$prid=$row['name_consommable'];
      echo '<form  action="prescribe.php?id='.$row['client_id'].'&date='.$date.'" method="POST">
 <div style=" border-bottom:1px solid #000;">'.$i.'-<input type="hidden" style="height:10px;" class="form-control" value="'.$row['item'].'" name="item" placeholder="qtty">'.$row['name_consommable'].'<b>(<font color="red"> '.$row['quantity'].'</font>)</b>';
                                                                            echo'</label>';
/*$pos = "SELECT posologie FROM posologie WHERE item='$prid' AND client_id='$code' ";
				 $retval1 = mysqli_query($link,$pos);
				 if(! $retval1 )
				 { die('Could not get data: ' . mysqli_error($link)); }    
				 while($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
				 { $posol=$rowp['posologie']; }		
				 echo '<b> (<font color="blue"> '.$posol.'</font>)</b>';	*/															
                                                                            echo'																			
 <input type="text" class="form-control" value="" id="quantity" name=" quantity" placeholder="qtty" style="width:20%; height:20px; margin-top:2px; margin-bottom:2px; display: inline; border: 1px solid #4CAF50;" required="required">
                                     <input type="hidden" class="form-control" value="'.$row['client_id'].'" name="wid" placeholder="qtty">
                                     <input type="hidden" class="form-control" value="'.$date.'" name="date" placeholder="qtty">
                                     <input type="hidden" class="form-control" value="'.$row['order_id'].'" name="order_id" placeholder="qtty">
                                     <input type="hidden" class="form-control" value="cons" name="type" placeholder="qtty">
                                                                                <input class="btn-primary" type="submit" value="+" /><br />
                                                                             </form></div>';
                                                                        }
                                                            }                                                                    
                                                    ?>
                                                     </form>
                                                </td>                                               
                                        </tr>
                                        <?php 
                                        //     }else{
                                        //         echo '<br><br><br><br><br><br><center><font color="red" size="+3" ><b>Client Didn\'t Pay !</b></font></center>';
                                        //     }
                                        // }
                                        ?>
                                    </table>                          
                <!-- </div> -->
            <!-- </div> -->
        </div>
    <!-- </div> -->
    <!-- ============================================================== -->
        <!-- End Wrapper -->
        <!-- ============================================================== -->
        <!-- ============================================================== -->
        <!-- All Jquery -->
        <!-- ============================================================== -->
        <script src="assets/libs/jquery/dist/jquery.min.js"></script>
        <!-- Bootstrap tether Core JavaScript -->
        <script src="assets/libs/popper.js/dist/umd/popper.min.js"></script>
        <script src="assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>
        <script src="assets/libs/perfect-scrollbar/dist/perfect-scrollbar.jquery.min.js"></script>
        <script src="assets/extra-libs/sparkline/sparkline.js"></script>
        <!--Wave Effects -->
        <script src="dist/js/waves.js"></script>
        <!--Menu sidebar -->
        <script src="dist/js/sidebarmenu.js"></script>
        <!--Custom JavaScript -->
        <script src="dist/js/custom.min.js"></script>
        <!--This page JavaScript -->
        <!-- <script src="dist/js/pages/dashboards/dashboard1.js"></script> -->
        <!-- Charts js Files -->
        <script src="assets/libs/flot/excanvas.js"></script>
        <script src="assets/libs/flot/jquery.flot.js"></script>
        <script src="assets/libs/flot/jquery.flot.pie.js"></script>
        <script src="assets/libs/flot/jquery.flot.time.js"></script>
        <script src="assets/libs/flot/jquery.flot.stack.js"></script>
        <script src="assets/libs/flot/jquery.flot.crosshair.js"></script>
        <script src="assets/libs/flot.tooltip/js/jquery.flot.tooltip.min.js"></script>
        <script src="dist/js/pages/chart/chart-page-init.js"></script>
        <script>
        function openCity(evt, cityName) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tabcontent");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("tablinks");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }
        document.getElementById(cityName).style.display = "block";
        evt.currentTarget.className += " active";
        }
        </script>
    </body>
</html>