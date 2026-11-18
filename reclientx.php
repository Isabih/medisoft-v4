<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <title>.::MEDICAMENTS</title>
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

    /* .button:hover span {padding-right: 25px;} */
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
  include(__DIR__ . '/link.php');
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>
</head>

<body bgcolor="">
  <center>
    <h3> Received Clients By User</h3>
    <hr>
    <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
      <form action="reclients.php" method="post" target="_blank">
        <tr>
          <td>
            <?php
            $products = "SELECT DISTINCT u.fullname
             FROM users u
             INNER JOIN orders o ON o.user = u.id
             INNER JOIN receipt r ON r.client_id = o.client_id
             ORDER BY u.fullname ASC";




            echo '<select class="form-control" style="width:230px;" name="fullname">
              <option  value="souche">... Select a User ...</option>';
            $retval = mysqli_query($link, $products);
            if (! $retval) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
              echo '<option  value="' . $row['fullname'] . '">' . $row['fullname'] . '</option>';
            }
            echo '</select>';
            ?>
          </td>
          <td>&nbsp;Date</td>
          <td><input class="form-control" type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="date"></td>
          <td><button class="button"><span>OK</span></button></td>
        </tr>
      </form>
    </table>
  </center>
</body>

</html>