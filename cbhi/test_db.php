<?php
include(__DIR__ . '/../link.php');
if (!$link) {
    die("Connection failed: " . mysqli_connect_error());
}
$res = mysqli_query($link, "SELECT patient_id, beneficiary, insurance_code FROM patients WHERE insurance_code IS NOT NULL AND insurance_code != '' LIMIT 5");
$rows = [];
while($r = mysqli_fetch_assoc($res)) {
    $rows[] = $r;
}
echo json_encode($rows, JSON_PRETTY_PRINT);
