<?php
header('Content-Type: application/json');

$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "remera"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

$search_input = isset($_GET['query']) ? $_GET['query'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$results_per_page = 10; // Adjust this based on preference

if ($search_input !== '') {
    $stmt = $conn->prepare("CALL SearchClients(?, ?, ?)");
    $stmt->bind_param("sii", $search_input, $page, $results_per_page);
    $stmt->execute();

    $result = $stmt->get_result();
    $clients = [];

    while ($row = $result->fetch_assoc()) {
        $clients[] = $row;
    }

    $stmt->close();
    $conn->close();

    echo json_encode(["clients" => $clients, "page" => $page, "results_per_page" => $results_per_page]);
} else {
    echo json_encode([]);
}
?>
