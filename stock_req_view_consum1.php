<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <script src="jquery.js"></script>
  <script type="text/javascript">
    $('document').ready(function() {
      $('#confirm').on('click', function() {
        $('#confirm').hide();
      });
    });
  </script>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #333;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 3px;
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

    /*.button span:after {content: '»'; position: absolute; opacity: 0; top: 0; right: -20px; transition: 0.5s;}
.button:hover span {padding-right: 25px;}*/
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
      padding-left: 5px;
      font-size: 16px;
      width: 50px;
    }
  </style>

</head>

<body>


  <?php
  include(__DIR__ . '/link.php');
  error_reporting(E_PARSE | E_ERROR);
  session_start();
  if (isset($_POST['conf'])) {
    $reqno = $_POST['conf'];
  } else {
    $req_code = $_POST['req_code'];
  }
  ?>
  <?php
  if (isset($_POST['qty'])) {
    $reqid = intval($_POST['reqid']);
    $req_code = intval($_POST['req_code']);
    $qty = intval($_POST['qty']);

    $stmt = $link->prepare("UPDATE req_consum SET order_qtty = ? WHERE consum_id = ? AND req_number = ?");
    $stmt->bind_param("iii", $qty, $reqid, $req_code);

    if (!$stmt->execute()) {
      die('Could not UPDATE data: ' . $stmt->error);
    }

    $stmt->close();
  }

  ?>
  <?php
  if (isset($_POST['conf'])) {
    $reqno = $_POST['conf'];
    $b = mysqli_query($link, "UPDATE req_consum SET confirmed =1 WHERE req_number=$reqno"); //confirms the order
    if (! $b) {
      die('Could not update data : 67 ' . mysqli_error($link));
    }
    $ba = mysqli_query($link, "UPDATE req_code_consum SET confirmed =1 WHERE req_number=$reqno"); //confirms the order
    if (! $ba) {
      die('Could not update data : 70 ' . mysqli_error($link));
    }
    if ($reqno == 0) {
    } else {
      $med = "SELECT * FROM consommables,req_consum WHERE consommables.id=req_consum.consum_id AND req_consum.req_number=$reqno ORDER BY req_id DESC ";
      $retvalmed = mysqli_query($link, $med);
      if (! $retvalmed) {
        die('Could not get data: 78 ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $pid = $rowmed['id'];
        $ordqtty = $rowmed['order_qtty'];
        $prevqty = $rowmed['qtty'];
        $newq = $ordqtty + $prevqty; //new qtty		
        //$date=$_SESSION['date'];	 
        $date = date('Y-m-d');
        $x = mysqli_query($link, "UPDATE consommables SET qtty ='$newq', date='$date'  WHERE id =$pid"); //update the stock qtty
        if (! $x) {
          die('Could not Update data: 88 ' . mysqli_error($link));
        }
        //////////////////////stock distribution//////////////////////////////////////////
        $qry = "SELECT * FROM stock_consum WHERE consum_id=$pid ORDER BY stock_id DESC LIMIT 1";
        $qry_run = mysqli_query($link, $qry);
        if (!$qry_run) {
          die("Could not Select data: 92 " . mysqli_error($link));
        }
        while ($row = mysqli_fetch_assoc($qry_run)) {
          $bchno = $row['batchno'];
          $exdte = $row['expdate'];
          $bala = $row['balance'];
          $date3 = $row['date'];
          $balance = $bala - $ordqtty;
          $usr = $_SESSION['name'];
          $select_query = "SELECT * FROM users WHERE fullname='$usr'";
          $select_query_run = mysqli_query($link, $select_query);
          if ($select_query_run) {
            if (mysqli_num_rows($select_query_run) > 0) {
              $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
              $user = $row['id'];
            } else {
              die('Error in the SELECT query 111 ' . mysqli_error($link));
            }
          }
          ///////////////////////////////////////////////////////Preventing-Duplication///////////////////////////////////////////////////////////////////////////
          $select_q = "SELECT * FROM stock_consum WHERE consum_id=$pid AND date='$date3' AND from_to='Distribution' AND batchno='$bchno' AND expdate='$exdte' AND issued=$ordqtty AND balance=$balance AND user='$user'";
          $select_qn = mysqli_query($link, $select_q);
          if (!$select_qn) {
            die('Error in the SELECT query 116 ' . mysqli_error($link));
          } {
            if (mysqli_num_rows($select_qn) > 0) {
              echo '<font color="green"><strong>Already Confirmed!!!</strong></font>';
            } else {

              ///////////////////////////////////////////////////////end-Preventing-Duplication/////////////////////////////////////////////////////////////////////////*/		 
              $z = mysqli_query($link, "INSERT INTO stock_consum(consum_id,date,from_to,batchno,expdate,issued,balance,user) VALUES ($pid,'$date','Distribution','$bchno','$exdte',$ordqtty,$balance,'$user')");
              if (! $z) {
                die('Could not Insert data: 127 ' . mysqli_error($link));
              }
            }
          }
        }
      } //close-Preventing-Duplication
      /////////////////end stock distribution/////////////////////////////////////////*/			
    }
    echo '<font color="green"><strong>Confirmed</strong></font></br>';
    echo ' <form action="print_req_consum.php" method="post" target="_top">';
    echo '<input type="hidden"  name="req_code" value="' . $reqno . '">';
    echo '<button class="button1" ><span>&nbsp;&nbsp;&nbsp;&nbsp;</span></button>';
    echo '</form>';
  }
  ?>
  <table style="font-size:13px; border-collapse: collapse;" width="0" border="0" cellspacing="0" cellpadding="0">
    <tr bgcolor="">
      <td colspan="7"></td>
    </tr>
    <tr bgcolor="#CCCCCC">
      <td><b>No</b></td>
      <td><b>DESIGNATION</b></td>
      <td><b>PREV QTY</b></td>
      <td colspan=""><b>REQ QTY</b></td>
      <td></td>
      <td>
        <form action="stock_req_view_consum.php" method="post">
          <button class="button"><span>Back</span></button>
        </form>
      </td>
      <td>
        <form action="print_req_consum.php" method="post" target="_top">
          <input type="hidden" name="req_code" value=" <?php echo $req_code ?> ">
          <button class="button1"><span>&nbsp;&nbsp;&nbsp;&nbsp;</span></button>
        </form>
      </td>
    </tr>
    <?php
    if (isset($_POST['req_code'])) {
      $req_code = $_POST['req_code'];
      $i = 0;
      $med = "SELECT * FROM consommables,req_consum WHERE consommables.id=req_consum.consum_id AND req_consum.req_number=$req_code ORDER BY req_id DESC ";
      $retvalmed = mysqli_query($link, $med);
      if (! $retvalmed) {
        die('Could not get data: 169 ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $confir = $rowmed['confirmed'];
        $i++;
        if ($i % 2 == 0)
          echo '<tr bgcolor="#D9FFD9">';
        else
          echo '<tr>';
        echo '<form  action="stock_req_view_consum1.php" method="post">';
        echo '<td width="35">' . $i . '</td>';
        echo '<td width="200">' . $rowmed['name_consommable'] . '</td>';
        echo '<td width="100" bgcolor="">' . $rowmed['prev_qtty'] . '</td>';
        echo '<td width="90" align="center">' . $rowmed['order_qtty'] . '</td>';
        if ($confir == 0) {
          echo '<td><input type="text" name="qty" /><input type="hidden" name="reqid" value="' . $rowmed['id'] . '"><input type="hidden" name="req_code" value="' . $req_code . '"><input type="submit" value="Ok" class="button"/></td>';
        }
        echo '<input type="hidden" name="req_id" value="' . $rowmed['req_id'] . '">';
        echo '<td width="" bgcolor=""></td>';
        echo '<td width="" bgcolor=""></td>';
        echo '</form>';
        echo '</tr>';
      }
    }
    ?>
    <tr>
      <td><br />
        <?php
        if ($confir == 0) {
          echo '<form action="stock_req_view_consum1.php" method="post">
   <input type="hidden" value="' . $req_code . '" name="conf" />
   <button class="button" id="confirm"><span>Confirm</span></button>
   </form>';
        }
        ?>
      </td>
      <td>

      </td>
    </tr>

  </table>
</body>

</html>