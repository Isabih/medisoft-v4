<?php
include(__DIR__ . '/../link.php');
if (!$link) die("Connection failed");

$search = '1198680015753111';
$search_condition = "AND (o.voucher_rssb LIKE '%$search%' OR p.insurance_code LIKE '%$search%')";
$date_condition = "1=1";

$sql = "SELECT
            o.client_id,
            o.date,
            p.beneficiary,
            p.insurance_code,
            MAX(o.voucher_rssb) as voucher_rssb
        FROM orders o
        JOIN patients p ON o.client_id = p.patient_id
        WHERE $date_condition AND o.deleted = 0 AND o.insured = 1 $search_condition
        GROUP BY o.client_id, o.date, p.beneficiary, p.insurance_code
        HAVING MAX(o.voucher_rssb) IS NOT NULL AND MAX(o.voucher_rssb) != ''
        LIMIT 5";

$res = mysqli_query($link, $sql);
if (!$res) {
    echo json_encode(["error" => mysqli_error($link)]);
    exit;
}

$rows = [];
while($r = mysqli_fetch_assoc($res)) {
    $rows[] = $r;
}
echo json_encode($rows, JSON_PRETTY_PRINT);
