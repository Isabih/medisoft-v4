<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');

/**
 * Upstream Medisoft can occasionally prepend plain-text notices before the
 * JSON payload (for example DB timeout warnings). Extract the JSON object so
 * this endpoint always returns valid JSON to the browser.
 */
function extract_json_payload(string $raw): ?array {
    $raw = trim($raw);
    if ($raw === '') return null;

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) return $decoded;

    $start = strpos($raw, '{');
    $end = strrpos($raw, '}');
    if ($start === false || $end === false || $end <= $start) return null;

    $candidate = substr($raw, $start, $end - $start + 1);
    $decoded = json_decode($candidate, true);
    return is_array($decoded) ? $decoded : null;
}

try {
    $pdo = db();
    
    // 1. Extract mapped fields for Hearts360 local `transfers` table
    $patient_id = $_POST['client_id'] ?? null;
    $receiving_facility_id = $_POST['receiving_facility_id'] ?? null;
    $referral_type_id = $_POST['referral_type'] ?? null;
    $referral_status_id = $_POST['referral_status'] ?? null;
    $referral_date = $_POST['referral_date'] ?? null;
    $referral_reason_id = $_POST['referral_reason_id'] ?? null; // Hearts360 transfer reason usually text, but we can store ID or text
    
    // Map Priority
    $priority = 'Routine';
    if ($referral_type_id == '1') $priority = 'Emergency';
    
    // Map Status
    $status = 'pending';
    if ($referral_status_id == '2') $status = 'completed';
    if ($referral_status_id == '3') $status = 'cancelled';
    
    if ($patient_id && $receiving_facility_id) {
        // Find user ID
        $user_id = $_SESSION['user_id'] ?? 1;
        
        $sql = "INSERT INTO ncd_transfers (
            patient_id, to_facility_id, priority, status, transfer_date, 
            transfer_type, reason, referring_user_id, delivery_status
        ) VALUES (
            :patient_id, :to_facility_id, :priority, :status, :transfer_date,
            'Referral to hospital', :reason, :referring_user_id, 'queued'
        )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':patient_id' => $patient_id,
            ':to_facility_id' => $receiving_facility_id,
            ':priority' => $priority,
            ':status' => $status,
            ':transfer_date' => $referral_date ? date('Y-m-d', strtotime($referral_date)) : clinical_date(),
            ':reason' => $referral_reason_id,
            ':referring_user_id' => $user_id
        ]);
    }
    
    // 2. Proxy request to Medisoft insert_referral.php
    $ch = curl_init();
    // Same server, so talk to it by its own host; the module now lives INSIDE Medisoft.
    $url = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . medisoft_web_root() . '/transfert/api/insert_referral.php';
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($_POST));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Failed to reach Medisoft endpoint' . ($curlErr ? (': ' . $curlErr) : '')
        ]);
        exit;
    }
    
    if ($httpCode !== 200) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Failed to reach Medisoft endpoint. HTTP Code: ' . $httpCode
        ]);
        exit;
    }
    
    $decoded = extract_json_payload((string) $response);
    if ($decoded === null) {
        error_log('transfer-referral upstream non-JSON response: ' . substr((string) $response, 0, 500));
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid response from referral upstream endpoint'
        ]);
        exit;
    }

    echo json_encode($decoded);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Hearts360 Error: ' . $e->getMessage()
    ]);
}
