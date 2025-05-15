<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::ALL-INCOMES</title>
  <?php
  error_reporting(E_ERROR | E_PARSE);
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>
  <?php
  ini_set('memory_limit', '5000M');
  ini_set('max_execution_time', 0);
  include('link.php');
  $p1 = $_GET['p1'];
  $p2 = $_GET['p2'];
  function should($pa, $pb)
  {
    include('link1.php');
    echo '<tr><td colspan="3"><strong><em>Pour les prives</em></strong></td></tr>';
    $p1 = $pa;
    $p2 = $pb;
    $i = 0;
    $firstprev = 0;
    $tot = 0;
    $t = 0;
    $ggtot = 0;

    $analy = "SELECT DISTINCT o.item  FROM orders o
    JOIN patients p ON o.client_id=p.patient_id
    LEFT JOIN insurances i ON p.insurance_id=i.id
    WHERE o.date BETWEEN '$p1' AND '$p2' AND o.insured=1 AND i.insurance='PRIVE' ORDER BY o.item ASC"; 
    $retvalanaly = mysqli_query($link, $analy);
    if (!$retvalanaly) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
      $tot = 0;
      $gtot = 0;
      $item = $rowanaly['item'];
      $j = 0;
      $qtte2 = 0;
      $u = 0;
      $analy1 = "SELECT quantity, unityp  FROM orders o 
      JOIN patients p ON o.client_id=p.patient_id
      LEFT JOIN insurances i ON p.insurance_id=i.id
      WHERE o.item='$item' AND o.date BETWEEN '$p1' AND '$p2' AND o.insured=1 AND i.insurance='PRIVE'";
      $retvalanaly1 = mysqli_query($link, $analy1);
      if (!$retvalanaly1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowanaly1 = mysqli_fetch_array($retvalanaly1, MYSQLI_ASSOC)) {
        $j++;
        $qtte = $rowanaly1['quantity'];
        $qtte2 += $qtte;
        $tot = $rowanaly1['quantity'] * $rowanaly1['unityp'];
        $gtot += $tot;
      }
      $i++;
      if ($i % 2 == 0)
        echo '<tr bgcolor="#D9FFD9">';
      else
        echo '<tr>';
      echo '<td>' . $i . '</td>';
      echo '<td>' . $item . '(<font color="#FF0000"><strong>' . $qtte2 . '</strong></font>)</td>';
      echo '<td><font color="#000000"><strong>' . $gtot . '</strong></font></td>';
      $ggtot += $gtot;
      $_SESSION['should'] = $ggtot;
      echo '</tr>';
    }
  }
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
      content: '>>';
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

    .cl {
      padding: 5px;
      position: absolute;
      left: 5px;
      top: 100px;
    }

    .cl1 {
      box-shadow: 0px 0px 10px 0px #000;
      background-color: #C5E2E2;
      padding: 5px;
      border-radius: 10px;
      box-shadow: 20px;
      position: absolute;
      left: 400px;
      top: 120px;
    }

    .cl2 {
      box-shadow: 0px 0px 10px 0px #000;
      background-color: #C5E2E2;
      padding: 5px;
      border-radius: 10px;
      box-shadow: 20px;
      position: absolute;
      left: 200px;
      top: 120px;
    }

    .style1 {
      font-size: 16px;
      font-weight: bold;
    }
  </style>
</head>

