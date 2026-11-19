<?php
/**
 * api/cashier/report/monthlyReport.php
 *
 * Fetches a per-day breakdown for a set of items over a given month,
 * now joining receipts → orders for quantity & unityp, and formatting all totals.
 *
 * @package MedisoftV2\Api\Reports
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/db.php';

function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'Only POST requests are allowed.');
}

$input  = json_decode(file_get_contents('php://input'), true) ?: [];
$period = trim($input['period'] ?? '');

if (!$period) {
    sendResponse('error', 'Missing period (e.g. "may-2025").');
}

try {
    // Compute month range
    $startDate   = date("Y-m-01", strtotime($period));
    $endDate     = date("Y-m-t", strtotime($period));
    $daysInMonth = (int)date("t", strtotime($startDate));

    // Fetch HC & district
    $hdr = $pdo
        ->query("SELECT hc,district FROM address LIMIT 1")
        ->fetch(PDO::FETCH_ASSOC);

    // The items to report on
    $targetItems = [322, 292, 70, 290];

    // Prepare the per-day sum query once
    $sumStmt = $pdo->prepare(<<<SQL
        SELECT SUM(o.quantity * o.unityp) 
          FROM receipts r
          JOIN orders   o ON r.order_id = o.order_id
         WHERE o.item = :item
           AND o.date = :date
           AND r.active = 1
    SQL
    );

    $report     = [];
    $grandTotal = 0.0;
    $rowNo      = 1;

    foreach ($targetItems as $itemId) {
        $row = [
            'no'           => $rowNo++,
            'item_id'      => $itemId,
            'label'        => "Item-{$itemId}",
            'daily_totals' => [],
            'total'        => 0.0,
        ];

        // Iterate each day
        $current = $startDate;
        while ($current <= $endDate) {
            $sumStmt->execute(['item' => $itemId, 'date' => $current]);
            $daySum = (float)$sumStmt->fetchColumn();
            $row['daily_totals'][] = [
                'raw'       => $daySum,
                'formatted' => number_format($daySum),
            ];
            $row['total'] += $daySum;
            $grandTotal += $daySum;
            // next day
            $current = date("Y-m-d", strtotime("$current +1 day"));
        }

        // add formatted total
        $row['formatted_total'] = number_format($row['total']);
        $report[] = $row;
    }

    // Build response
    sendResponse('success', [
        'period'        => $period,
        'days_in_month' => $daysInMonth,
        'district'      => $hdr['district'] ?? 'UNKNOWN',
        'hc'            => $hdr['hc']       ?? 'UNKNOWN',
        'grand_total'   => [
            'raw'       => $grandTotal,
            'formatted' => number_format($grandTotal) . ' FRW',
        ],
        'rows'          => $report,
    ]);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
