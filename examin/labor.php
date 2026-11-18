<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
  <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <title>.::LAB EXAMS</title>
  <style>
    .blink {
      animation: blinkingText 1.2s infinite;
    }

    @keyframes blinkingText {
      0% {
        background-color: #ff0;
      }

      49% {
        background-color: #ff0;
      }

      60% {
        background-color: transparent;
      }

      99% {
        background-color: transparent;
      }

      100% {
        background-color: #ff0;
      }
    }
  </style>
  <?php
  include(__DIR__ . '/../link.php');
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
  <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
    <form action="labor.php" method="post">
      <tr>
        <td>Period:&nbsp;&nbsp;&nbsp; From</td>
        <td><input type="date" value="<?php echo date('Y-m-d') ?>" name="p1">
          &nbsp;&nbsp;To
          <input type="date" value="<?php echo date('Y-m-d'); ?>" name="p2">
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
          echo '<th colspan="5">Du ' . $p1 . '&nbsp; Au &nbsp;' . $p2 . '</th>';
        }
        ?>
      </tr>
      <tr bgcolor="#CCCCCC">
        <th>No</th>
        <th>&nbsp;DESIGNATION</th>
        <th>&nbsp;INSURANCE</th>
        <th>&nbsp;CONSUMED QUANTITY</th>
        <th>&nbsp;AMOUNT(RWF)</th>
      </tr>
      <?php
      $i = 0;
      $tot = 0;
      $med = "SELECT DISTINCT (item),insurance,act,insurance_id  
      FROM orders o
      INNER JOIN patients p ON o.client_id = p.patient_id
      INNER JOIN insurance_patients ip ON p.insurance_id = ip.id
      INNER JOIN insurances i ON ip.insu_id = i.id
      INNER JOIN acts a ON o.item = a.act_id 
      WHERE o.type='laboratoire' AND o.date BETWEEN '$p1' AND '$p2' order by item";
      $retvalmed = mysqli_query($link, $med);
      if (! $retvalmed) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $i++;
        $itm = $rowmed['act'];
        $med = $rowmed['item'];
        $insurance_id = $rowmed['insurance_id'];
        $insurance = $rowmed['insurance'];
        echo '<tr>
        <td>' . $i . '</td>';
        echo '<td>' . $itm . '</td>';
        echo '<td>' . $insurance . '</td>';
        $med1 = "SELECT SUM(quantity), unityp FROM orders WHERE item='$med' AND type='laboratoire' AND date BETWEEN '$p1' AND '$p2'";
        $retvalmed1 = mysqli_query($link, $med1);
        if (! $retvalmed1) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
          $medcost = $rowmed1['SUM(quantity)'] * $rowmed1['unityp'];
          echo '<td><center>' . $rowmed1['SUM(quantity)'] . '</center></td>';
          echo '<td><center>' . $medcost . '</center></td>';
        }
        echo '</tr>';
      }
      $tot += $medcost; 
      ?>
      <tr bgcolor="#CCCCCC">
        <th colspan="4">TOTAL</th>
        <th><?php echo $tot ?></th>
      </tr>
    </table>
  </center>
  <br />
</body>

</html>