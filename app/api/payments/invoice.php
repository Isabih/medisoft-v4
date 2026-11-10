<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function invoiceResponse(int $code, array $data): void
{
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');

    invoiceResponse(405, [
        'status' => 'error',
        'message' => 'Method not allowed',
    ]);
}

if (
    empty($_SESSION['valid_user']) ||
    empty($_SESSION['user_id'])
) {
    invoiceResponse(401, [
        'status' => 'error',
        'message' => 'Authentication required',
    ]);
}

// Restrict financial details to verified roles for now.
if (
    ($_SESSION['adm'] ?? null) !== 'admin' &&
    ($_SESSION['acc'] ?? null) !== 'accountant'
) {
    invoiceResponse(403, [
        'status' => 'error',
        'message' => 'You are not authorized to view this invoice',
    ]);
}

$clientId = filter_var(
    $_GET['client_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$date = trim((string) ($_GET['date'] ?? ''));

$parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

if (
    !$clientId ||
    !$parsedDate ||
    $parsedDate->format('Y-m-d') !== $date
) {
    invoiceResponse(422, [
        'status' => 'error',
        'message' => 'Valid client_id and date are required',
    ]);
}

require_once __DIR__ . '/../../../link2.php';

try {
    $pdo = (new Database())->connect();

    $stmt = $pdo->prepare("
        SELECT
            p.patient_id,
            p.family_name,
            p.given_name,
            i.insurance,
            ip.percentage,
            ip.categorie
        FROM patients p
        JOIN insurance_patients ip
            ON ip.id = p.insurance_id
        JOIN insurances i
            ON i.id = ip.insu_id
        WHERE p.patient_id = :client_id
        LIMIT 1
    ");

    $stmt->execute([
        ':client_id' => $clientId,
    ]);

    $patient = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$patient) {
        invoiceResponse(404, [
            'status' => 'error',
            'message' => 'Patient or insurance information not found',
        ]);
    }

    // Existing cashier API uses "cat" as the percentage
    // for RSSB, MMI and other percentage-based plans.
    $insurance = (string) $patient['insurance'];

    $cat = $insurance === 'MUSA'
        ? (float) $patient['categorie']
        : (float) $patient['percentage'];

    // Reuse the existing Medisoft calculation.
    $_GET['client_id'] = (string) $clientId;
    $_GET['date'] = $date;
    $_GET['insu'] = $insurance;
    $_GET['cat'] = (string) $cat;

    ob_start();

    try {
        require __DIR__ . '/../make_receipt.php';
        $raw = ob_get_clean();
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }

    $invoice = json_decode($raw, true);

    if (
        !is_array($invoice) ||
        ($invoice['status'] ?? '') !== 'success'
    ) {
        throw new RuntimeException(
            'Existing invoice calculation returned an error'
        );
    }

    invoiceResponse(200, [
        'status' => 'success',
        'patient' => [
            'client_id' => (int) $patient['patient_id'],
            'name' => trim(
                $patient['family_name'] . ' ' .
                $patient['given_name']
            ),
            'insurance' => $insurance,
            'percentage' => (float) $patient['percentage'],
            'categorie' => (int) $patient['categorie'],
        ],
        'invoice' => $invoice,
    ]);

} catch (Throwable $e) {
    error_log(
        'Payment invoice API error: ' . $e->getMessage()
    );

    invoiceResponse(500, [
        'status' => 'error',
        'message' => 'Unable to retrieve patient invoice',
    ]);
}
