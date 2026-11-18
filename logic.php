<?php
function getItemsAndTypesForPeriod($link, $date, $date2) {
    $query = "
        SELECT 
            o.item, 
            o.type, 
            o.quantity, 
            o.unityp, 
            r.receipt_date,
            c.name_consommable,
            p.description AS product_description,
            a.act AS act_name
        FROM receipts r
        INNER JOIN orders o ON r.order_id = o.order_id
        LEFT JOIN consommables c ON o.type = 'consommable' AND o.item = c.id
        LEFT JOIN products p ON o.type = 'med' AND o.item = p.prod_id
        LEFT JOIN acts a ON o.type IN ('soins','ambulance','consultation','laboratoire','hospitalisation') AND o.item = a.act_id
        WHERE r.receipt_date BETWEEN '$date' AND '$date2'
          AND r.active NOT IN (0, 2)
        ORDER BY o.item ASC
    ";

    $result = mysqli_query($link, $query);
    if (!$result) {
        die('Could not get data: ' . mysqli_error($link));
    }

    $items = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $item = $row['item'];
        $type = $row['type'];
        $qtty = $row['quantity'];
        $unitp = $row['unityp'];
        $total = $qtty * $unitp;

        if ($type === 'consommable') {
            $itemName = $row['name_consommable'] ?: $item;
        } elseif ($type === 'med') {
            $itemName = $row['product_description'] ?: $item;
        } elseif ($type === 'Remboursement' && $item === 'Remboursement-dette') {
            $itemName = 'Remboursement-dette';
        } elseif (in_array($type, ['soins','ambulance','consultation','laboratoire','hospitalisation'])) {
            $itemName = $row['act_name'] ?: $item;
        } else {
            $itemName = $item;
        }

        if (!isset($items[$itemName])) {
            $items[$itemName] = [
                'qtty' => 0,
                'total' => 0,
                'daily' => [],
                'original_item' => $item
            ];
        }

        $items[$itemName]['qtty'] += $qtty;
        $items[$itemName]['total'] += $total;

        $day = date('d', strtotime($row['receipt_date'])); 
        if (!isset($items[$itemName]['daily'][$day])) {
            $items[$itemName]['daily'][$day] = ['qtty' => 0, 'total' => 0];
        }
        $items[$itemName]['daily'][$day]['qtty'] += $qtty;
        $items[$itemName]['daily'][$day]['total'] += $total;
    }

    ksort($items);
    return $items;
}

function displayDataForMonth($link, $date, $date2) {
    return getItemsAndTypesForPeriod($link, $date, $date2);
}
?>
