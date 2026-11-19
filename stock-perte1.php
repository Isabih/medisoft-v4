<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #C40000;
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
</head>

<body>
  <?php
  session_start();
  include(__DIR__ . '/link.php');
  if (isset($_POST['perte_id'])) {
    $perte_id = $_POST['perte_id'];
    $prod_id = $_POST['prod_id'];
    $qttyp = $_POST['qtty'];
    mysqli_query($link, "UPDATE products SET qtty=qtty+$qttyp WHERE prod_id =$prod_id"); //update the distribution qtty
    mysqli_query($link, "DELETE FROM perte WHERE id_perte =$perte_id "); //update the distribution qtty
  }
  ?>
  <table style="font-size:13px; border-collapse: collapse;" width="0" border="0" cellspacing="0" cellpadding="0">
    <tr bgcolor="">
      <td colspan="7"></td>
    </tr>
    <tr bgcolor="#CCCCCC">
      <td><b>No</b></td>
      <td><b>DESIGNATION</b></td>
      <td><b>DATE</b></td>
      <td><b>COMMENTS</b></td>
      <td colspan=""><strong>QTY</strong></td>
      <td colspan=""><strong>UNIT PRICE</strong></td>
      <td colspan=""><strong>VALUE IN RWF</strong></td>
      <td colspan=""></td>
    </tr>
    <?php
    $i = 0;
    $total = 0;
    //find the month
    $med = "SELECT products.prod_id,products.description, products.unit_price,stock.batchno, stock.observation, stock.date, stock.stock_id, stock.issued  FROM stock, products WHERE stock.prod_id=products.prod_id AND stock.from_to='Loss' ORDER BY stock.date DESC";
    $retvalmed = mysqli_query($link, $med);
    if (! $retvalmed) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
      $i++;
      if ($i % 2 == 0)
        echo '<tr bgcolor="#D9FFD9">';
      else
        echo '<tr>';
      echo '<form  action="perte1.php" method="post">';
      echo '<td width="35">' . $i . '</td>';
      echo '<td width="200">' . $rowmed['description'] . '</td>';
      echo '<td width="70">' . $rowmed['date'] . '</td>';
      echo '<td width="300">' . $rowmed['observation'] . '</td>';
      echo '<td width="70" bgcolor="">' . $rowmed['issued'] . '</td>';
      echo '<td width="70" bgcolor="">' . $rowmed['unit_price'] . '</td>';
      echo '<td width="70" bgcolor="">' . $rowmed['unit_price'] * $rowmed['issued'] . '</td>';
      echo '<input type="hidden" name="perte_id" value="' . $rowmed['stock_id'] . '">';
      echo '<input type="hidden" name="prod_id" value="' . $rowmed['prod_id'] . '">';
      echo '<input type="hidden" name="qtty" value="' . $rowmed['issued'] . '">';
      //echo '<td><button class="button" ><span>x</span></button></td>';
      echo '</form>';
      echo '</tr>';
      $value = $rowmed['unit_price'] * $rowmed['issued'];
      $total += $value;
    }
    ?>
    <tr bgcolor="#CCCCCC">
      <td><b>TOTAL</b></td>
      <td></td>
      <td></td>
      <td></td>
      <td colspan=""></td>
      <td colspan=""></td>
      <td colspan=""><strong><?php echo $total ?></strong></td>
      <td colspan=""></td>
  </table>
</body>

</html>