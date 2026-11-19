<!DOCTYPE html
   PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="refresh" content="">
   <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
   <link href="css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
   <title>.::MEDICAMENTS</title>
   <?php
   session_start();
   if (!$_SESSION['valid_user']) {
      header("Location: login.php");
      exit;
   }
   include(__DIR__ . '/link.php');
   ?>
   <!----------------------------------------------------------------------------------------------->
   <?php
   if (isset($_POST['client'])) {
      $receipt = $_POST['client'];
      $i = 1;
      // $gtotal=0;
      $tm = 0;
      $products = "SELECT * FROM patients WHERE patient_id = $receipt ";
      $retval = mysqli_query($link, $products);
      if (!$retval) {
         die('Could not get data: ' . mysqli_error($link));
      }

      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
         $id = $row['patient_id'];
         $date = $row['date'];
         $cname = $row['beneficiary'];
         $name = $_SESSION['name'];
         echo '<strong>Name:</strong>' . $cname . '<br>';
         echo '<strong>Date:</strong>' . $row['date'] . '<br>';
         echo '<strong>Client id:</strong>' . $id . '<br>';
      }
   }
   ?>
   <!----------------------------------------------------------------------------------------------->
</head>

<body bgcolor="">
   <br />
   <?php
   echo '<table style="font-size:11px; border-collapse: collapse;" widtd ="0" border="1" bordercolor="#999999" cellspacing="0" cellpadding="0">
      <tr bgcolor="#CCCCCC">
      <td><strong>No</strong></td>    
      <td><strong>VOUCHER#</strong></td>
      <td><strong>DATE</strong></td>    
      <td ><strong>PRINT</strong></td>	
      </tr>
      ';
   $j = 1;
   $products = "SELECT DISTINCT voucher_no FROM orders WHERE client_id=$receipt AND voucher_no != 0 ORDER BY voucher_no";
   $retval = mysqli_query($link, $products);
   if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
   }
   while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      if ($j % 2 == 0) {
         echo '<tr bgcolor="#D9FFD9">';
      } else {
         echo '<tr>';
      }
      echo '<td>' . $j++ . '</td>';
      /////////////////////////////////////////////////////////////////////////////////////////////					 
      $vn = $row['voucher_no'];
      $products3 = "SELECT orders.date,orders.client_id,patients.beneficiary FROM orders,patients WHERE patients.patient_id=orders.client_id AND orders.voucher_no=$vn ";
      $retval3 = mysqli_query($link, $products3);
      if (!$retval3) {
         die('Could not get data: ' . mysqli_error($link));
      }
      while ($row3 = mysqli_fetch_array($retval3, MYSQLI_ASSOC)) {
         $date = $row3['date'];
         $client_id = $row3['client_id'];
         $cname = $row3['beneficiary'];
      }
   ?>
      <font size="-2" face="Tahoma, Geneva, sans-serif">
         <td>
            <center> <?php echo $vn; ?></center>
         </td>
         <td> <?php echo $date; ?></td>
         <td>
            <?php
            echo '<a  href="fiche/fishe-musa_pdf_single.php?date=' . $date . ' &client_id=' . $client_id . '&vn=' . $vn . '"  onclick="return hs.htmlExpand(this, { objectType:' . 'iframe' . '} )" target="_blank"><img  src="img/print-button.png" width="24" height="24" /></a>';
            ?>
         </td>
      <?php
      ////////////////////////////////////////////////////////////////////////////////////////////
      echo '</tr>';
   }
      ?>
      </div>
</body>

</html>