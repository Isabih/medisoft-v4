<?php
// Include the database connection file
include('../../link.php');

// Retrieve parameters from the URL
$id = $_GET['id'];
$date = $_GET['date'] ?? date('Y-m-d'); // Default to today's date if no date is provided

// Query to fetch consultation data for the given client and date
$query = "SELECT o.item, o.quantity, o.unityp, a.act, o.date
          FROM orders o
          JOIN acts a ON o.item = a.act_id
          WHERE o.client_id = $id AND o.type = 'consultation' AND o.date = '$date'";

$result = mysqli_query($link, $query);

// Check if query was successful
if ($result) {
    $data = [];
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        $data[] = [
            'act' => $row['act'],
            'quantity' => $row['quantity'],
            'unityp' => $row['unityp'],
            'total' => $row['unityp'] * $row['quantity']
        ];
    }
    echo json_encode(['status' => 'success', 'data' => $data]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to retrieve consultation data']);
}
?>
