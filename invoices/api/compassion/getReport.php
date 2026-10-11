<?php
/**
 * api/invoices/compassion/getReport.php
 *
 * GET query:
 *   ?period=MonthName-YYYY   e.g. April-2025
 *
 * Returns a JSON object with:
 *   - rows: array of { no, client_id, date, insurance_code, beneficiary, ticket_mod }
 *   - summary: { count, total_amount }
 *
 * Only includes clients where clients.insurance='MUSA' and clients.adherent='COMPASSION'.
 *
 * @package MedisoftV2\Api\Invoices\Compassion
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
// DEV only — disable in production
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../config/db.php';

/** Send JSON response then exit */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// Validate period format “MonthName-YYYY”
$inPeriod = trim($_GET['period'] ?? '');
if (!preg_match('/^[A-Za-z]+-\d{4}$/', $inPeriod)) {
    sendResponse('error', 'Invalid or missing "period" query parameter. Use “MonthName-YYYY” format, e.g. April-2025');
}
$period = $inPeriod;

try {
    // 1) Fetch distinct client+date combos
    $comboStmt = $pdo->prepare(<<<'SQL'
        SELECT DISTINCT o.client_id, o.date
          FROM orders o
          JOIN clients c ON o.client_id = c.client_id
         WHERE o.period      = :period
           AND c.insurance   = 'MUSA'
           AND c.adherent    = 'COMPASSION'
         ORDER BY o.date ASC, o.client_id ASC
    SQL
    );
    $comboStmt->execute(['period' => $period]);
    $combos = $comboStmt->fetchAll(PDO::FETCH_ASSOC);

    // 2) Prepare client lookup
    $clientStmt = $pdo->prepare(<<<'SQL'
        SELECT insurance_code, beneficiary
          FROM clients
         WHERE client_id  = :cid
           AND insurance  = 'MUSA'
           AND adherent   = 'COMPASSION'
         LIMIT 1
    SQL
    );

    // 3) Assemble rows
    $rows = [];
    $no = 0;
    foreach ($combos as $c) {
        $no++;
        $cid  = (int)$c['client_id'];
        $date = $c['date'];

        // fetch client info
        $clientStmt->execute(['cid' => $cid]);
        $cl = $clientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cl) {
            // skip if client record missing
            continue;
        }

        $rows[] = [
            'no'               => $no,
            'client_id'        => $cid,
            'date'             => $date,
            'insurance_code'   => $cl['insurance_code'] ?? '',
            'beneficiary'      => $cl['beneficiary'] ?? '',
            'ticket_mod'       => '200 FRW',
        ];
    }

    // 4) Summary
    $count = count($rows);
    $totalAmount = $count * 200; // 200 FRW per record
    $summary = [
        'count'        => $count,
        'total_amount' => number_format($totalAmount, 0, ',', ' ') . ' FRW'
    ];

    sendResponse('success', [
        'rows'    => $rows,
        'summary' => $summary
    ]);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
