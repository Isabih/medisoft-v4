<?php

include __DIR__ . '/db.php';

function getPeriods()
{
    global $link;

    if (!$link) {
        die('Database connection not established.');
    }

    $query = "SELECT DISTINCT period FROM orders ORDER BY period DESC";

    $stmt = $link->query($query);

    if (!$stmt) {
        die('Query failed: ' . $link->error);
    }

    $periods = [];
    while ($row = $stmt->fetch_assoc()) {  // Use fetch_assoc() for MySQLi
        $periods[] = $row['period'];
    }

    return $periods;
}

function getItemsAndDescriptions($period)
{
    global $link;
    $query = "SELECT DISTINCT item, description FROM orders JOIN products ON orders.item = products.prod_id 
              WHERE orders.period = ? AND orders.type = 'med' 
              ORDER BY description";

    $stmt = $link->prepare($query);

    $stmt->bind_param("s", $period);  // "s" stands for string

    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}


function getQuantities($item, $date, $description)
{
    global $link;
    $query = "SELECT SUM(orders.quantity) AS sum,orders.unityp, products.prod_id FROM orders 
              JOIN products ON orders.item = products.prod_id WHERE orders.type = 'med' 
              AND orders.item = ? AND orders.date = ? AND products.description = ? 
              GROUP BY orders.item, orders.date, products.description, orders.unityp";

    $stmt = $link->prepare($query);

    $stmt->bind_param("sss", $item, $date, $description); // "sss" means all parameters are strings

    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}



function getTotalQuantity($item, $period)
{
    global $link;
    $query = "SELECT SUM(orders.quantity) AS tot 
              FROM orders 
              JOIN products ON orders.item = products.prod_id 
              WHERE orders.period = ? 
              AND orders.type = 'med' 
              AND orders.item = ?";

    $stmt = $link->prepare($query);

    $stmt->bind_param("ss", $period, $item); // "ss" means both parameters are strings

    $stmt->execute();

    return $stmt->get_result()->fetch_object();
}


function generateForm()
{
    global $link;
    return '
    <form action="inv_print.php" method="post" target="_blank">
        <input type="hidden" name="req_code" value="7">
        <button class="btn btn-dark m-2"><span>Rémise et reprise</span></button>
    </form>';
}


function getProducts($link)
{
    global $link;
    $query = "SELECT * FROM products ORDER BY description";
    $stmt = $link->prepare($query);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}



// Function to display product table
function displayProductTable($products)
{
    global $link;
    $i = 0;
    $total = 0;
?>
<div class="m-2" style="width:99.9%; height:650px;border: 1px solid #09F; overflow:auto;background-color:#FFF;">
    <table width="100%" border="0" style="font-size:17px; border:1 solid #CCC; border-collapse: collapse;"
        cellspacing="0" cellpadding="0">
        <tr bgcolor="#AAD5FF"></tr>
        <tr bgcolor="#CCCCCC">
            <th width="10">No</th>
            <th width="600">DESIGNATION</th>
            <th style="text-align:right;padding-right:30px;">UNIT PRICE</th>
            <th style="text-align:right;padding-right:30px;">STOCK QUANTITY</th>
            <th style="text-align:right;padding-right:30px;">VALUE IN RWF</th>
        </tr>
        <?php
        foreach ($products as $row) {
            $i++;
            $bgColor = ($i % 2 == 0) ? '#D9FFD9' : '#FFF';
            $value = $row['unit_price'] * $row['qtty'];
            $total += $value;
            echo '<tr bgcolor="' . $bgColor . '">';
            echo '<td><center>' . $i . '</center></td>';
            echo '<td>' . htmlspecialchars($row['description']) . '</td>';
            echo '<td style="text-align:right;padding-right:30px;">' . number_format($row['unit_price'], 2, ',', '.') . '</td>';
            echo '<td style="text-align:right;padding-right:30px;">' . number_format($row['qtty'], 0, ',', '.') . '</td>';
            echo '<td style="text-align:right;padding-right:30px;">' . number_format($value, 0, ',', '.') . '</td>';
            echo '</tr>';
        }

        echo '<tr bgcolor="#CCCCCC">';
        echo '<th>TOTAL</th> <th></th> <th></th><th></th>';
        echo '<th style="text-align:right;padding-right:30px;">' . number_format($total, 0, ',', '.') . '</th>';
        echo '</tr></table>';
        echo '</div>';
    }

    // Function to get address details
    function getAddressDetails($link)
    {
        global $link;
        $query = "SELECT * FROM address LIMIT 1";
        $stmt = $link->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Function to get products for inventory
    function getProductsInv($link)
    {
        global $link;
        $query = "SELECT * FROM products ORDER BY description ASC";
        $stmt = $link->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

        ?>