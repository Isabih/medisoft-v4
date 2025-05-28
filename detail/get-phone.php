<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required = ['client_id', 'date', 'appointement', 'service', 'message', 'sender'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        echo json_encode(['error' => "Missing field: $field"]);
        exit;
    }
}

$client_id = $input['client_id'];
$date = $input['date'];
$appointement = $input['appointement'];
$service = $input['service'];
$message = $input['message'];
$sender = $input['sender'];

// DB credentials
$host = 'localhost';
$dbname = 'gihogwenew';
$user = 'root';
$password = 'Hadassah';


try {
    // Connect to DB
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Get phone number
    $stmt = $pdo->prepare("SELECT tel FROM patients WHERE patient_id = :client_id");
    $stmt->execute(['client_id' => $client_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result || empty($result['tel'])) {
        echo json_encode(['error' => 'Phone number not found']);
        exit;
    }

    $phone = $result['tel'];

    // 2. Send SMS
    $data = array(
        "sender" => $sender,
        "recipients" => $phone,
        "message" => $message,
    );

    $url = "https://www.intouchsms.co.rw/api/sendsms/.json";
    $username = "dynasoft.ltd"; // InTouch API username
    $pwd = "dynasoft.ltd1";      // InTouch API password

    $data_string = http_build_query($data);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_USERPWD, $username . ":" . $pwd);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
    $result = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $sms_response = json_decode($result, true);

    if ($httpcode === 200 && isset($sms_response['success'])) {
        // 3. Store in `appointement` table
        $stmt = $pdo->prepare("INSERT INTO appointement (client_id, appointement, date, service, comorbidity, status, deleted, deleted_at)
        VALUES (:client_id, :appointement, :date, :service, 0, 1, 0, NOW())");

        $stmt->execute([
            'client_id' => $client_id,
            'appointement' => $appointement, // note spelling match
            'date' => $date,
            'service' => $service
        ]);


        echo json_encode([
            'status' => 'SMS sent and appointement saved.',
            'sms_response' => $sms_response
        ]);
    } else {
        echo json_encode([
            'error' => 'SMS failed',
            'sms_response' => $sms_response,
            'http_code' => $httpcode
        ]);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error', 'details' => $e->getMessage()]);
}
