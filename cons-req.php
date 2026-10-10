<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::TARIFICATION</title>
  <script type="text/javascript" src="script.js"></script>
  <style>
    tr:hover {
      border: 1px solid #F00;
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
  <script>
    function getVote(int) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else {
        // code for IE6, IE5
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
  </script>


  <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  include(__DIR__ . '/link.php');
  ////
  $user_id = $_SESSION['user_id'];

  $usr = $_SESSION['name'];
  $select_query = "SELECT * FROM users WHERE fullname='$usr'";
  $select_query_run = mysqli_query($link, $select_query);
  if ($select_query_run) {
    if (mysqli_num_rows($select_query_run) > 0) {
      $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
      $fullname = $row['fullname'];
      $post = $row['post'];
      $username = $row['username'];
      $password = $row['password'];
      $levels = $row['levels'];
    } else {
      die('Error in the SELECT query 110 ' . mysqli_error($link));
    }
  }
  ////	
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
    if ($req_number == 0) {
      ///////////////// initial requisition //////////////////////////////
      $product = $_POST['product'];
      $qtty = $_POST['qtty'];
      $med = "SELECT qtty  FROM consommables WHERE id=$product";
      $retvalmed = mysqli_query($link, $med);
      if (!$retvalmed) {
        die('Could not get data: 142 ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $prev = $rowmed['qtty'];
      }

      $newq = $qtty + $prev; //new qtty			 
      $x = mysqli_query($link, "UPDATE consommables SET qtty ='$newq', date='$date'  WHERE id =$product"); //update the stock qtty
      if (!$x) {
        die('Could not Update data: 148 ' . mysqli_error($link));
      }

      $req_id = 1;
      $y = mysqli_query($link, "INSERT INTO req_consum (req_id,req_number,consum_id,prev_qtty,order_qtty,user_id) VALUES ($req_id,$req_number,$product,$prev,$qtty,$user_id)");
      if (!$y) {
        die('Could not Insert data: 152 ' . mysqli_error($link));
      }
      echo '<font color="green"><strong>Added!</strong></font></br>';

      $per = "SELECT service_id  FROM internal WHERE location='$facility'";
      $retvalper = mysqli_query($link, $per);
      if (!$retvalper) {
        die('Could not get data: 158 ' . mysqli_error($link));
      }
      while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        $loc_id = $rowper['service_id'];
      }
      $period = date("M-Y", strtotime($date));

      $z = mysqli_query($link, "INSERT INTO req_code_consum(req_number,facility_id,consum_id,period,date,comment,user_id) VALUES ($req_number,'$loc_id',$product,'$period', '$date','$comment',$user_id)");
      if (!$z) {
        die('Could not Insert dataS: 164 ' . mysqli_error($link));
      }
    } /////////////////end initial requisition//////////////////////////////
    else {
      $product = $_POST['product'];
      $qtty = $_POST['qtty'];
      $med = "SELECT qtty  FROM consommables WHERE id='$product'";
      $retvalmed = mysqli_query($link, $med);
      if (!$retvalmed) {
        die('Could not get data: 173 ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $prev = $rowmed['qtty'];
      }

      /////////////////Prevention of requisition qtty > stock qtty//////////////////////////////
      $pe = "SELECT name_consommable,balance FROM stock_consum,consommables WHERE stock_consum.consum_id=consommables.id AND stock_consum.consum_id=$product ORDER BY stock_id DESC LIMIT 1";
      $retvalpe = mysqli_query($link, $pe);
      if (!$retvalpe) {
        die('Could not get data: 181 ' . mysqli_error($link));
      }
      while ($rowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
        $balanc = $rowpe['balance'];
      }
      if ($qtty > $balanc) {
        echo '<font color="red"><strong>Enter Requisition Qtty Less Than Stock Qtty!</strong></font></br>';
      } else {         //}
        /////////////////end Prevention of requisition qtty > stock qtty//////////////////////////////				 

        //$newq=$qtty+$prev;//new qtty	
        $req_id = 1;
        $today = date('Y-m-d');

        $x = mysqli_query($link, "INSERT INTO req_consum (req_id, req_number, consum_id, prev_qtty, order_qtty,user_id) VALUES ('$req_id','$req_number', '$product','$prev','$qtty',$user_id)");
        if (!$x) {
          die('Could not Insert data: 198 ' . mysqli_error($link));
        }
        /*$y = mysqli_query ($link,"UPDATE consommables SET qtty ='$newq', date='$date'  WHERE id =$product");//update the stock qtty
        if (! $y)
		    { die('Could not Update data: 152 ' . mysqli_error($link));	}*/
        echo '<font color="green"><strong>Added!</strong></font></br>';
        $per = "SELECT service_id  FROM internal WHERE location='$facility'";
        $retvalper = mysqli_query($link, $per);
        if (!$retvalper) {
          die('Could not get data: 206 ' . mysqli_error($link));
        }
        while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          $loc_id = $rowper['service_id'];
        }
        $period = date("M-Y", strtotime($date));
        $z = mysqli_query($link, "INSERT INTO req_code_consum (req_number,facility_id,consum_id, period, date, comment, user_id) VALUES ($req_number,'$loc_id',$product, '$period', '$date','$comment', $user_id)");
        if (!$z) {
          die('Could not Insert data: 213 ' . mysqli_error($link));
        }
      }
    }
  }
  ?>
</head>

<body>
  <?php
  if (isset($_POST['conf'])) {
    $reqno = $_POST['conf'];
    $today = date('Y-m-d');
    $b = mysqli_query($link, "UPDATE req_code_consum SET confirm_dist =1 WHERE req_number=$reqno AND user_id=$user_id");
    if (!$b) {
      die('Could not update data :' . mysqli_error($link));
    }
  }
  ?>
  <font style="background-color:#CCC;" size="+1">Requisition No.: <strong><?php echo $code ?></strong> Date: <strong><?php echo $date ?></strong></font><br />
  <form action="cons-req.php" method="POST">
    <table class="table-hidden">
      <tr>
        <td>
          <?php
          $products = "SELECT * FROM consommables WHERE type='medical' ORDER BY name_consommable ASC  ";
          echo '<select style="width:300px; height:30px;" name="product" onchange="getVote(this.value)">';
          echo '<option  value="">Select an item</option>';
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            echo '<option  value="' . $row['id'] . '">' . $row['name_consommable'] . '</option>';
          }
          echo '</select>';
          ?>
          <br />
        </td>
        <input type="hidden" value="<?php echo $code; ?>" name="code" />
        <input type="hidden" value="<?php echo $date; ?>" name="date" />
        <td><input type="text" size="3" placeholder='Qty' name="qtty" /></td>
        <td><button class="button medi-btn-green"><span>+</span></button> </td>
        <td>
          <div id="poll"></div>
        </td>
      </tr>
    </table>
  </form>
  <hr />
  <iframe style="width:100%; height:350px; border:1px solid #069; overflow:auto;" src="cons-request.php?code=<?php echo $code; ?>&user_id=<?php echo $user_id; ?>"> </iframe><br />
  <table width="200" border="0">
    <tr>
      <td>
        <form action="cons-req.php" method="post">
          <input type="hidden" value="<?= $code; ?>" name="conf" />
          <button class="button medi-btn-green"><span>Confirm</span></button>
        </form>
      </td>
    </tr>
  </table>
</body>

</html>