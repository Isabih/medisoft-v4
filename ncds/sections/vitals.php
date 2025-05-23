<?php
$clientId = $data['client_id'];

$apiUrl = "http://localhost/hie/medisoft/app/api/vitals.php?client_id=$clientId";
$json = file_get_contents($apiUrl);
$data = json_decode($json, true); // decode as associative array

$vitals = [];

if (is_array($data)) {
    foreach ($data as $row) {
        if ($row['client_id'] == $clientId) {
            if (isset($row['vitael_id']) && $row['vitael_id'] == 4) {
                // For Pressure, store the comment
                $vitals[$row['vitael']] = $row['comment'];
            } else {
                // For others, store the value
                $vitals[$row['vitael']] = $row['value'];
            }
        }
    }
}