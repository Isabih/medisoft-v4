<?php
include '../../link2.php';
$pdo = (new Database())->connect();
$stmt = $pdo->query("DESCRIBE anc_followup");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
