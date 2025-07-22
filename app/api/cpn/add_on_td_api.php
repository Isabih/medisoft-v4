<?php
header('Content-Type: application/json');
$client_id = $_GET['client_id'];

$response = ['td1_saved' => false, 'td2_saved' => false];

try {
    $conn = new PDO("mysql:host=localhost;dbname=medisoft", "root", "");
    $stmt = $conn->prepare("SELECT vac_date, vac_date1 FROM vaccinations WHERE client_id = ?");
    $stmt->execute([$client_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        if (!empty($data['vac_date'])) $response['td1_saved'] = true;
        if (!empty($data['vac_date1'])) $response['td2_saved'] = true;
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
