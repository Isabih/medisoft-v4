<?php
include(__DIR__ . '/link.php');
header('Content-Type: application/json');
$out = [];
$tables = ['products','consommables','internal','stock_suppliers'];
foreach ($tables as $t) {
    try {
        $st = $dbh->query("SELECT * FROM `$t`");
        $out[$t] = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $out[$t] = ['ERR' => $e->getMessage()];
    }
}
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
