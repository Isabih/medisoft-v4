<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Consommation Print</title>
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
    window.print();
  </script>
</head>

<body>

  <?php
  include ('../../link.php');

  ?>

  <?php
  $med = "SELECT *  FROM address";
  $retvalmed = mysqli_query($link, $med);
  if (!$retvalmed) {
    die('Could not get data: ' . mysqli_error($link));
  }


  while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
    $district = $rowmed['district'];
    $hc = $rowmed['hc'];
  }
  ?>

  <div style="width:300px;margin-left:30px;">
    REPUBLIQUE DU RWANDA <br />
    <img src="../../republic.PNG" width="84" height="82" /> <br />
    MINISTERE DE LA SANTE <br />
    DISTRICT <?php echo strtoupper($district); ?>
    <br />
    CENTRE DE SANTE <?php echo strtoupper($hc); ?>
    <br /><br /><br />
  </div>

  <?php
  if (isset($_POST['p1']) && ($_POST['p2'])) {
    $p1 = $_POST['p1'];
    $p2 = $_POST['p2'];
  }
  ?>

  <!-- <center> -->
  <strong style="margin-left:30px;"><u>CONSOMMATION EN PHARMACIE DE DISTRIBUTION DU
      <?php echo '&nbsp;<b><i><u>' . $p1 . '</u></i> Au: <i><u>' . $p2 . '</u></i></b>' ?></u></strong> <br /><br />
  <table width="80%" border="1" style="border:1 solid #CCC; border-collapse: collapse;margin-left:30px;" cellspacing="0"
    cellpadding="0">
    <tr bgcolor="#CCCCCC">
      <td><strong>No&nbsp;&nbsp;</strong></td>
      <td><strong>DESIGNATION&nbsp;</strong></td>
      <td><strong>CONSUMMED QTY&nbsp;</strong></td>
      <td><strong>AMOUNT&nbsp;</strong></td>
      <td><strong>ACTUAL STOCK&nbsp;</strong></td>
      <td><strong>STOCK VALUE&nbsp;</strong></td>
    </tr>

    <?php
    if (isset($_POST['p1']) && ($_POST['p2'])) {
      $i = 0;
      $firstprev = 0;
      $tot = 0;
      $totstock = 0;
      $med = "SELECT DISTINCT item,description FROM orders,products WHERE orders.item=products.prod_id AND orders.date BETWEEN '$p1' AND '$p2' AND orders.type='med' ORDER BY description ASC";
      $retvalmed = mysqli_query($link, $med);
      if (!$retvalmed) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
        $i++;
        if ($i % 2 == 0)
          echo '<tr bgcolor="#D9FFD9">';
        else
          echo '<tr>';
        $med = $rowmed['item'];
        $pod = $rowmed['description'];
        echo '<td style="text-align:left;padding-left:10px;">' . $i . '</td>';
        echo '<td style="text-align:left;padding-left:10px;">' . $pod . '</td>';
        $med1 = "SELECT SUM(orders.quantity), orders.unityp,products.prod_id, products.qtty  FROM orders, products WHERE orders.type='med' AND orders.item='$med' AND orders.date BETWEEN '$p1' AND '$p2' AND products.description='$pod'";
        $retvalmed1 = mysqli_query($link, $med1);
        if (!$retvalmed1) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
          $pro_id = $rowmed1['prod_id'];
          $conso = $rowmed1['SUM(orders.quantity)'];
          $medcost = $rowmed1['SUM(orders.quantity)'] * $rowmed1['unityp'];
          echo '<td style="color:red;text-align:right;padding-right:10px;"><strong>' . $rowmed1['SUM(orders.quantity)'] . '</strong></td>';
          echo '<td style="text-align:right;padding-right:10px;">' . $medcost . '</td>';
          // get and display  the qtty remaining for products 													 
          $section = "SELECT SUM(order_qtty) AS totalreq FROM req, req_code WHERE req.prod_id='$pro_id' AND req_code.date BETWEEN '$p1' AND '$p2' ";
          $retval = mysqli_query($link, $section);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $totalreq = $row['totalreq'];
          }
          $section = "SELECT prev_qtty FROM req, req_code WHERE req.prod_id='$pro_id' AND req_code.date BETWEEN '$p1' AND '$p2' ORDER BY req_code.time DESC LIMIT 1  ";
          $retval = mysqli_query($link, $section);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $firstprev = $row['prev_qtty'];
          }
          $a = $totalreq + $firstprev;
          $rest = $a - $conso;
          echo '<td style="text-align:right;padding-right:10px;">' . $rowmed1['qtty'] . '</td>';
          $stockcost = $rowmed1['qtty'] * $rowmed1['unityp'];
          echo '<td style="text-align:right;padding-right:10px;">' . $stockcost . '</td>';
        }
        $tot += $medcost;
        $totstock += $stockcost;
        echo '</tr>';
      }
      echo '<tr bgcolor="#CCCCCC">
    <th colspan="3">TOTAL</th>    
    <td style="text-align:right;padding-right:10px;"><strong>' . $tot . '</strong></td>
	<td><strong></strong></td>
	<td bgcolor="ccccc"><strong>' . number_format($totstock, 0, ",", ".") . '</strong></td>
  </tr>  
</table>';
    }
    ?>
    <!-- </center> -->
    <br /><br />
    <!-- <strong>POUR LA REMISE</strong><br /> -->
    <em>(noms + signature)</em><br /><br />
    .........................................................................................................................<br /><br />


</body>

</html>