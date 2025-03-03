<?php
    // get_zone_selection.php
    error_reporting(E_ALL);
    include('../link.php');
    session_start();

    header('Content-Type: application/json');

    if (isset($_GET['client'])) {
        $client = intval($_GET['client']);
        // Query to retrieve the latest zone selection for this client
        $query = "SELECT indicator_id FROM evaluations_old 
                  WHERE client_id = $client 
                    AND indicator_id IN (39,40,41) 
                  ORDER BY id DESC LIMIT 1";
        $result = mysqli_query($link, $query);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            echo json_encode(["selected" => $row['indicator_id']]);
        } else {
            echo json_encode(["selected" => null]);
        }
    } else {
        echo json_encode(["selected" => null]);
    }
?>
