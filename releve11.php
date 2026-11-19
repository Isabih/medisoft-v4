<?php
// Assuming database connection in $link and session started
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt Document</title>
</head>
<body>
<?php
$date = $_GET['date'] ?? date('Y-m-d');
$med1 = "SELECT * FROM address";
$retvalmed1 = mysqli_query($link, $med1);
while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
    $ds = $rowmed1['district'];
    $hc = $rowmed1['hc'];
}

echo "REPUBLIC OF RWANDA<br />";
echo '<img src="img/header.JPG" /><br />';
echo "MINISTRY OF HEALTH<br />";
echo strtoupper($ds) . " DISTRICT<br />";
echo strtoupper($hc) . " HC<br />";
echo "<h2> RELEVE DE CAISSE DU $date</h2>";

echo '<table style="font-size:13px; border-collapse: collapse;" border="1" cellspacing="0" cellpadding="0">';
echo '<tr bgcolor="#CCCCCC">
    <td><strong>No</strong></td>
    <td><strong>CLIENT CODE</strong></td>
    <td><strong>RECEIPT ID</strong></td>
    <td><strong>ITEMS</strong></td>
    <td><strong>TOTAL</strong></td>
</tr>';

$i = 0;
$gtot = 0;

$products = "SELECT DISTINCT r.receipt_id, r.client_id, r.order_id, i.insurance 
FROM receipts r
JOIN orders o ON r.order_id = o.order_id
JOIN patients p ON r.client_id = p.patient_id
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id
WHERE r.receipt_date='$date' AND r.active NOT IN(0,2) AND (
    (p.insurance_id =62 AND o.insured = 1 OR o.insured = 0) OR
    (p.insurance_id !=62 AND o.insured = 0 AND o.type = 'TM')
)
";
$retval = mysqli_query($link, $products);
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $i++;
    $client_id = $row['client_id'];
    $receipt_id = $row['receipt_id'];
    $order_id = $row['order_id'];
    $insurance = $row['insurance'];
    $tot = 0;

    echo "<tr>
        <td>$i</td>
        <td>$client_id</td>
        <td>$receipt_id</td>
        <td>";

    $items_query = "SELECT o.item, o.type, o.unityp, o.quantity, o.insured
                    FROM orders o
                    WHERE o.order_id = $order_id";
    $items = mysqli_query($link, $items_query);
    while ($item_row = mysqli_fetch_array($items, MYSQLI_ASSOC)) {
        $item = $item_row['item'];
        $type = $item_row['type'];
        $unityp = $item_row['unityp'];
        $qty = $item_row['quantity'];
        $insured = $item_row['insured'];

        // Apply filtering logic
        if ($insurance === 'PRIVE') {
            if ($type !== 'TM' && $insured != 0) continue;
        } else {
            if ($insured != 0) continue;
        }

        $amount = $qty * $unityp;
        $label = '';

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

        echo "$label ($qty x $unityp = $amount)<br>";
        $tot += $amount;
    }

    $gtot += $tot;
    echo "</td><td>$tot</td></tr>";
}

function dette($date1) {
    include(__DIR__ . '/link1.php');
    $total_dettes = 0;
    $query = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE date = '$date1'";
    $res = mysqli_query($con, $query);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $total_dettes = $row['total_dette'];
    }
    $_SESSION['tdette'] = $total_dettes;
    return $total_dettes;
}

$dettes = dette($date);
echo "<tr><td colspan='4'>Total en Caisse</td><td>$gtot</td></tr>";
echo "<tr><td colspan='4'>Dette</td><td>$dettes</td></tr>";
echo "<tr><td colspan='4'><strong>Total</strong></td><td><strong>" . ($gtot + $dettes) . " FRW</strong></td></tr>";
echo "</table>";
?>
<h3>Nom, prenom et Signature du caissiere</h3>
............................................................<br />
<h3>Nom, prenom et Signature du Comptable</h3>
............................................................<br />
<h3>Nom, prenom et Signature du Titulaire</h3>
............................................................<br />
</body>
</html>
