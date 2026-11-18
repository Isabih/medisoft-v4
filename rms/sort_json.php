<?php
// Include database configuration
include '../link.php';

$json = file_get_contents("load-prices.json");
// $json = file_get_contents("product-master.json");

$data = json_decode($json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    die('JSON decode error: ' . json_last_error_msg());
}

// foreach ($data as $progData) {
//     $program = $progData['program'];
//     foreach ($progData['items'] as $item) {
//         echo '+++++++++++++++++++++' . $item['npcCode'] . '<br>';
//     }
// }
$i = 0;
foreach ($data as $items) {
    // $program = $progData['program'];
    // foreach ($progData['items'] as $item) {
    $i++;
    echo $i . ') ' . $items['npcCode'] .'--' . $items['materialDescription'] . '--' . $items['program'] . '--' . $items['price'] . '<br>';
    // }
}