<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <!-- <script src="../../bootstrap/js/bootstrap.min.js"></script> -->
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/home-sidenav.css">
  <title>.::Pharmacy</title>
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
      xmlhttp.open("GET", "../../proddetails.php?product=" + int, true);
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
      padding-left: 30px;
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
  include(__DIR__ . '/../../link.php');
  $user_id = $_SESSION['user_id'];
  if (isset($_POST['comment'])) {
    $code = $_POST['code'];
    $date = $_POST['date'];
    $facility = 'Main';
    $comment = $_POST['comment'];
    $_SESSION['code'] = $code;
    $_SESSION['date'] = $date;
    $_SESSION['facility'] = $facility;
    $_SESSION['comment'] = $comment;
  } else {
    $code = $_SESSION['code'];
    $date = $_SESSION['date'];
    $facility = $_SESSION['facility'];
    $comment = $_SESSION['comment'];
  }

  if (isset($_POST['product']) && ($_POST['qtty'])) {
    $req_number = $_POST['code'];
    if ($req_number == 0) /////////////////initial requisition//////////////////////////////
    {
      $product = $_POST['product'];
      $qtty = $_POST['qtty'];
      $med = "SELECT qtty  FROM products WHERE prod_id=$product";
      $retvalmed = mysqli_query($link, $med);
      if (!$retvalmed) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $prev = $rowmed['qtty'];
      }

      $newq = $qtty + $prev; //new qtty			 
      $x = mysqli_query($link, "UPDATE products SET qtty ='$newq', date='$date'  WHERE prod_id =$product"); //update the stock qtty
      if (!$x) {
        die('Could not Update data: ' . mysqli_error($link));
      }

      $req_id = 1;
      $y = mysqli_query($link, "INSERT INTO req (req_id,req_number,prod_id,prev_qtty,order_qtty,date,user_id) VALUES ($req_id,$req_number,$product,$prev,$qtty,'$date',$user_id)");
      if (!$y) {
        die('Could not Insert data: ' . mysqli_error($link));
      }
      // echo '<font color="green"><strong>Added!</strong></font></br>';

      $per = "SELECT service_id  FROM internal WHERE location='$facility'";
      $retvalper = mysqli_query($link, $per);
      if (!$retvalper) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        $loc_id = $rowper['service_id'];
      }
      $period = date("M-Y", strtotime($date));

      $z = mysqli_query($link, "INSERT INTO req_code(req_number,facility_id,prod_id,period,date,comment,user_id) VALUES ($req_number,'$loc_id',$product,'$period', '$date','$comment',$user_id)");
      if (!$z) {
        die('Could not Insert dataS: ' . mysqli_error($link));
      }
    } /////////////////end initial requisition//////////////////////////////
    else {
      $product = $_POST['product'];
      $qtty = $_POST['qtty'];
      $med = "SELECT qtty  FROM products WHERE prod_id=$product";
      $retvalmed = mysqli_query($link, $med);
      if (!$retvalmed) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $prev = $rowmed['qtty'];
      }

      /////////////////Prevention of requisition qtty > stock qtty//////////////////////////////
      $pe = "SELECT description,balance FROM stock,products WHERE stock.prod_id=products.prod_id AND stock.prod_id=$product ORDER BY stock_id DESC LIMIT 1";
      $retvalpe = mysqli_query($link, $pe);
      if (!$retvalpe) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
        $balanc = $rowpe['balance'];
      }
      if ($qtty > $balanc) {
        echo '<font color="red"><strong>Enter Requisition Qtty Less Than Stock Qtty!</strong></font></br>';
      } else {         //}
        /////////////////end Prevention of requisition qtty > stock qtty//////////////////////////////
        $req_id = 1;
        $y = mysqli_query($link, "INSERT INTO req (req_id,req_number,prod_id,prev_qtty,order_qtty,date,user_id) VALUES ($req_id,$req_number,$product,$prev,$qtty,'$date',$user_id)");
        if (!$y) {
          die('Could not Insert data: ' . mysqli_error($link));
        }
        echo '<font color="green"><strong>Added!</strong></font></br>';

        $per = "SELECT service_id  FROM internal WHERE location='$facility'";
        $retvalper = mysqli_query($link, $per);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          $loc_id = $rowper['service_id'];
        }
        $period = date("M-Y", strtotime($date));

        $z = mysqli_query($link, "INSERT INTO req_code(req_number,facility_id,prod_id,period,date,comment,user_id) VALUES ($req_number,'$loc_id',$product,'$period', '$date','$comment',$user_id)");
        if (!$z) {
          die('Could not Insert data: ' . mysqli_error($link));
        }
      } //Closing Prevention of requisition qtty > stock qtty
    }
  }
  ?>
  <?php
  if (isset($_POST['conf'])) {
    $reqno = $_POST['conf'];
    $today = date('Y-m-d');
    $b = mysqli_query($link, "UPDATE req_code SET confirm_dist =1 WHERE req_number=$reqno AND user_id=$user_id");
    if (!$b) {
      die('Could not update data :' . mysqli_error($link));
    }
  }
  ?>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "../section/sidenav-reporting.html"; ?>
  <div class="container-fluid">
    <div class="container" style="height: 95vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      // require "../../link.php";
      createHeaderPharmacy('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <font style="background-color:#CCC;" size="+1">Requisition No.: <strong><?php echo $code ?></strong> Date: <strong><?php echo $date ?></strong></font>
      <br />
      <form action="req.php" method="POST">
        <table>
          <tr>
            <td>
              <?php
              $products = "SELECT * FROM products ORDER BY description ASC  ";
              echo '<select style="width:300px; height:30px;" name="product" onchange="getVote(this.value)">';
              echo '<option  value="">Select a drug</option>';
              $retval = mysqli_query($link, $products);
              if (!$retval) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                echo '<option  value="' . $row['prod_id'] . '">' . $row['description'] . '</option>';
              }
              echo '</select>';
              ?><br />
            </td>
            <input type="hidden" value="<?php echo $code; ?>" name="code" />
            <input type="hidden" value="<?php echo $date; ?>" name="date" />
            <td><input type="text" size="3" placeholder='Qtté' name="qtty" /></td>
            <td><button class="button"><span>+</span></button> </td>
            <td>
              <div id="poll"></div>
            </td>
          </tr>
        </table>
      </form>
      <hr />
      <iframe style="width:700px; height:350px; border:1px solid #069; overflow:auto;" src="request.php?code=<?php echo $code; ?>&user_id=<?php echo $user_id; ?>"></iframe><br />
      <table width="200" border="0">
        <tr>
          <td>
            <form action="req.php" method="post">
              <input type="hidden" value="<?= $code ?>" name="conf" />
              <button class="button"><span>Confirm</span></button>
            </form>
          </td>
          <td></td>
        </tr>
      </table>
</body>

</html>