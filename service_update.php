<?php
include(__DIR__ . '/link.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $client_id   = mysqli_real_escape_string($link, $_POST['client']);
    $new_service = mysqli_real_escape_string($link, $_POST['service']);

    mysqli_begin_transaction($link);

    try {
        mysqli_query(
            $link,
            "UPDATE orders 
             SET service = '$new_service' 
             WHERE client_id = '$client_id'"
        );

        mysqli_query(
            $link,
            "UPDATE clientts 
             SET service_id = '$new_service' 
             WHERE client_id = '$client_id'"
        );

        mysqli_commit($link);
        echo "Service updated successfully!";
    } catch (Exception $e) {
        mysqli_rollback($link);
        echo "Update failed!";
    }
}