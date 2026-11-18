<!DOCTYPE html
  PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <title>.::MEDICAMENTS</title>
  <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  include(__DIR__ . '/link.php');
  if (isset($_POST['p1']) && ($_POST['p2'])) //get selected dates
  {
    $p1 = $_POST['p1'];
    $p2 = $_POST['p2'];
  }
  function period($p1, $p2) // displays selected dates
  {
    echo '<h3>' . $p1 . '_____' . $p2 . '</h3>';
  }
  function caisse($date1, $date2) //show cash  in hands 
  {
    include(__DIR__ . '/link1.php');
    $gtotal = 0;
    $products = "SELECT o.unityp, o.quantity 
      FROM orders o
      INNER JOIN receipts r ON o.order_id = r.order_id 
      WHERE o.date BETWEEN '$date1' AND '$date2' AND r.active NOT IN(0,2)";
    $retval = mysqli_query($con, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($con));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $total2 = $row['unityp'] * $row['quantity'];
      $gtotal += $total2;
    }
    if ($gtotal > 0)
      echo $gtotal . '  FRW';
    else
      echo 0;
    $t = $gtotal;
    $_SESSION['tcashier'] = $t;
  } // end of show cash  in hands
  function dette($date1, $date2) //show cash  in dettes
  {
    include(__DIR__ . '/link1.php');
    $gtotal = 0;
    $products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE  date BETWEEN '$date1' AND '$date2'";
    $retval = mysqli_query($con, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($con));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $total_dettes = $row['total_dette'];
    }
    if ($total_dettes > 0)
      echo $total_dettes . '  FRW';
    else
      echo 0;
    $_SESSION['tdette'] = $total_dettes;
  } //end of show cash  in dettes
  function item($p11, $p22, $item) //filter by item
  {
    include(__DIR__ . '/link1.php');
    $gtotal = 0;
    $number = 0;
    $products = "SELECT o.unityp, o.quantity 
      FROM orders o
      INNER JOIN receipts r ON o.order_id = r.order_id 
      WHERE o.date BETWEEN '$p11' AND '$p22' AND r.active NOT IN(0,2)";
    $retval = mysqli_query($con, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($con));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $total2 = $row['unityp'] * $row['quantity'];
      $gtotal += $total2;
      $number += $row['quantity'];
    }
    if ($gtotal > 0)
      echo '<strong>' . $item . '</strong>(<font color="#FF0000"><strong>' . $number . '</strong></font>):<strong>' . $gtotal . '</strong>  FRW';
    else
      echo '0';
  } // end of filter by item
  ?>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFF;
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
      content: 'OK';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    /* .button:hover span {padding-right: 25px; } */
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

    .button1 {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFF;
      text-align: center;
      font-size: 16px;
      padding: 7px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button1 span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button1 span:after {
      content: 'Details';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button1:hover span:after {
      opacity: 1;
      right: 0;
    }
  </style>
</head>

<body>
  <h3> Filter by dates</h3>
  <table bgcolor="#CCC">
    <form action="globalx.php" method="post">
      <tr>
        <td>Period:&nbsp;&nbsp;&nbsp; From&nbsp;</td>
        <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p1">&nbsp;&nbsp;To&nbsp;<input
            type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p2"></td>
        <td><button class="button"><span>OK</span></button></td>
      </tr>
    </form>
  </table>
  <hr>

  <?php if (!empty($p1)) {
    period($p1, $p2);
  } ?>
  <table border="1" style="font-size:20px;" cellspacing="0" cellpadding="0">
    <tr style="border: thin 1px #F63;">
      <td>Total in caisse</td>
      <td bgcolor="#6CCFFF"><?php if (!empty($p1)) {
        caisse($p1, $p2);
      } ?></td>
    </tr>
    <tr style="border: thin 1px #F63;">
      <td>Debts</td>
      <td bgcolor="#6CCFFF"><?php if (!empty($p1)) {
        dette($p1, $p2);
      } ?></td>
    </tr>
    <tr style="border: thin 1px #F63;">
      <td><strong>TOTAL</strong></td>
      <td bgcolor="#6CCFFF"><?php if (!empty($p1)) {
        echo $_SESSION['tcashier'] + $_SESSION['tdette'] . ' FRW';
      } ?></td>
    </tr>
  </table>
  <hr>

  <div class="row">
    <div class="col-lg-6" style="border: 1px solid #09F;">
      <br>
      <h4 class="text-center">DETAILS OF ALL INCOME</h4>
      <center>
        <table bgcolor="#CCC" border="0" style="font-size:15px;">
          <form action="globalx.php" method="post">
            <tr>
              <?php
              include(__DIR__ . '/link1.php');
              $products = "SELECT DISTINCT item  FROM receipts,orders WHERE receipts.order_id = orders.order_id ORDER BY item ASC  ";
              $retval = mysqli_query($con, $products);
              if (!$retval) {
                die('Could not get data: ' . mysqli_error($con));
              }
              while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                echo '<input type="hidden" value="' . $row['item'] . '" name="item">';
              }
              ?>
              <td>PERIOD: From</td>
              <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p11"> To <input type="date"
                  size="10" value="<?php echo date('Y-m-d') ?>" name="p22"></td>
              <td><button class="button"><span>OK</span></button>&nbsp;&nbsp;</td>
            </tr>
          </form>
        </table>
      </center>
      <?php if (isset($_POST['p11']) && ($_POST['p22'])) {
        $p11 = $_POST['p11'];
        $p22 = $_POST['p22']; ?>
        <a style="color:white; text-decoration:none;" href="analysis.php?p1=<?php echo $p11 ?>&p2=<?php echo $p22 ?>"
          target="_blank"><button class="button1"><span>Details</span></button></a>
      <?php } ?>
    </div>

    <div class="col-lg-6" style="border: 1px solid #09F;">
      <br>
      <h4 class="text-center">DATA COLLECTION TOOLs</h4>
      <?php
      echo '<form action="new-cashier.php" method="POST" target="_blank">
              <center><table width="0" bgcolor="#CCC" border="0" style="font-size:15px;">
                <tr>
                  <td>MONTH:&nbsp;&nbsp;&nbsp;</td>';
      echo "<td><select name='period' >";
      $retval = mysqli_query($link, "SELECT DISTINCT period FROM orders ORDER BY period DESC");
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        echo '<option value="' . $row['period'] . '">' . $row['period'] . '</option>';
      }
      if (isset($_POST['period'])) {
        $period = $_POST['period'];
      }
      echo '</select></td>
                  <td><button class="button" ><span>OK </span></button></form>&nbsp;&nbsp;</td>
                </tr>
              </table><br></center>';
      ?>
    </div>
  </div>
</body>

</html>