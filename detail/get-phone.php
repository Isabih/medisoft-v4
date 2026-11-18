<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

// Decode input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required = ['client_id', 'app_date', 'date', 'service', 'message', 'sender', 'comorbidity'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        echo json_encode(['error' => "Missing field: $field"]);
        exit;
    }
}

// Extract values
$client_id   = $input['client_id'];
$app_date    = $input['app_date'];              // When the appointment will happen
$date        = $input['date'];                  // Date of creating the appointment
$service     = $input['service'];
$message     = $input['message'];
$sender      = $input['sender'];
$comorbidity = intval($input['comorbidity']);

// DB credentials
$host = 'localhost';
$dbname = 'gihogwenew';
$user = 'root';
$password = 'Hadassah';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Fetch phone number
    $stmt = $pdo->prepare("SELECT tel FROM patients WHERE patient_id = :client_id");
    $stmt->execute(['client_id' => $client_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result || empty($result['tel'])) {
        echo json_encode(['error' => 'Phone number not found']);
        exit;
    }

    $phone = $result['tel'];

    // 2. Send SMS
    $data = [
        "sender"     => $sender,
        "recipients" => $phone,
        "message"    => $message
    ];

    $url = "https://www.intouchsms.co.rw/api/sendsms/.json";
    $username = "dynasoft.ltd";
    $pwd = "dynasoft.ltd1";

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
        // 3. Insert appointment
        $stmt = $pdo->prepare("INSERT INTO appointement (client_id, app_date, date, service, comorbidity, status, deleted, deleted_at) VALUES (:client_id, :app_date, :date, :service, :comorbidity, 1, 0, :deleted_at)");

        $stmt->execute([
            ':client_id'   => $client_id,
            ':app_date'    => $app_date,
            ':date'        => $date, // ✅ Use the value you extracted earlier
            ':service'     => $service,
            ':comorbidity' => $comorbidity,
            ':deleted_at'  => '0000-00-00 00:00:00'
        ]);



        echo json_encode([
            'status' => 'SMS sent and appointment saved.',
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
