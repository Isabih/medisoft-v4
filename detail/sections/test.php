<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
session_start();
include_once(__DIR__ . '/../../app/api/get_address.php');
include_once(__DIR__ . '/../../app/api/get_receipt.php');

echo $per;

if (isset($per) && $per == 1) {
    $client_id = 11;
    $date = '2025-04-18';

    $query = "SELECT type, unityp, quantity FROM orders WHERE client_id = ? AND date = ?";
    $stmt = $link->prepare($query);
    $stmt->bind_param("is", $client_id, $date);
    $stmt->execute();
    $result = $stmt->get_result();

    $total_percentage = 0;

    while ($row = $result->fetch_assoc()) {
        if (strtolower($row['type']) === 'consommable') {
            $total = $row['unityp'] * $row['quantity'];
            $percentage = $total * 0.10;
            $total_percentage += $percentage;
        }
    }

    echo " Total: " . number_format($total_percentage, 2);
}
?>