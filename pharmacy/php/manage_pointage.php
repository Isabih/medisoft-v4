<?php
if (isset($_GET['id'])) {
  $id = $_GET['id'];
  $date = $_GET['date'];
  $insu = $_GET['insu'];
}

if (isset($_POST['wid'], $_POST['date'])) {
  $id = $_POST['wid'];
  $date = $_POST['date'];
  $new = $_POST['quantity'];
  $order = $_POST['order_id'];
  $prod = $_POST['item'];
  $type = $_POST['type'];
  $products = "SELECT quantity FROM orders WHERE client_id=$id AND item = '$prod' AND date='$date' AND order_id=$order";
  $retval = mysqli_query($link, $products);
  if (!$retval) {
    die('Could not get data1: ' . mysqli_error($link));
  }
  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $prev_order = $row['quantity'];
  }
  if ($type == 'cons') {
    $med = "SELECT qtty  FROM consommables WHERE id='$prod'";
  } else {
    $med = "SELECT qtty  FROM products WHERE prod_id='$prod'";
  }
  $retvalmed = mysqli_query($link, $med);
  if (!$retvalmed) {
    die('Could not get data2: ' . mysqli_error($link));
  }
  while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
    $prev_stock = $rowmed['qtty'];
  }

  if ($prev_order >= $new) {
    mysqli_query($link, "UPDATE orders SET quantity ='$new'  WHERE client_id ='$id' AND order_id='$order'"); //update the stock qtty
    $newqt = $prev_order - $new;
    $newq = $prev_stock + $newqt; //new qtty
    if ($type == 'cons') {
      mysqli_query($link, "UPDATE consommables SET qtty ='$newq'  WHERE id ='$prod'"); //update the stock qtty
    } else {
      mysqli_query($link, "UPDATE products SET qtty ='$newq'  WHERE prod_id ='$prod'"); //update the stock qtty
    }
  }
}

if (isset($_POST['client'])) {
  $code = $_POST['client'];
  $defper = "SELECT * FROM patients WHERE insurance_code='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
  $retvalper = mysqli_query($link, $defper);
  if (!$retvalper) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
    $id = $defrowper['patient_id'];
  }
}

if (isset($_POST['code'], $_POST['date'], $_POST['pharmacy'])) {
  $id = $_POST['code'];
  $date = $_POST['date'];
  $phramacy = $_POST['pharmacy'];
  mysqli_query($link, "UPDATE orders SET done ='$phramacy'  WHERE client_id ='$id' AND date='$date' AND type='med'"); //update the stock 

  mysqli_query($link, "UPDATE orders SET done ='$phramacy'  WHERE client_id ='$id' AND date='$date' AND type='consommable'"); //update the stock qtty
}

function medicaments($link, $id, $date, $insu)
{
  if (isset($id, $date) && (!empty($date))) {
    $i = 0;
    $code = $id;
    $date = $date;
    $products = "SELECT * FROM orders,products WHERE orders.item=products.prod_id AND orders.done=0 AND orders.quantity > 0 AND orders.date='$date' AND orders.client_id='$code' AND orders.type='med' AND orders.deleted=0";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data3: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $i++;
      $prid = $row['description'];
      echo '<div class="mt-1" style=" border-bottom:1px solid #000; overflow-y: auto;">';
      echo '<table width="100%" border="0">
      <tr>
      <form  action="pointage.php?id=' . $row['client_id'] . '&date=' . $date . '&insu=' . $insu . '" method="POST">
      <td width="70%">' . $i . '-<input type="hidden" style="height:10px;" class="form-control" value="' . $row['item'] . '" name="item" placeholder="qtty">
      ' . $row['description'] . '<b>(<font color="red"> ' . $row['quantity'] . '</font>)</b>';
      echo '</label>';
      $pos = "SELECT posologie FROM posologies WHERE item='$prid' AND client_id='$code' AND date='$date'";
      $retval1 = mysqli_query($link, $pos);
      if (!$retval1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
        $posol = $rowp['posologie'];
        echo '<b> (<font color="blue"> ' . $posol . '</font>)</b></td>';
      }
      echo '<td><input type="text" class="form-control" value="" id="quantity" name=" quantity" placeholder="qtty" style="width:80%; height:30px; margin-top:2px; margin-bottom:2px; display: inline; border: 1px solid #4CAF50;" required="required">
      <input type="hidden" class="form-control" value="' . $row['client_id'] . '" name="wid" placeholder="qtty">
      <input type="hidden" class="form-control" value="' . $date . '" name="date" placeholder="qtty">
      <input type="hidden" class="form-control" value="' . $row['order_id'] . '" name="order_id" placeholder="qtty">
      <input type="hidden" class="form-control" value="med" name="type" placeholder="qtty">
      </td><td width="5%"><input class="btn-primary" type="submit" value="+" /><br /></td>
      </form></tr></table></div>';
    }
  }
}

function consommables($link, $id, $date, $insu)
{
  if (isset($id, $date) && (!empty($date))) {
    $i = 0;
    $code = $id;
    $date = $date;

    $products = "SELECT * FROM orders,consommables WHERE orders.item=consommables.id AND orders.done=0 AND orders.quantity > 0 AND orders.date='$date' AND orders.client_id='$code' AND orders.type='consommable' AND orders.deleted = 0 AND orders.item NOT IN (288) ";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data3: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $i++;
      $prid = $row['name_consommable'];
      //  echo '<div style=" border-bottom:2px solid #000;">';
      echo '<div class="mt-1" style=" border-bottom:1px solid #000;overflow-y: auto;">';

      echo '<table width="100%" border="0"><tr>';

      echo '<form  action="pointage.php?id=' . $row['client_id'] . '&date=' . $date . '" method="POST">
      <td width="70%"> 
      ' . $i . '-<input type="hidden" style="height:10px;" class="form-control" value="' . $row['item'] . '" name="item" placeholder="qtty">' . $row['name_consommable'] . '<b>(<font color="red"> ' . $row['quantity'] . '</font>)</b>';
      echo '</label>';
      echo '<td><input type="text" class="form-control" value="" id="quantity" name=" quantity" placeholder="qtty" style="width:60%;  height:30px; margin-top:2px; margin-bottom:2px; display: inline; border: 1px solid #4CAF50;" required="required">
      <input type="hidden" class="form-control" value="' . $row['client_id'] . '" name="wid" placeholder="qtty">
      <input type="hidden" class="form-control" value="' . $date . '" name="date" placeholder="qtty">
      <input type="hidden" class="form-control" value="' . $row['order_id'] . '" name="order_id" placeholder="qtty">
      <input type="hidden" class="form-control" value="cons" name="type" placeholder="qtty">
      </td><td width="5%"><input class="btn-primary" type="submit" value="+" /><br /></td>
      </form></tr></table></div>';
    }
  }
}