<?php
require __DIR__ . '/../../api_auth_guard.php';
require __DIR__ . '/../../link2.php';

header('Content-Type: application/json'); // ensure JSON response

try {
    $db = (new Database())->connect();

    if (!isset($_POST['patient_id'])) {
        echo json_encode(['error' => 'No patient ID sent']);
        exit;
    }

    $patient_id = $_POST['patient_id'];

    // Debug: log patient ID
    // file_put_contents('php://stderr', "Patient ID: $patient_id\n");

    $query = "
        SELECT value
        FROM vital_sign
        WHERE patient_id = :pid
          AND date = CURDATE()
          AND service = 2
          AND vital_id = 8
        LIMIT 1
    ";

    $stmt = $db->prepare($query);
    $stmt->execute([':pid' => $patient_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Map the case value
    $caseValue = '';
    if ($row) {
        switch ($row['value']) {
            case 1:
                $caseValue = 'Z';
                break;
            case 2:
                $caseValue = 'Hors Zone';
                break;
            case 3:
                $caseValue = 'Hors District';
                break;
            default:
                $caseValue = 'Unknown';
        }
    }

    // Include debug info
    echo json_encode([
        'caseValue' => $caseValue,
        'rawValue' => $row['value'] ?? null,
        'patient_id' => $patient_id
    ]);
    exit;
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}