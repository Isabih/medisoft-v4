<?php
declare(strict_types=1);

/* EDEN CARE PROTECTED PATIENT UPDATE */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function reply(int $code, array $data): never {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (
    empty($_SESSION['name']) ||
    (int)($_SESSION['user_id'] ?? 0) <= 0
) {
    reply(401, ['success' => false, 'message' => 'Login required.']);
}

if (
    isset($_SESSION['timeout']) &&
    time() - (int)$_SESSION['timeout'] > 900
) {
    reply(401, ['success' => false, 'message' => 'Session expired.']);
}

$_SESSION['timeout'] = time();

require_once __DIR__ . '/../../link2.php';

try {
    $pdo = (new Database(true))->connect();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = (string)($_GET['action'] ?? '');

        if ($action === 'csrf') {
            if (empty($_SESSION['patient_update_csrf'])) {
                $_SESSION['patient_update_csrf'] = bin2hex(random_bytes(32));
            }

            reply(200, [
                'success' => true,
                'csrf_token' => $_SESSION['patient_update_csrf']
            ]);
        }

        if ($action !== 'eden_status') {
            reply(405, ['success' => false, 'message' => 'Invalid action.']);
        }

        $patientId = filter_var(
            $_GET['patient_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$patientId) {
            reply(422, ['success' => false, 'message' => 'Invalid patient ID.']);
        }

        $stmt = $pdo->prepare(
            "SELECT id, status, visit_code
             FROM eden_care_visit_requests
             WHERE patient_id = ?
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmt->execute([$patientId]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        reply(200, [
            'success' => true,
            'has_reservation' => (bool)$reservation,
            'reservation_id' => $reservation
                ? (int)$reservation['id'] : null,
            'status' => $reservation['status'] ?? null
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        reply(405, ['status' => 'error', 'message' => 'POST required.']);
    }

    $expected = (string)($_SESSION['patient_update_csrf'] ?? '');
    $provided = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (
        $expected === '' ||
        $provided === '' ||
        !hash_equals($expected, $provided)
    ) {
        reply(403, ['status' => 'error', 'message' => 'Invalid security token.']);
    }

    $patientId = filter_var(
        $_POST['patient_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$patientId) {
        reply(422, ['status' => 'error', 'message' => 'Invalid patient ID.']);
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT insurance_code, insurance_id, nida
         FROM patients
         WHERE patient_id = ?
         FOR UPDATE"
    );
    $stmt->execute([$patientId]);
    $original = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$original) {
        $pdo->rollBack();
        reply(404, ['status' => 'error', 'message' => 'Patient not found.']);
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM eden_care_visit_requests
         WHERE patient_id = ?"
    );
    $stmt->execute([$patientId]);
    $hasEdenVisit = (int)$stmt->fetchColumn() > 0;

    $insuranceCode = (string)($_POST['insurance_code'] ?? '');
    $insuranceId = (string)($_POST['insu_id'] ?? '');
    $nida = (string)($_POST['nida'] ?? '');

    if ($hasEdenVisit) {
        // Disabled fields are omitted from FormData.
        $insuranceCode = (string)$original['insurance_code'];
        $insuranceId = (string)$original['insurance_id'];
        $nida = (string)$original['nida'];

        // If values were supplied explicitly, reject changes.
        foreach ([
            'insurance_code' => 'insurance_code',
            'insu_id' => 'insurance_id',
            'nida' => 'nida'
        ] as $posted => $stored) {
            if (
                array_key_exists($posted, $_POST) &&
                (string)$_POST[$posted] !== (string)$original[$stored]
            ) {
                $pdo->rollBack();
                reply(409, [
                    'status' => 'error',
                    'message' => 'Eden Care identity fields cannot be changed while a visit is linked.'
                ]);
            }
        }
    }

    $sex = (string)($_POST['sex'] ?? '');
    if (!in_array($sex, ['1', '2'], true)) {
        $pdo->rollBack();
        reply(422, ['status' => 'error', 'message' => 'Invalid gender.']);
    }

    $stmt = $pdo->prepare(
        "UPDATE patients SET
            beneficiary = ?, famille = ?, chef = ?,
            insurance_code = ?, age = ?, serie = ?,
            adherent = ?, sex = ?, nida = ?, tel = ?,
            insurance_id = ?
         WHERE patient_id = ?"
    );

    $stmt->execute([
        $_POST['beneficiary'] ?? '',
        $_POST['famille'] ?? '',
        $_POST['chef'] ?? '',
        $insuranceCode,
        $_POST['age'] ?? null,
        $_POST['serie'] ?? '',
        $_POST['adherent'] ?? '',
        (int)$sex,
        $nida,
        $_POST['tel'] ?? '',
        $insuranceId,
        $patientId
    ]);

    $pdo->commit();

    reply(200, [
        'status' => 'success',
        'message' => 'Patient updated successfully.'
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('[PatientUpdate] ' . get_class($e));
    reply(500, [
        'status' => 'error',
        'message' => 'Unable to update patient.'
    ]);
}
