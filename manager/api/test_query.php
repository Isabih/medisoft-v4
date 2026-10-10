<?php
include '../../link2.php';
$pdo = (new Database())->connect();
$s = $pdo->query("SELECT * FROM acts WHERE act LIKE '%Syphilis%' OR act LIKE '%VDRL%' LIMIT 10");
print_r($s->fetchAll(PDO::FETCH_ASSOC));
