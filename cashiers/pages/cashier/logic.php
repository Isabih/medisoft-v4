<?php
function getItemsAndTypesForPeriod($link, $date, $date2)
{
    $query = "SELECT item, type, qtty, unitp, date FROM receipt WHERE date BETWEEN '$date' AND '$date2' AND active NOT IN (0, 2) ORDER BY item ASC";
    $result = mysqli_query($link, $query);

    if (!$result) {
        die('Could not get data: ' . mysqli_error($link));
    }

    $items = [];

    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        $item = $row['item'];
        $type = $row['type'];
        $qtty = $row['qtty'];
        $unitp = $row['unitp'];
        $total = $qtty * $unitp;

        // Default item name fallback
        $itemName = '';

        if ($type == 'consommable') {
            $nameQuery = "SELECT name_consommable FROM consommables WHERE id = '$item'";
            $nameResult = mysqli_query($link, $nameQuery);
            if ($nameResult && mysqli_num_rows($nameResult) > 0) {
                $itemName = mysqli_fetch_array($nameResult, MYSQLI_ASSOC)['name_consommable'];
            }
        } elseif ($type == 'med') {
            $nameQuery = "SELECT description FROM products WHERE prod_id = '$item'";
            $nameResult = mysqli_query($link, $nameQuery);
            if ($nameResult && mysqli_num_rows($nameResult) > 0) {
                $itemName = mysqli_fetch_array($nameResult, MYSQLI_ASSOC)['description'];
            }
        } elseif ($type == 'Remboursement' && $item == 'Remboursement-dette') {
            $itemName = 'Remboursement-dette';
        } elseif (in_array($type, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
            $produc = "SELECT DISTINCT acts.act FROM acts WHERE acts.act_id = '$item'";
            $retv = mysqli_query($link, $produc);
            if ($retv && $rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                $itemName = $rw['act'];
            }
        }

        // Ensure item name fallback to item ID if empty
        if (empty($itemName)) {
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

        $day = date('d', strtotime($row['date']));

        if (!isset($items[$itemName]['daily'][$day])) {
            $items[$itemName]['daily'][$day] = [
                'qtty' => 0,
                'total' => 0
            ];
        }

        $items[$itemName]['daily'][$day]['qtty'] += $qtty;
        $items[$itemName]['daily'][$day]['total'] += $total;
    }

    ksort($items);
    return $items;
}

function displayDataForMonth($link, $date, $date2)
{
    return getItemsAndTypesForPeriod($link, $date, $date2);
}