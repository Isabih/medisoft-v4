<!DOCTYPE html
  PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::MEDICAMENTS</title>

  <?php
  error_reporting(E_ERROR | E_PARSE);

  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }

  ?>

  <?php
  include(__DIR__ . '/link.php');

  ?>

  <style>
    .coment:hover {
      box-shadow: 0px 0px 10px 0px #000;
      background-color: #C5E2E2;

    }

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
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }
  </style>

</head>

<body bgcolor="">

  <h3> Find a Form</h3>


  <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
    cellpadding="0">
    <form action="musa_form1.php" method="post">
      <tr>
        <th>CLIENT ID:</th>
        <td><input type="text" value="" name="client">


        </td>
        <td><button class="button"><span>OK</span></button></td>
      </tr>
    </form>
  </table>



  <div class="coment"
    style=" padding: 5px; border-radius: 10px; box-shadow: 20px; position: absolute; left: 475px; top: 10px;">
    <?php


    echo '<table style="font-size:11px; border-collapse: collapse;" widtd ="0" border="1" bordercolor="#999999" cellspacing="0" cellpadding="0">

  <tr bgcolor="#CCCCCC">
    <td><strong>No</strong></td>
    <td><strong>CODE</strong></td>
    <td><strong>VOUCHER#</strong></td>    
    <td><strong>NAME</strong></td>
	<td><strong>Status</strong></td>
    <td ><strong>PRINT</strong></td>	
  </tr>
';


    $today = date('Y-m-d');
    //$today='2020-05-26';
    $j = 1;
    $products = "SELECT DISTINCT voucher_no FROM orders WHERE date='$today' AND voucher_no != 0 ORDER BY voucher_no DESC";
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
      //include(__DIR__ . '/copy2.php');

      ///////////////////////////////////////////////////////////////////////////////////////////////					 
      $vn = $row['voucher_no'];
      $products3 = "SELECT orders.date,orders.client_id,patients.beneficiary,printed FROM orders,patients WHERE patients.patient_id=orders.client_id AND orders.voucher_no=$vn ";
      $retval3 = mysqli_query($link, $products3);
      if (!$retval3) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row3 = mysqli_fetch_array($retval3, MYSQLI_ASSOC)) {
        $date = $row3['date'];
        $client_id = $row3['patient_id'];
        $cname = $row3['beneficiary'];
        $printed = $row3['printed'];
      }
    ?>
      <font size="-2" face="Tahoma, Geneva, sans-serif">
        <td>
          <center> <?php echo $client_id; ?></center>
        </td>
        <td>
          <center> <?php echo $vn; ?></center>
        </td>
        <td> <?php echo strtoupper($cname); ?></td>
        <td>
          <center> <?php if ($printed == 0) {
                      echo '<font color="#FF0000"><b>Not Printed</b></font>';
                    } else {
                      echo '<font color="#0000CC"><b>Printed</b></font>';
                    } ?></center>
        </td>
        <!--<td> <?php echo $date; ?></td>   -->
        <td> <?php echo '<a  href="form_copy.php?date=' . $date . ' &client_id=' . $client_id . '&vn=' . $vn . '"  onclick="return hs.htmlExpand(this, { objectType:' . 'iframe' . '} )" target="_blank"><img  src="img/print-button.png" width="24" height="24" /></a>
'; ?> </td>

      <?php
      ///////////////////////////////////////////////////////////////////////////////////////////////

      echo '</tr>';
    }

      ?>

  </div>

</body>

</html>