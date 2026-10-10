<?php
include '../../link2.php';
$pdo = (new Database())->connect();
$s = $pdo->query("SELECT CAST(REPLACE('5,8g/dl', ',', '.') AS DECIMAL(5,2)) as val1, CAST(REPLACE('11.5mg/dl', ',', '.') AS DECIMAL(5,2)) as val2");
print_r($s->fetchAll(PDO::FETCH_ASSOC));
