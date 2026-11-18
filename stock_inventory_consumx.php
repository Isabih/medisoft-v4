<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <title>consommation</title>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #E60000;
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

    tr:hover {
      border: 1px solid #F00;
    }
  </style>
</head>

<body>
  <?php
  include(__DIR__ . '/link.php');
  ?>

  <div style="width:100%;height:100%;border:1px solid #09F;overflow:auto;background-color:#FFF;">
    <?php
    echo '<form action="inv_print_consum.php" method="post" target="_blank">';
    echo '<input type="hidden"  name="req_code" value="7">';
    echo '<button class="button" ><span>Remise et reprise Distribution</span></button></form>';
    ?>
    <div style="width:100%;height:100%;border:1px solid #FFF;overflow:auto;background-color:#FFF;">
      <table width="99.9%" border="0" style="font-size:14px; border:1 solid #CCC; border-collapse: collapse;" cellspacing="0" cellpadding="0">
        <tr bgcolor="#AAD5FF">
          <th colspan="5">
            <center>DISTRIBUTION</center>
          </th>
        </tr>
        <tr bgcolor="#CCCCCC">
          <th width="10">No</th>
          <th width="300">DESIGNATION</th>
          <th>UNIT PRICE</th>
          <th>STOCK QUANTITY</th>
          <th>VALUE IN RWF</th>
        </tr>
        <?php
        $i = 0;
        $total = 0;
        $med1 = "SELECT * FROM consommables WHERE type='medical' ORDER BY name_consommable";
        $retvalmed1 = mysqli_query($link, $med1);
        if (! $retvalmed1) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
          $i++;
          if ($i % 2 == 0)
            echo '<tr bgcolor="#D9FFD9">';
          else
            echo '<tr>';
          echo '<td><center>' . $i . '</center></td>';
          echo '<td>' . $rowmed1['name_consommable'] . '</td>';
          echo '<td><center>' . $rowmed1['unit_price'] . '</center></td>';
          $value = $rowmed1['unit_price'] * $rowmed1['qtty'];
          echo '<td><center>' . $rowmed1['qtty'] . '</center></td>';
          echo '<td><center>' . $value . '</center></td>';
          $total += $value;
          echo '</tr>';
        }
        echo '<tr bgcolor="#CCCCCC">
    <th>TOTAL</th>
    <th></th>
    <th></th>
    <th></th>
    <th><center>' . $total . '</center></th>   
  </tr>';
        echo '</table><br>';
        ?>
    </div>
    <!-----------------STOCK------------------->
    <?php
    echo '<form action="inv_print_stock_consum.php" method="post" target="_blank">';
    echo '<input type="hidden"  name="req_code" value="7">';
    echo '<button class="button"><span>Remise et reprise Stock</span></button></form>';
    ?>
    <div style="width:100%;height:100%;border:1px solid #FFF;overflow:auto;background-color:#FFF;">
      <table width="99.9%" border="0" style="font-size:14px; border:1 solid #CCC; border-collapse: collapse;" cellspacing="0" cellpadding="0">
        <tr bgcolor="#AAD5FF">
          <th colspan="5">
            <center>STOCK</center>
          </th>
        </tr>
        <tr bgcolor="#CCCCCC">
          <th width="10">No</th>
          <th width="300">DESIGNATION</th>
          <th>UNIT PRICE</th>
          <th>STOCK QUANTITY</th>
          <th>VALUE IN RWF</th>
        </tr>
        <?php
        $i = 0;
        $totalx = 0;
        $med1 = "SELECT * FROM consommables WHERE type='medical' ORDER BY name_consommable";
        $retvalmed1 = mysqli_query($link, $med1);
        if (! $retvalmed1) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
          $proid = $rowmed1['id'];
          $i++;
          if ($i % 2 == 0)
            echo '<tr bgcolor="#D9FFD9">';
          else
            echo '<tr>';
          echo '<td><center>' . $i . '</center></td>';
          echo '<td>' . $rowmed1['name_consommable'] . '</td>';
          echo '<td><center>' . $rowmed1['unit_price'] . '</center></td>';
          ///////////////
          $qry = "SELECT * FROM stock_consum WHERE consum_id=$proid ORDER BY stock_id DESC LIMIT 1";
          $qry_run = mysqli_query($link, $qry);
          if (!$qry_run) {
            die("Could not Select data: " . mysqli_error($link));
          }
          if (mysqli_num_rows($qry_run) > 0) {
            while ($row = mysqli_fetch_assoc($qry_run)) {
              $bala = $row['balance'];
              $valuex = $rowmed1['unit_price'] * $bala;
              echo '<td><center>' . $bala . '</center></td>';
              echo '<td><center>' . $valuex . '</center></td>';
              $totalx += $valuex;
            }
          } else {
            ///////////////   
            //   $valuex=$rowmed1['unit_price']*$rowmed1['qtty'];
            echo '<td><center>0</center></td>';
            echo '<td><center>0</center></td>';
            //   $totalx+=$valuex;
            echo '</tr>';
          }
        }
        echo '<tr bgcolor="#CCCCCC">
    <th>TOTAL</th>
    <th></th>
    <th></th>
    <th></th>
    <th><center>' . $totalx . '</center></th>   
  </tr>';
        $z = $total + $totalx;
        echo '</table>';
        echo '<br><b><i>GRAND TOTAL (STOCK + DISTRIBUTION) = ' . number_format($z, 0, ",", ".") . ' RWF</i></b>';
        ?>
    </div>
    <br />
  </div>
  </div>
</body>

</html>