<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::MEDICAMENTS</title>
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
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }
  </style>
  <?php
  error_reporting(E_ERROR | E_PARSE);
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>
  <?php
  include(__DIR__ . '/../link.php');
  ?>
</head>

<body bgcolor="">
  <h3> EXAM'S RESULT REPORTS</h3>
  <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
    <form action="results.php" method="post">
      <tr>
        <td> &nbsp;From: </td>
        <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p1">
        </td>
        <td> &nbsp;To: </td>
        <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p2">
        </td>
        <td><button class="button"><span>OK</span></button></td>
      </tr>
    </form>
  </table>
  <hr />
  <center>
    <table width="99%" border="1" cellspacing="0" cellpadding="0">
      <tr bgcolor="#AAD5FF">
        <?php
        error_reporting(E_ERROR | E_PARSE);
        if (isset($_POST['p1']) && ($_POST['p2'])) {
          $p1 = $_POST['p1'];
          $p2 = $_POST['p2'];
          echo '<th colspan="6">From <i><u>' . $p1 . '</i></u>&nbsp; To &nbsp;<i><u>' . $p2 . '</i></u></th>';
        }
        ?>
      </tr>
      <tr bgcolor="#CCCCCC">
        <th>No</th>
        <th>&nbsp;LAB EXAMS</th>
        <th>&nbsp;POSITIVE</th>
        <th>&nbsp;NEGATIVE</th>
        <th>&nbsp;OTHERS</th>
        <th>&nbsp;TOTAL</th>
      </tr>
      <?php
      $i = 0;
      $tot = 0;
      $med = "SELECT DISTINCT exam_id,act  FROM lab_results,acts WHERE lab_results.exam_id = acts.act_id AND lab_results.date BETWEEN '$p1' AND '$p2' order by act";
      $retvalmed = mysqli_query($link, $med);
      if (! $retvalmed) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $i++;
        $itm = $rowmed['act'];
        $med = $rowmed['exam_id'];
        echo '<tr>
        <td>' . $i . '</td>';
        echo '<td>' . $itm . '</td>';
        echo '<td style="text-align:right;padding-right:10px;">';
        $me = "SELECT count(pos_neg_result) AS cnt FROM lab_results WHERE lab_results.exam_id = '$med' AND pos_neg_result IN ('1','A+','A-','B+','B-','AB+','AB-','O+','O-') AND lab_results.date BETWEEN '$p1' AND '$p2'";
        $retvalme = mysqli_query($link, $me);
        if (! $retvalme) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowme = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)) {
          $resp = $rowme['cnt'];
          $totp += $resp;
          echo $resp;
        }
        echo '</td>';
        echo '<td style="text-align:right;padding-right:10px;">';
        $me = "SELECT count(pos_neg_result) AS cnt FROM lab_results WHERE lab_results.exam_id = '$med' AND pos_neg_result='3' AND lab_results.date BETWEEN '$p1' AND '$p2'";
        $retvalme = mysqli_query($link, $me);
        if (! $retvalme) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowme = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)) {
          $resn = $rowme['cnt'];
          $totn += $resn;
          echo $resn;
        }
        echo '</td>';
        echo '<td style="text-align:right;padding-right:10px;">';
        $me = "SELECT count(pos_neg_result) AS cnt FROM lab_results WHERE lab_results.exam_id = '$med' AND pos_neg_result='2' AND lab_results.date BETWEEN '$p1' AND '$p2'";
        $retvalme = mysqli_query($link, $me);
        if (! $retvalme) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowme = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)) {
          $reso = $rowme['cnt'];
          $toto += $reso;
          echo $reso;
        }
        echo '</td>';
        echo '<td style="text-align:right;padding-right:10px;">';
        echo $reso + $resp + $resn;
        echo '</td>';
        $tot = $totp + $totn + $toto;
        $t = $reso + $resp + $resn;
        $gt += $t;
        echo '</tr>';
      }
      ?>
      <tr bgcolor="#CCCCCC">
        <th colspan="2">TOTAL</th>
        <th colspan="" style="text-align:right;padding-right:10px;"><?php echo $totp ?></th>
        <th colspan="" style="text-align:right;padding-right:10px;"><?php echo $totn ?></th>
        <th colspan="" style="text-align:right;padding-right:10px;"><?php echo $toto ?></th>
        <th colspan="" style="text-align:right;padding-right:10px;"><?php echo $gt ?></th>
      </tr>
    </table>
  </center>
  <br />
</body>

</html>