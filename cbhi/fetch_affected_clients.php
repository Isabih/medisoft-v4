<?php
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
// Clear any existing output buffer
while (ob_get_level()) {
    ob_end_clean();
}

// Start output buffering to capture any output from include
ob_start();

include(__DIR__ . '/../link.php');

// Clear any output from the include
ob_end_clean();

header('Content-Type: application/json');

$error_type = mysqli_real_escape_string($link, $_GET['error_type']);
$affected_clients = [];

if ($error_type == 'missing_consultation') {
    $error_sql = "SELECT DISTINCT o.client_id, o.voucher_rssb
                  FROM orders o 
                  WHERE o.insured = 1 
                    AND o.deleted = 0
                  GROUP BY o.client_id
                  HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
                  LIMIT 100";
    $error_res = @mysqli_query($link, $error_sql);
    if ($error_res) {
        while ($row = mysqli_fetch_assoc($error_res)) {
            $affected_clients[] = [
                'client_id' => $row['client_id'],
                'voucher_rssb' => $row['voucher_rssb'] ?? ''
            ];
        }
    }
} elseif ($error_type == 'lab_without_request') {
    $lab_error_sql = "SELECT DISTINCT o.client_id, o.voucher_rssb
                      FROM orders o 
                      WHERE o.type = 'laboratoire'
                        AND o.insured = 1 
                        AND o.deleted = 0
                      GROUP BY o.client_id
                      HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
                      LIMIT 100";
    $lab_error_res = @mysqli_query($link, $lab_error_sql);
    if ($lab_error_res) {
        while ($row = mysqli_fetch_assoc($lab_error_res)) {
            $affected_clients[] = [
                'client_id' => $row['client_id'],
                'voucher_rssb' => $row['voucher_rssb'] ?? ''
            ];
        }
    }
} elseif ($error_type == 'duplicate_drugs') {
    $duplicate_drug_sql = "SELECT DISTINCT o.client_id, o.voucher_rssb
                          FROM orders o 
                          WHERE o.type = 'med'
                            AND o.insured = 1 
                            AND o.deleted = 0
                          GROUP BY o.client_id, o.item
                          HAVING COUNT(*) > 1
                          LIMIT 100";
    $duplicate_drug_res = @mysqli_query($link, $duplicate_drug_sql);
    if ($duplicate_drug_res) {
        $duplicate_seen = [];
        while ($row = mysqli_fetch_assoc($duplicate_drug_res)) {
            $client_id = $row['client_id'];
            if (!isset($duplicate_seen[$client_id])) {
                $duplicate_seen[$client_id] = true;
                $affected_clients[] = [
                    'client_id' => $client_id,
                    'voucher_rssb' => $row['voucher_rssb'] ?? ''
                ];
            }
        }
    }
}

echo json_encode(['success' => true, 'affected_clients' => $affected_clients]);
