<?php
/**
 * Bridge redirect: resolves the required `service` and `date` from kinyinya.orders
 * and redirects to Medisoft's form_copy_nurse.php with all required parameters.
 *
 * Priority: NCD service (10) on requested date → any service on requested date
 *           → NCD service on most recent date → any service on most recent date.
 *
 * Usage: <app>/api/patient-file.php?client_id=4237[&date=YYYY-MM-DD]
 */
/* 16 Nov 2026: includes/bootstrap.php, not just link.php: medisoft_web_root() lives there (the page died with "Call to undefined function medisoft_web_root()") */
require_once __DIR__ . '/../includes/bootstrap.php';

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
$date     = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])
            ? $_GET['date']
            : date('Y-m-d');

if (!$clientId) {
    http_response_code(400);
    exit('Missing client_id.');
}

try {
    $pdo = new PDO(
        'mysql:host=' . MEDISOFT_HOST . ';dbname=' . MEDISOFT_DB . ';charset=utf8',
        MEDISOFT_USER,
        MEDISOFT_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
    );

    // 1) NCD service (10) on the requested date
    // 2) Any service on the requested date
    // 3) NCD service (10) most recent date
    // 4) Any service, most recent date
    $stmt = $pdo->prepare(
        "SELECT service, date FROM orders
         WHERE client_id = :cid AND deleted = 0
         ORDER BY
             (date = :d)        DESC,  -- prefer requested date
             (service = 10)     DESC,  -- prefer NCD service within same date group
             date               DESC,
             time               DESC
         LIMIT 1"
    );
    $stmt->execute([':cid' => $clientId, ':d' => $date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !$row['service']) {
        http_response_code(404);
        exit('No order found for this patient. Prescribe medications in the Medication tab and send to pharmacy first.');
    }

    $service      = (int) $row['service'];
    $resolvedDate = $row['date'];

    // Always pass service=0 so the form shows all services for this patient/date.
    $target = sprintf(
        '%s://%s' . medisoft_web_root() . '/app/views/forms/form_copy_nurse.php?client_id=%d&date=%s&service=0',
        isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http',
        $_SERVER['HTTP_HOST'],
        $clientId,
        urlencode($resolvedDate)
    );

    header('Location: ' . $target, true, 302);
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    exit('Database error: ' . htmlspecialchars($e->getMessage()));
}
