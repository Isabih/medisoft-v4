// anc/sections/_common.php
<?php
function response_json($data, $code=200){
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data); exit;
}

function get_patient_id(){
    // 1) URL: client_id / patient_id
    if (isset($_GET['client_id']) && (int)$_GET['client_id'] > 0) return (int)$_GET['client_id'];
    if (isset($_GET['patient_id']) && (int)$_GET['patient_id'] > 0) return (int)$_GET['patient_id'];

    // 2) Parent include variables (cpn.php defines these)
    if (isset($GLOBALS['client_id']) && (int)$GLOBALS['client_id'] > 0) return (int)$GLOBALS['client_id'];
    if (isset($GLOBALS['code']) && (int)$GLOBALS['code'] > 0) return (int)$GLOBALS['code'];

    // 3) Optional: session fallback (set once in cpn.php)
    if (!empty($_SESSION['last_client_id'])) return (int)$_SESSION['last_client_id'];

    echo '<div class="alert alert-danger">Missing client_id in URL. Example: ?service=2&client_id=3308&date=YYYY-MM-DD</div>';
    return 0;
}

function guard_patient_details_or_alert($pdo, $patient_id){
    $stmt = $pdo->prepare("SELECT anc_patient_details_id FROM anc_patient_details WHERE patient_id = ? ORDER BY anc_patient_details_id DESC LIMIT 1");
    $stmt->execute([$patient_id]);
    $row = $stmt->fetch();
    if(!$row){
        echo '<div class="alert alert-warning"><strong>Patient detail of pregnant woman needed.</strong> Please complete the "Patient Details" tab before continuing.</div>';
        return false;
    }
    return true;
}

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
