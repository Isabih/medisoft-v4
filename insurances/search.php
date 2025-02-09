<?php
header('Content-Type: application/json');

include '../link.php';
$search_input = isset($_GET['query']) ? $_GET['query'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$results_per_page = 10; // Adjust this based on preference

if ($search_input !== '') {
    $stmt = $link->prepare("CALL SearchClients(?, ?, ?)");
    $stmt->bind_param("sii", $search_input, $page, $results_per_page);
    $stmt->execute();

    $result = $stmt->get_result();
    $clients = [];

    while ($row = $result->fetch_assoc()) {
        $clients[] = $row;
    }

    $stmt->close();
    $link->close();

    echo json_encode(["clients" => $clients, "page" => $page, "results_per_page" => $results_per_page]);
} else {
    echo json_encode([]);
}
?>
