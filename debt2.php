<!DOCTYPE html
  PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::DETTES</title>

  <?php

  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }

  ?>
</head>

<body>
  <div
    style=" width:920PX; box-shadow: 0px 0px 5px 0px #000; border: 1px solid #09F; overflow:auto; position:absolute; background-color:#FFF; left: 4px; top: 35px;">
    <?php
    // include(__DIR__ . '/link.php');

    if (isset($_POST['pay'])) {
    include(__DIR__ . '/link.php');

    // 1. Collect and sanitize inputs
    $dette_id   = (int) $_POST['dette_id'];
    $reste      = (float) $_POST['reste'];
    $paid       = (float) $_POST['paid'];
    $receipt_id = (int) $_POST['receipt_id'];
    $client_id  = (int) $_POST['client_id'];
    $cname      = mysqli_real_escape_string($link, $_POST['cname']);
    $pay_amount = (float) $_POST['pay'];

    $date = date('Y-m-d');
    $username = $_SESSION['name'];
    $period = date('F-Y'); // Same format as every other orders writer (Month-YYYY)

    $new_reste = $reste - $pay_amount;
    $new_paid  = $paid + $pay_amount;

    // 2. Update dettes2
    $update_dette = mysqli_query($link, "
        UPDATE dettes2 
        SET reste = $new_reste, paid = $new_paid 
        WHERE dette_id = $dette_id
    ");

    if (!$update_dette) {
        die('Failed to update dettes2: ' . mysqli_error($link));
    }

    // 3. Deduct from existing orders (debts)
    // $remaining = $pay_amount;

    // $orders_q = mysqli_query($link, "
    //     SELECT order_id, unityp 
    //     FROM orders 
    //     WHERE client_id = '$client_id' AND type = 'debts' AND unityp > 0 AND deleted = 0 
    //     ORDER BY order_id ASC
    // ");

    // if (!$orders_q) {
    //     die('Error fetching debt orders: ' . mysqli_error($link));
    // }

    // while ($row = mysqli_fetch_assoc($orders_q)) {
    //     $order_id = (int) $row['order_id'];
    //     $unityp = (float) $row['unityp'];

    //     if ($remaining <= 0) break;

    //     if ($remaining >= $unityp) {
    //         $remaining -= $unityp;
    //         $new_unityp = 0;
    //     } else {
    //         $new_unityp = $unityp - $remaining;
    //         $remaining = 0;
    //     }

    //     $update_order = mysqli_query($link, "
    //         UPDATE orders SET unityp = $new_unityp 
    //         WHERE order_id = $order_id
    //     ");

    //     if (!$update_order) {
    //         die("Error updating order #$order_id: " . mysqli_error($link));
    //     }
    // }

    // 4. Insert new "Remboursement" order
    $insert_order = mysqli_query($link, "
        INSERT INTO orders (
            client_id, item, type, unityp, quantity, period, date, insured, user
        ) VALUES (
            '$client_id', 'remboursement-dette', 'Remboursement', $pay_amount, 1, '$period', '$date', 0, '$username'
        )
    ");

    if (!$insert_order) {
        die('Failed to insert Remboursement order: ' . mysqli_error($link));
    }

    $new_order_id = mysqli_insert_id($link);

    // 5. Insert into receipts
    $insert_receipt = mysqli_query($link, "
        INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date, active)
        VALUES ($receipt_id, $client_id, $new_order_id, '$date', 1)
    ");

    if (!$insert_receipt) {
        die('Failed to insert receipt: ' . mysqli_error($link));
    }

    echo "<script>alert('Remboursement of $pay_amount FRW registered successfully for $cname');</script>";
}

      if (isset($_POST['mid'])) {
        $mid = $_POST['mid'];
        mysqli_query($link, "DELETE FROM products WHERE prod_id='$mid'");
      }

      if (isset($_POST['item']) && ($_POST['unityp'])) {

        $item = $_POST['item'];
        $assure = $_POST['insured'];
        $type = $_POST['type'];
        $unityp = $_POST['unityp'];
        $date = date('Y-m-d');

        mysqli_query($link, "INSERT INTO products (description, type, unit_price, date, insured) 
                                VALUES ('$item', '$type', '$unityp', '$date', '$assure')");
      }
      ?>

      <table style="font-size:13px; border-collapse: collapse;" widtd="0" border="1" bordercolor="#999999"
        cellspacing="0" cellpadding="0">
        <tr bgcolor="#AAD5FF">
          <th colspan="15">INFORMATION</th>
        </tr>
        <tr bgcolor="#CCCCCC">
          <td><b>No</b></td>
          <td><b>CODE</b></td>
          <td><b>NOMS</b></td>
          <td><b>NO. D'IDENTITE</td>
          <td colspan=""><b>TELEPHONE</b></td>
          <td colspan=""><b>DISTRICT</b></td>
          <td colspan=""><b>SECTEUR</b></td>
          <td colspan=""><b>CELLULE</b></td>
          <td colspan=""><b>VILLAGE</b></td>
          <td colspan=""><b>MONTANT FACTURE</b></td>
          <td colspan=""><b>MONTANT PAYE</b></td>
          <td colspan=""><b>MONTANT EN DETTE</b></td>
          <td colspan=""><b>DATE DE PAYEMENT</b></td>
          <td colspan="2"><b>MONTANT REMBOURSE</b></td>

        </tr>

        <?php
        $i = 0;

        //find the month
        $tot = 0;
        $med = "SELECT dettes2.*, patients.*, dettes2.client_id AS client_id
        FROM dettes2 
        JOIN patients ON patients.patient_id = dettes2.client_id 
        WHERE reste > 0
        ORDER BY dettes2.date DESC";
        $retvalmed = mysqli_query($link, $med);
        if (!$retvalmed) {
          die('Could not get data: ' . mysqli_error($link));
        }


        while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
          $d = date('Y-m-d');
          $i++;

          if ($i % 2 == 0)
            echo '<tr height="15" bgcolor="#D8D8D8">';
          else
            echo '<tr>';
          echo '<form  action="debt2.php" method="post">';
          echo '<td width="35">' . $i . '</td>';
          echo '<td >' . $rowmed['client_id'] . '</td>';
          echo '<td >' . $rowmed['beneficiary'] . '</td>';
          echo '<td >' . $rowmed['nid'] . '</td>';
          echo '<td>' . $rowmed['tel'] . '</td>';
          echo '<td>' . $rowmed['district'] . '</td>';
          echo '<td>' . $rowmed['sector'] . '</td>';
          echo '<td>' . $rowmed['cell'] . '</td>';
          echo '<td>' . $rowmed['village'] . '</td>';
          echo '<td>' . $rowmed['total'] . '</td>';
          echo '<td>' . $rowmed['paid'] . '</td>';
          echo '<td style="background-color:red;">' . $rowmed['reste'] . '</td>';
          echo '<td>' . $rowmed['pdate'] . '</td>';
          echo '<td><input type="text" size="10" name="pay" required ></td>';
          echo '<input type="hidden" name="dette_id" value="' . $rowmed['dette_id'] . '">';
          echo '<input type="hidden" name="receipt_id" value="' . $rowmed['receipt_id'] . '">';
          echo '<input type="hidden" name="client_id" value="' . $rowmed['client_id'] . '">';
          echo '<input type="hidden" name="cname" value="' . $rowmed['beneficiary'] . '">';
          echo '<input type="hidden" name="reste" value="' . $rowmed['reste'] . '">';
          echo '<input type="hidden" name="paid" value="' . $rowmed['paid'] . '">';
          echo '<td><input type="submit" value="" style="background-image:url(img/upd.jpg); background-repeat:no-repeat;" /></td>';

          echo '</form>';
          echo '<td>
					 </td>';

          echo '</tr>';
        }
        ?>
      </table>
      <br />
  </div>
  <br />
  </div>
  </div>
  </div>

</body>

</html>