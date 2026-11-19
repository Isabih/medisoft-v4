<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
  <title>.::CBHI-VERIFICATION</title>


  <?php
  error_reporting(E_ERROR | E_PARSE);


  session_start();
  if (!$_SESSION['valid_pass']) {
    header("Location: applicationsx.php");
    exit;
  }

  ?>




  <?php
  include(__DIR__ . '/link.php');



  $d = mysqli_query($link, "SELECT COUNT(verified) AS total FROM products WHERE verified=0");
  $data = mysqli_fetch_assoc($d);
  $total1 = $data['total'];

  $d = mysqli_query($link, "SELECT COUNT(verified) AS total FROM consommables WHERE verified=0");
  $data = mysqli_fetch_assoc($d);
  $total2 = $data['total'];


  $d = mysqli_query($link, "SELECT COUNT(verified) AS total FROM acts WHERE verified=0");
  $data = mysqli_fetch_assoc($d);
  $total3 = $data['total'];

  $gtotal = $total1 + $total2 + $total3;







  ?>

  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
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

    input,
    select {
      border: 1px solid #069;
      height: 30px;
      padding-left: 30px;
      font-size: 16px;
    }
  </style>
</head>

<body>


  <div class="all_container">
    <div class="show">

    </div>


    <div class="liguini">
      <div class="img1">

      </div>

      <div class="show">
        <?php //include(__DIR__ . '/sync.php');  
        ?>



        <div style="position:absolute;">
          <div class="menu1"><a href="homex.php"><img style="position:absolute; left: 210px; top: -13px;" src="img/home.png" alt="Saisie" /></a></div>
          <div class="menu1"><a href="applicationsx.php"><img style="position:absolute; left: 250px; top: -13px; " src="img/app.png" /></a></div>
          <div class="menu1"><a href="logout.php"><img style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>

          <?php
          $noon = date('12:00:00');
          $evening = date('17:30:00');
          $now = date('H:i:s');
          if ($now > $noon && $now < $evening) {
            echo '<br>Good afternoon <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . '</a> !';
          } elseif ($now > $evening) {
            echo '<br>Good evening <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . '</a> !';
          } else {
            echo '<br>Good morning <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . '</a> !';
          }

          ?>

        </div>

        <!--<td><a href="factures.php">Factures</a></td>
    <td><a href="reports.php">Rapports</a></td>
    
    <td><a href="">Parametres</a></td>
    <td><a href="">Profile</a></td>-->
        <?php

        if ($gtotal > 0) {
          echo '
<div style="width:100%; top:50px; background-color:#F00; color:#FFF; position:fixed;">
<strong>PRICING IS NOT VERIFIED(' . $gtotal . ')</strong>
</div>';
        }
        ?>
      </div>

    </div>


    <div style="position: absolute; border-radius: 0px 200px 10px 10px; width: 330px; border: 1px solid #09F; height: 31px; background-color: #BDF; left: 19px; top: 80px;">

      <?php
      echo '<form action="cbhi.php" method="POST">';
      echo "MONTH<select name='period' >";
      $med = "SELECT DISTINCT period FROM orders ORDER BY date DESC"; // get the date 
      $retval = mysqli_query($link, $med);
      if (! $retval) {
        die('Could not get data: ' . mysqli_error($link));
      }


      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        echo '<option value="' . $row['period'] . '">' . $row['period'] . '</option>';
      }


      echo '</select>
