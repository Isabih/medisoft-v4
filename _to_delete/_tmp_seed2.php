<?php
header('Content-Type: application/json');
include(__DIR__ . '/link.php');
$out = [];
foreach (['products','consommables','internal','stock_suppliers'] as $t) {
    $rows = [];
    $res = mysqli_query($link, "SELECT * FROM `$t`");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) { $rows[] = $r; }
    }
    $out[$t] = $rows;
}
echo json_encode($out);
