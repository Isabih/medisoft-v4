<?php
include(__DIR__ . '/link.php');
header('Content-Type: application/json');
$out = [];
foreach (['products','consommables','internal','stock_suppliers'] as $t) {
    try {
        $out[$t] = (int) $dbh->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    } catch (Exception $e) {
        $out[$t] = 'ERR: ' . $e->getMessage();
    }
}
echo json_encode($out);