<button class="button" ><span>Go </span></button></form>'
      ?>
    </div>

    <a href="mutuel.php" target="_blank" class="button" style="position: absolute; width: 250px; border: 1px solid #09F; height: 31px; left: 509px; top: 80px;">
      RSSB Kwivuza checkout
    </a>

    <?php

    if (isset($_POST['period'])) {
      $periodc = $_POST['period'];
    } else {
      $med = "SELECT DISTINCT period FROM orders ORDER BY date DESC LIMIT 1"; // get the date 
      $retval = mysqli_query($link, $med);
      if (! $retval) {
        die('Could not get data: ' . mysqli_error($link));
      }


      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $periodc = $row['period'];
      }
    }
    ?>
    <div class="content">
      <br /><br /><br />


      <?php
      $i = 0;
      $j = 0;
      $result = mysqli_query($link, "SELECT COUNT(orders.client_id) AS total FROM orders WHERE period='$periodc' AND verified=1 ");
      $data = mysqli_fetch_assoc($result);
      $i = $data['total'];


      $result = mysqli_query($link, "SELECT COUNT(orders.client_id) AS total FROM orders, patients WHERE orders.client_id=patients.patient_id AND patients.insurance IN (1,2,3) AND orders.period='$periodc' ");
      $data = mysqli_fetch_assoc($result);
      if (!$result) {
        die('Could not get data:' . mysqli_error($link));
      }
      $j = $data['total'];

      function get_percentage($total, $number)
      {
        if ($total > 0) {
          return round($number / ($total / 100), 1);
        } else {
          $a = "0.0";
          return $a;
        }
      }

      $top1 = get_percentage($j, $i);

      /*$p=$i/$j;
				 $per=$p*100;
				 $percentage=number_format((float)$per, 1, '.', '');*/




      $deducted = "SELECT SUM(amountde) as deducted FROM verification,orders WHERE verification.orders_id=orders.order_id AND verification.period='$periodc'"; // get the date 
      $retval = mysqli_query($link, $deducted);
      if (! $retval) {
        die('Could not get data: ' . mysqli_error($link));
      }


      while ($rowded = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $ded = $rowded['deducted'];
      }


      if (!$ded)
        $ded = 0;



      include(__DIR__ . '/billed.php');
      $gtt = $tmusa;



      $after = $tmusa - $ded;




      include(__DIR__ . '/billedv.php');


      $top = get_percentage($tmusav, $ded);

      /*	 $p1=$ded/$tmusav;
				 $per1=$p1*100;
				 $percentage1=number_format((float)$per1, 1, '.', ''); */







      ?>

      <?php
      //include(__DIR__ . '/link.php');


      //$period='August-2018';


      $musa = 0;
      $tmusa = 0;
      $tm = 0;
      $ambu = 0;
      $tambu = 0;
      $t = 0;
      $c = 0;

      $facture1 = "SELECT i.insurance, ip.categorie, o.type,o.item, o.quantity,o.unityp, o.insured 
        FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.client_id=p.patient_id 
      WHERE p.patient_id=orders.client_id AND period='$period' ";
      $retvalfac1 = mysqli_query($link, $facture1);
      if (! $retvalfac1) {
        die('Could not get data: ' . mysqli_error($link));
      }


      while ($rowfac1 = mysqli_fetch_array($retvalfac1, MYSQLI_ASSOC)) {

        $insurance = $rowfac1['insurance'];
        $categorie = $rowfac1['categorie'];

        if ($insurance == 'MUSA') {



          if ($rowfac1['type'] == 'TM' && $rowfac1['insured'] == 0 && $rowfac1['item'] == 'MUSA-TM') {
            //       $tm+=200; 
            $m = $rowfac1['quantity'] * $rowfac1['unityp'];
            $tm += $m;
          }

          if ($rowfac1['type'] == 'ambulance' && $rowfac1['insured'] == 1 && $categorie > 1) {
            $ambu = $rowfac1['quantity'] * $rowfac1['unityp'];
            $tambu += $ambu;
          }

          /*if ($rowfac1['insured']==1 )	
															                              {
																						  
																 $musa=$rowfac1['quantity']*$rowfac1['unityp'];  
																 $tmusa+=$musa; 
																						  }*/
        }
      }

      $tambu = $tambu * 0.1;



      $t = $tm + $tambu;
      //echo'<br>'.$t;
      //echo $tambu;	

      ?>





      <div style="position: absolute; box-shadow: 0px 0px 0px 0px #000; border: 1px solid #0CF; border-top: 5px solid #0CF; padding: 10px; border-radius: 10px 10px 0px 0px; width: 187px; height: 93px; background-color: #fff; left: 20px; top: 170px;">

        <center>
          <h2 style=" font-family:'Lucida Sans Unicode', 'Lucida Grande', sans-serif;"><?php echo $top1 ?>%</h2>
        </center>
        <p style="background-color: #0CF; padding: 1px; font-family:Tahoma, Geneva, sans-serif; font-size:16px; position: absolute; left: -1px; top: 61px; height: 39px; width: 100%;">Verification rate</p>

      </div>







      <div style="position: absolute; box-shadow: 0px 0px 0px 0px #000; border: 1px solid red; border-top: 5px solid red; padding: 10px; border-radius: 10px 10px 0px 0px; width: 187px; height: 93px; background-color: #fff; left: 260px; top: 170px;">

        <center>
          <h2 style=" font-family:'Lucida Sans Unicode', 'Lucida Grande', sans-serif;"><?php echo $ded ?>Frw</h2>
        </center>
        <p style="background-color: red; padding: 1px; font-family:Tahoma, Geneva, sans-serif; font-size:16px; position: absolute; left: -1px; top: 61px; height: 39px; width: 100%;">Deducted amount, <font size="+1" color="#FFFFFF"><strong><?php echo $top ?>%</strong></font>
        </p>

      </div>



      <div style="position: absolute; overflow:hidden; background-color: #CCC; height: 485px; width:450px; left: 500px; top: 11px;">
        <?php include(__DIR__ . '/cbhitab.php'); ?>


      </div>

      <div style="position: absolute; background-color: #fff; border: 1px solid #06C; border-left: 5px solid #06C; border-radius: 5px 0px 0px 5px; height: 52px; width: 368px; left: 57px; top: 53px;">

        <h2><?php echo $gtt - $t; ?>Frw</h2>
        <div style="position: absolute; background-color: #06C; border: 1px solid #06C; border-left: 5px solid #06C; border-radius: 0px 5px 5px 0px; height: 57px; width: 208px; color: white; left: 160px; top: -4px;">
          <img src="img/play2.png" style="position: absolute; left: -9px; top: 17px;" width="24" height="24" />
          <h2 style=" position:absolute; left:30px;"><?php echo $gtt - $t - $ded //echo $after
                                                      ?>Frw</h2>
        </div>
      </div>


      <div style="position: absolute; background-color: #FFF; height: 25px; width: 480px; left: 5px; top: 16px;">


        <strong>


          <?php echo '<font size="+2" color="#0000FF">' . $periodc . '</font>';  ?>
        </strong> <br /><br /><br /><br /><br />
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<em>Billed amount:</em>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <em>Amount after verification:</em>
      </div>
      <br /><br /><br /><br /><br /><br /><br /><br /><br /><br /><br /><br />
      <div style="background-color:#F8F8F8; width:80%;">
        <p style=" padding: 1px; font-family:Tahoma, Geneva, sans-serif;  width:80%;border-bottom: 5px solid #06C; font-size:16px;"><strong>REPORTS, </strong><em><?php echo $periodc ?></em></p>


        <p style=" padding: 1px;  font-family:Tahoma, Geneva, sans-serif; width:80%; border-bottom: 1px  dashed #06C; font-size:16px;"><a style="color:black;" href="tool.php?period=<?php echo $periodc ?>">Report of medical verification</a></p>


        <p style=" padding: 1px; font-family:Tahoma, Geneva, sans-serif; width:80%; border-bottom: 1px  dashed #06C; font-size:16px;"><a style="color:black;" href="utilizationm.php?period=<?php echo $periodc ?>">CBHI Utilization of medical services Monthly</a></p>


        <p style=" padding: 1px; font-family:Tahoma, Geneva, sans-serif; width:80%; border-bottom: 1px  dashed #06C; font-size:16px;"><a style="color:black;" href="sheet1.php?period=<?php echo $periodc ?>&gtt=<?php echo $gtt ?> &after=<?php echo $after ?>">Verification sheet</a></p>
        <p style=" padding: 1px; font-family:Tahoma, Geneva, sans-serif; width:80%; border-bottom: 1px  dashed #06C; font-size:16px;"><a style="color:black;" href="hcbill7.php?p=<?php echo $periodc ?>">Verified invoice</a></p>
        <!--<p style=" padding: 1px; font-family:Tahoma, Geneva, sans-serif; width:80%; border-bottom: 1px  dashed #06C; font-size:16px;"><a style="color:black;" href="#">Pricing (Tarif) check</a></p>-->

      </div>


      <div id="footer">
        <center></center>
      </div>

    </div>
    <iframe style="position:absolute;border:0px solid #F00;width:55%;height:400px;bottom:10px;right:-530px;z-index:99;top:50px;" src="tabs-fiche-pdf-veri.php"></iframe>

</body>

</html>