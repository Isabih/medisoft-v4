<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$patient_id = intval($input['patient_id'] ?? 0);
$section = trim($input['section'] ?? '');
$complaint = trim($input['complaint'] ?? ''); // optional — used if fetching a specific record

if (!$patient_id || !$section) {
    echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    exit;
}

try {
    $db = (new Database())->connect();

    // 🧠 If complaint is provided (like “Next Consultation Date”)
    if ($complaint) {
        $stmt = $db->prepare("SELECT * FROM maternity_cpon WHERE patient_id=? AND section=? AND complaint=? LIMIT 1");
        $stmt->execute([$patient_id, $section, $complaint]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            echo json_encode(['status' => 'success', 'data' => $row]);
        } else {
            echo json_encode(['status' => 'empty', 'message' => 'No data found']);
        }
        exit;
    }

    // 🧩 Otherwise fetch all rows for that section
    $stmt = $db->prepare("SELECT * FROM maternity_cpon WHERE patient_id=? AND section=?");
    $stmt->execute([$patient_id, $section]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    $next_consultation = null;

    foreach ($rows as $row) {
        $data[$row['complaint']] = [
            'id' => $row['id'],
            'cpon1' => $row['cpon1'],
            'cpon2' => $row['cpon2'],
            'cpon3' => $row['cpon3'],
            'cpon4' => $row['cpon4'],
            'comment1' => $row['comment1'],
            'comment2' => $row['comment2'],
            'comment3' => $row['comment3'],
            'comment4' => $row['comment4']
        ];

        // Extract the date from the special complaint “Next Consultation Date”
        if ($row['complaint'] === 'Next Consultation Date' && !empty($row['next_consultation'])) {
            $next_consultation = $row['next_consultation'];
        }
    }

    echo json_encode([
        'status' => 'success',
        'data' => $data,
        'next_consultation' => $next_consultation
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