<body bgcolor="">
  <?php
  $torder = 0;
  $tot = 0;
  $t = 0;
  ?>
  <div style="position: absolute; background-color: #FFF; width: 561px; height: 734px; overflow: auto; left: 9px; top: 16px;">
    <table width="404" border="1" cellpadding="2" cellspacing="1" bordercolor="#000000" style="font-size:15px; border-collapse: collapse;" width="0">
      <?php
      $med1 = "SELECT *  FROM address ";
      $retvalmed1 = mysqli_query($link, $med1);
      if (!$retvalmed1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
        $ds = $rowmed1['district'];
        $hc = $rowmed1['hc'];
      }
      ?>
      REPUBLIC OF RWANDA <br />
      <img src="img/header.JPG" /><br />
      MINISTRY OF HEALTH<br />
      <?php echo strtoupper($ds); ?> DISTRICT<br />
      <?php echo strtoupper($hc); ?> HC<br />
      <u>
        <h3>&nbsp;&nbsp;&nbsp;DETAILS OF THE <i><?php echo date('dS-m-Y', strtotime($p1)) ?></i> TO THE <i><?php echo date('dS-m-Y', strtotime($p2)) ?></i>&nbsp;&nbsp;&nbsp;</h3>
      </u>
      <tr bgcolor="#AAD5FF">
        <?php
        if (isset($_GET['p1']) && ($_GET['p2'])) {
          $p1 = $_GET['p1'];
          $p2 = $_GET['p2'];
          echo '<th colspan="4"><Du' . $p1 . 'Au' . $p2 . '</th>';
        }
        ?>
      </tr>
      <tr bgcolor="#CCCCCC"> </tr>
      <tr bgcolor="#CCCCCC">
        <td rowspan="2"><strong>
            <center>No</center>
          </strong></td>
        <td colspan="3" align="center"><strong>PAID</strong></td>
      </tr>
      <td><strong>Item </strong></td>
      <td><strong>
          <center>Qtty</center>
        </strong></td>
      <td><strong>
          <center>Total</center>
        </strong></td>
      <?php
      $i = 0;
      $firstprev = 0;
      $tot = 0;
      $t = 0;
      $ggtot = 0;
      $analy = "SELECT DISTINCT item,type  
      FROM orders o
      INNER JOIN receipts r ON o.order_id = r.order_id
      WHERE o.date BETWEEN '$p1' AND '$p2' ORDER BY item ASC";
      $retvalanaly = mysqli_query($link, $analy);
      if (!$retvalanaly) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
        $tot = 0;
        $gtot = 0;
        $item = $rowanaly['item'];
        $typ = $rowanaly['type'];
        $j = 0;
        $qtte2 = 0;
        $analy1 = "SELECT quantity,unityp,type  
        FROM orders o
        INNER JOIN receipts r ON o.order_id = r.order_id
        WHERE  o.item='$item' AND o.type='$typ' AND o.date BETWEEN '$p1' AND '$p2' AND active NOT IN(0,2)";
        $retvalanaly1 = mysqli_query($link, $analy1);
        if (!$retvalanaly1) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowanaly1 = mysqli_fetch_array($retvalanaly1, MYSQLI_ASSOC)) {
          $j++;
          $cli = $rowanaly1['patient_id'];
          $insu = $rowanaly1['insurance'];
          $type = $rowanaly1['type'];
          if ($insu == 'MUSA' && $type == 'ambulance') {
            $qtte = $rowanaly1['quantity'];
            $qtte2 += $qtte;
            $tot = ($rowanaly1['quantity'] * $rowanaly1['unityp']) / 10;
            $gtot += $tot;
          } else {
            $qtte = $rowanaly1['quantity'];
            $qtte2 += $qtte;
            $tot = $rowanaly1['quantity'] * $rowanaly1['unityp'];
            $gtot += $tot;
          }
        }
        $i++;
        if ($type == 'consommable') {
          $produc = "SELECT DISTINCT c.name_consommable 
          FROM orders o
          INNER JOIN receipts r ON o.order_id = r.order_id
          INNER JOIN consommables c ON o.item = c.id
          WHERE o.item='$item' AND o.type='$type' AND o.date BETWEEN '$p1' AND '$p2' AND r.active NOT IN(0,2) "; 
          $retv = mysqli_query($link, $produc);
          if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo '<tr><td><center>' . $i . '</center></td><td>' . $rw['name_consommable'] . '</td><td><center>' . $qtte2 . '</center></td><td><font color="#000000"><strong><center>' . $gtot . '</center></strong></font></td></tr>';
          }
        }

        if ($type == 'med') {
          $produc = "SELECT DISTINCT pr.description 
          FROM orders o
          INNER JOIN receipts r ON o.order_id = r.order_id
          INNER JOIN products pr ON r.item = pr.prod_id
          WHERE o.item='$item' AND o.type='$type' AND o.date BETWEEN '$p1' AND '$p2' AND r.active NOT IN(0,2) ";
          $retv = mysqli_query($link, $produc);
          if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo '<tr><td><center>' . $i . '</center></td><td>' . $rw['description'] . '</td><td><center>' . $qtte2 . '</center></td><td><font color="#000000"><strong><center>' . $gtot . '</center></strong></font></td></tr>';
          }
        }

        if ($type == 'Remboursement' && $item == 'Remboursement-dette') {
          $produc = "SELECT DISTINCT receipts.item FROM receipts WHERE receipts.type='Remboursement' AND receipts.item='$item' AND receipts.date BETWEEN '$p1' AND '$p2'  AND active NOT IN(0,2) ";
          $retv = mysqli_query($link, $produc);
          if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo '<tr><td><center>' . $i . '</center></td><td>' . $rw['item'] . '</td><td><center>' . $qtte2 . '</center></td><td><font color="#000000"><strong><center>' . $gtot . '</center></strong></font></td></tr>';
          }
        }

        if ($type == 'TM') {
          $produc = "SELECT item FROM orders o
          INNER JOIN receipts r ON o.order_id = r.order_id
          WHERE o.item='$item' AND o.type='$type' AND o.date BETWEEN '$p1' AND '$p2' AND r.active NOT IN(0,2) ";
          $retv = mysqli_query($link, $produc);
          if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo '<tr><td><center>' . $i . '</center></td><td>' . $rw['item'] . '</td><td><center>' . $qtte2 . '</center></td><td><font color="#000000"><strong><center>' . $gtot . '</center></strong></font></td></tr>';
          }
        }

        if ($type == 'TM' && $item == 'TM-MUSA') {
          $produc = "SELECT DISTINCT o.item FROM orders o
          INNER JOIN receipts r ON o.order_id = r.order_id
          WHERE o.item='$item' AND o.type='TM' AND o.date BETWEEN '$p1' AND '$p2' AND r.active NOT IN(0,2) "; 
          $retv = mysqli_query($link, $produc);
          if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo '<tr><td><center>' . $i . '</center></td><td>' . $rw['item'] . '</td><td><center>' . $qtte2 . '</center></td><td><font color="#000000"><strong><center>' . $gtot . '</center></strong></font></td></tr>';
          }
        }

        if ($type == 'TM' && strpos($item, 'TM') !== false && $item !== 'TM-MUSA') {
          $produc = "SELECT DISTINCT o.item FROM orders o
          INNER JOIN receipts r ON o.order_id = r.order_id
          WHERE o.item='$item' AND o.type='TM' AND o.date BETWEEN '$p1' AND '$p2' AND r.active NOT IN(0,2) ";
          $retv = mysqli_query($link, $produc);
          if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            echo '<tr><td><center>' . $i . '</center></td><td>' . $rw['item'] . '</td><td><center>' . $qtte2 . '</center></td><td><font color="#000000"><strong><center>' . $gtot . '</center></strong></font></td></tr>';
          }
        }

        if ($type == 'soins' || $type == 'ambulance' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
          $produc = "SELECT DISTINCT a.act FROM orders o
          INNER JOIN receipts r ON o.order_id = r.order_id
          INNER JOIN acts a ON o.item = a.act_id
          WHERE o.item='$item' AND o.type='$type' AND o.date BETWEEN '$p1' AND '$p2' AND r.active NOT IN(0,2) ";
          $retv = mysqli_query($link, $produc);
          if (!$retv) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
            if ($item == 10 || $item == 11 || $item == 12 || $item == 113 || $item == 114 || $item == 115 || $item == 110 || $item == 111 || $item == 112 || $item == 127 || $item == 125 || $item == 124 || $item == 126 || $item == 133 || $item == 130 || $item == 131 || $item == 132) {
            } else {
              echo '<tr><td><center>' . $i . '</center></td><td>' . $rw['act'] . '</td><td><center>' . $qtte2 . '</center></td><td><font color="#000000"><strong><center>' . $gtot . '</center></strong></font></td></tr>';
            }
          }
        }
        $ggtot += $gtot;
        echo '</tr>';
      }
      echo '<tr bgcolor="#CCCCCC">
    <th colspan="2">TOTAL</th>   
    <td bgcolor="ccccc"><strong></strong></td>
	<td bgcolor="ccccc"><strong><center>' . $ggtot . '</center></strong></td>
  </tr>';
      $paid = $ggtot;
      ?>
    </table>
    <h3>Nom, prenom et Signature du caissiere</h3>
    ............................................................<br />
    ............................................................
    <h3>Nom, prenom et Signature du Comptable</h3>
    ............................................................<br />
    ............................................................
    <h3>Nom, prenom et Signature du Directeur</h3>
    ............................................................<br />
    ............................................................
  </div>
  <br />
  </div>
  </div>
</body>

</html>