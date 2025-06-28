<?php
session_start();
include('db_connect.php');

$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$link) {
    die("Connection failed: " . mysqli_connect_error());
}

$date = $_GET['date'] ?? date('Y-m-d');

// Header info
$med1 = "SELECT * FROM address";
$retvalmed1 = mysqli_query($link, $med1);
if (!$retvalmed1) {
    die('Could not get data: ' . mysqli_error($link));
}
while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
    $ds = $rowmed1['district'];
    $hc = $rowmed1['hc'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>Receipt Document</title>
</head>
<body>
REPUBLIC OF RWANDA<br />
<img src="img/header.JPG" /><br />
MINISTRY OF HEALTH<br />
<?= strtoupper($ds); ?> DISTRICT<br />
<?= strtoupper($hc); ?> HC<br />
<h2>RELEVE DE CAISSE DU <?= $date ?></h2>

<table border="1" cellpadding="5" cellspacing="0" style="font-size:13px; border-collapse: collapse;">
<tr bgcolor="#CCCCCC">
    <th>No</th>
    <th>CLIENT CODE</th>
    <th>RECEIPT ID</th>
    <th>ITEMS</th>
    <th>TOTAL</th>
</tr>

<?php
$i = 0;
$gtot = 0;

$products = "
SELECT DISTINCT r.receipt_id, r.client_id, r.order_id, ip.insu_id, ins.insurance
FROM receipts r
JOIN orders o ON r.order_id = o.order_id
JOIN patients p ON o.client_id = p.patient_id
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances ins ON ip.insu_id = ins.id
WHERE r.receipt_date = '$date'
  AND r.active NOT IN (0, 2)
";

$retval = mysqli_query($link, $products);
if (!$retval) {
    die('Could not get data: ' . mysqli_error($link));
}

while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $i++;
    $receipt_id = $row['receipt_id'];
    $client_id = $row['client_id'];
    $order_id = $row['order_id'];
    $insurance = $row['insurance'];

    echo "<tr>
        <td>$i</td>
        <td>$client_id</td>
        <td>$receipt_id</td>
        <td>";

    $tot = 0;

    $items_query = "
        SELECT o.item, o.type, o.unityp, o.quantity, o.insured
        FROM orders o
        WHERE o.order_id = $order_id
    ";

    $items = mysqli_query($link, $items_query);
    if (!$items) {
        die('Query failed: ' . mysqli_error($link));
    }

    while ($item_row = mysqli_fetch_array($items, MYSQLI_ASSOC)) {
        $item = $item_row['item'];
        $type = $item_row['type'];
        $unityp = $item_row['unityp'];
        $qty = $item_row['quantity'];
        $insured = $item_row['insured'];

        // Apply insurance logic
        if ($insurance === 'PRIVE' && $insured != 1) continue;
        if ($insurance !== 'PRIVE' && ($insured != 0 || $type != 'TM')) continue;

        $label = '';
        $amount = $qty * $unityp;

        if ($type === 'med') {
            $res = mysqli_query($link, "SELECT description FROM products WHERE prod_id = '$item' LIMIT 1");
            if ($res && $row2 = mysqli_fetch_assoc($res)) {
                $label = $row2['description'];
            }
        } elseif ($type === 'consommable') {
            $res = mysqli_query($link, "SELECT name_consommable FROM consommables WHERE id = '$item' LIMIT 1");
            if ($res && $row2 = mysqli_fetch_assoc($res)) {
                $label = $row2['name_consommable'];
            }
        } elseif ($type === 'TM') {
            $res = mysqli_query($link, "SELECT act FROM acts WHERE act_id = '$item' LIMIT 1");
            if ($res && $row2 = mysqli_fetch_assoc($res)) {
                $label = 'TM - ' . $row2['act'];
            } else {
                $label = $item;
            }
        } else {
            $res = mysqli_query($link, "SELECT act FROM acts WHERE act_id = '$item' LIMIT 1");
            if ($res && $row2 = mysqli_fetch_assoc($res)) {
                $label = $row2['act'];
            }
        }

        echo "$label ($qty x $unityp = " . ($qty * $unityp) . ")<br>";
        $tot += $amount;
    }

    echo "</td><td>$tot</td></tr>";
    $gtot += $tot;
}
?>

<tr>
    <td colspan="4" align="right"><strong>Total en Caisse</strong></td>
    <td><strong><?= number_format($gtot) ?> FRW</strong></td>
</tr>

<tr>
    <td colspan="4" align="right">Dette</td>
    <td><strong>
    <?php
    function dette($date1) {
        include(__DIR__ . '/link1.php');
        $products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE date ='$date1'";
        $retval = mysqli_query($con, $products);
        if (!$retval) {
            die('Could not get data: ' . mysqli_error($con));
        }
        $total_dettes = 0;
        if ($row = mysqli_fetch_assoc($retval)) {
            $total_dettes = $row['total_dette'];
        }
        $_SESSION['tdette'] = $total_dettes;
        return $total_dettes;
    }

    $tdette = dette($date);
    echo number_format($tdette);
    ?>
    FRW</strong></td>
</tr>

<tr>
    <td colspan="4" align="right"><strong>Total</strong></td>
    <td><strong><?= number_format($gtot + $tdette) ?> FRW</strong></td>
</tr>

</table>

<h3>Nom, prénom et Signature du caissier</h3>
............................................................<br />
............................................................<br />

<h3>Nom, prénom et Signature du Comptable</h3>
............................................................<br />
............................................................<br />

<h3>Nom, prénom et Signature du Titulaire</h3>
............................................................<br />
............................................................<br />

</body>
</html>
