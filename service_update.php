<?php
include(__DIR__ . '/link.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $client_id = $_POST['client'];
    $new_service = $_POST['service'];

    $update_query = "UPDATE orders SET service = '$new_service' WHERE client_id = '$client_id'";

    if (mysqli_query($link, $update_query)) {
        echo "Service updated successfully!";
    } else {
        echo "Error updating service: " . mysqli_error($link);
    }
}
