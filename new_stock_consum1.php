<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::TARIFICATION</title>
  <script type="text/javascript" src="script.js"></script>
  <script>
    function getVote(int) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "consumdetails.php?product=" + int, true);
      xmlhttp.send();
    }

    function getVote2(int) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll1").value = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "consumprice.php?product=" + int, true);
      xmlhttp.send();
    }
  </script>
  <style>
    tr:hover {
      border: 1px solid #F00;
    }

    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #096;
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

    .button:hover span {
      padding-right: 25px;
    }

    .button1 {
      border: hidden;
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
      background-image: url(img/print-button.png);
      background-repeat: no-repeat;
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

    .test:hover {
      background-color: #F4F4F4;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 12px;
      font-size: 16px;
    }
  </style>
  <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>
  <?php
  include(__DIR__ . '/link.php');
  $user_id = $_SESSION['user_id'];
  @$msge = $_GET['msg'];
  if (isset($_POST['from'])) {
    $date = $_POST['date'];
    $from = $_POST['from'];
    $_SESSION['date'] = $date;
    $_SESSION['from'] = $from;
  } else {
    $date = $_SESSION['date'];
    $from = $_SESSION['from'];
  }

  if (isset($_POST['product']) && ($_POST['received'])) {
    $prod_id = $_POST['product'];
    $received = $_POST['received'];
    $batchno = $_POST['batchno'];
    $expdate = $_POST['expdate'];
    $PA = $_POST['PA'];
    $PV = $PA + (20 * $PA) / 100;
    $q = mysqli_query($link, "UPDATE consommables SET unit_price =$PV, date='$date', verified=0 WHERE id =$prod_id");
    if (!$q) {
      die("Could not Select data: " . mysqli_error($link));
    }

    $qry = "SELECT * FROM stock_consum WHERE consum_id=$prod_id ORDER BY stock_id DESC LIMIT 1";
    $qry_run = mysqli_query($link, $qry);
    if (!$qry_run) {
      die("Could not Select data: " . mysqli_error($link));
    }
    if (mysqli_num_rows($qry_run) > 0) {
      while ($row = mysqli_fetch_assoc($qry_run)) {
        $bala = $row['balance'];
        $balance = $bala + $received;

        $z = mysqli_query($link, "INSERT INTO stock_consum(consum_id,date,from_to,batchno,expdate,received,balance,user) VALUES ($prod_id,'$date','$from','$batchno','$expdate',$received,$balance,$user_id)");
        if (! $z) {
          die('Could not Insert data: ' . mysqli_error($link));
        }
        $msge = 'Added Successfully !';
        header('location:new_stock_consum1.php?product=' . $prod_id . '&msg=' . $msge);
      }
    } else {
      $zi = mysqli_query($link, "INSERT INTO stock_consum(consum_id,date,from_to,batchno,expdate,received,balance,user) VALUES ($prod_id,'$date','$from','$batchno','$expdate',$received,$received,$user_id)");
      if (! $zi) {
        die('Could not Insert data: ' . mysqli_error($link));
      }
      $msge = 'Added Successfully !';
      header('location:new_stock_consum1.php?product=' . $prod_id . '&msg=' . $msge);
    }
  }

  ?>
</head>

<body>
  <font color="#009900" size="+1"><?php echo $msge; ?></font><br />
  <font style="background-color:#CCC;" size="+1">New Stock From:<strong><?php echo $from ?></strong>&nbsp;&nbsp;&nbsp;&nbsp;Date: <strong><?php echo $date ?></strong></font>
  <br />
  <form action="new_stock_consum1.php" method="POST">
    <table>
      <tr>
        <td>
          <?php
          $products = "SELECT * FROM consommables WHERE type='medical' ORDER BY name_consommable ASC  ";
          echo '<select style="width:300px; height:30px;" name="product" onchange="getVote(this.value)" onblur="getVote2(this.value)">';
          echo '<option  value="">Select a consummable</option>';
          $retval = mysqli_query($link, $products);
          if (! $retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $pid = $row['id'];
            echo '<option  value="' . $row['id'] . '">' . $row['name_consommable'] . '</option>';
          }
          echo '</select>';
          ?><br />
        </td>
        <td>
          <div id="poll"></div>
        </td>
        <input type="hidden" value="<?php echo $from; ?>" name="from" />
        <input type="hidden" value="<?php echo $date; ?>" name="date" />
      </tr>
      <tr>
        <td>Quantity:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type="text" size="10" placeholder='Qty' name="received" /></td>
      </tr>
      <tr>
        <td>Batch No:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type="text" size="10" placeholder='Batch No' name="batchno" /></td>
      </tr>
      <tr>
        <td>Expiry Date:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type="date" size="10" placeholder='Expiry Date' value="<?php echo date('Y-m-d'); ?>" name="expdate" /></td>
      </tr>
      <tr>
        <td>Buying Price:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type="text" size="10" placeholder='Buying Price' id="poll1" name="PA" /></td>
      </tr>
      <tr>
        <td><button class="button"><span>Save</span></button> </td>
      </tr>
    </table>
  </form>
  <hr />
  <iframe style="width:700px; height:350px; border:1px solid #069; overflow:auto;" src="new_stocks_consum.php?date=<?php echo $date; ?>"></iframe><br />
  <table width="200" border="0">
    <tr>
      </td>
    </tr>
  </table>
</body>

</html>