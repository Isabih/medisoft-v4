<?php
header('Content-Type: text/plain');
include(__DIR__ . '/link.php');
$tables = ['products','stock','consommables','req','req_code','req_consum_rec','req_code_consum_rec','cons_req_code','perte','perte_consum','internal','posologies','services','insurances','diags','address','purchase_orders','purchase_order_items','orders'];
foreach ($tables as $t) {
    $res = mysqli_query($link, "SHOW CREATE TABLE `$t`");
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        echo "=====TABLE: $t=====\n";
        echo $row['Create Table'] . "\n\n";
    } else {
        echo "=====TABLE: $t=====\nNOT FOUND: " . mysqli_error($link) . "\n\n";
    }
}
