<?php
// Include the database connection file
include('../../link.php');

// Check if the request is POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve POST data
    $act = $_POST['act'];
    $qtty = $_POST['qtty'];
    $id = $_POST['id'];
    $insu = $_POST['insu'];
    $date = $_POST['date'];
    $service = $_POST['service'];

    // Get the price and other details based on the act
    $priceQuery = "SELECT act_id, ta,tb,tc,td,te,insured,type FROM acts WHERE act LIKE '%$act%' LIMIT 1";
    $priceResult = mysqli_query($link, $priceQuery);

    if ($priceResult) {
        while ($row = mysqli_fetch_array($priceResult, MYSQLI_ASSOC)) {
            // Determine the correct tariff based on insurance type
            $tarif = 0;
            switch ($insu) {
                case 'MUSA':
                case 'Save the Children':
                    $tarif = $row['ta'];
                    break;
                case 'MMI':
                case 'UR':
                    $tarif = $row['tb'];
                    break;
                case 'RSSB':
                    $tarif = $row['tc'];
                    break;
                case 'PRIVE':
                case 'PRISONER':
                    $tarif = $row['te'];
                    break;
                case 'SANLAM':
                case 'UBF':
                case 'EDEN CARE':
                    $tarif = $row['td'];
                    break;
                default:
                    $tarif = $row['ta']; // Default to the first tariff if none match
                    break;
            }

            // Insert data into the orders table
            $insertQuery = "INSERT INTO orders(client_id, item, quantity, unityp, period, date, service, insured, status, type, user)
                            VALUES ($id, {$row['act_id']}, $qtty, $tarif, '" . date("F-Y", strtotime($date)) . "', '$date', $service, {$row['insured']}, 'finished', '{$row['type']}', {$_SESSION['user_id']})";
            $insertResult = mysqli_query($link, $insertQuery);

            if ($insertResult) {
                echo json_encode(['status' => 'success', 'message' => 'Consultation added successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to add consultation']);
            }
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to retrieve act data']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
