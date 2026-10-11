<?php
include '../../link2.php';
$pdo = (new Database())->connect();
$s = $pdo->query("SELECT * FROM acts WHERE act LIKE '%Hemoglobin%' OR act LIKE '%Hgb%' OR act LIKE '%Hb%' LIMIT 20");
print_r($s->fetchAll(PDO::FETCH_ASSOC));
