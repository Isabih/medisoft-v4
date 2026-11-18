<?php
// app/api/cashier/analysis/patients_by_user_api.php
// Distinct patients per receptionist, matching the exact "Receptionist"
// column shown on Souches -> RELEVE DE CAISSE (journal/souches_report.php,
// via SoucheReleveModel::fetchAllOrderLinesForDate): orders joined through
// receipts (not raw orders), same active/deleted/unityp/insured filters,
// same orders.user -> users.fullname resolution. Read-only, mirrors the
// defensive style of app/api/reports/dashboard_api.php.
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

$db = (new Database())->connect();

if (!$db) {
    echo json_encode(["status" => "error", "message" => "Database connection error"]);
    exit;
}

function isValidDate($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

$p1 = $_GET['p1'] ?? date('Y-m-01');
$p2 = $_GET['p2'] ?? date('Y-m-d');

if (!isValidDate($p1)) {
    $p1 = date('Y-m-01');
}
if (!isValidDate($p2)) {
    $p2 = date('Y-m-d');
}
if ($p1 > $p2) {
    [$p1, $p2] = [$p2, $p1];
}

$response = ["status" => "success", "range" => ["from" => $p1, "to" => $p2], "data" => []];

try {
    $sql = "SELECT COALESCE(u.fullname, 'Unassigned') AS receptionist, COUNT(DISTINCT r.client_id) AS cnt
            FROM orders o
            JOIN receipts r ON r.order_id = o.order_id
            JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN users u ON o.user = u.id
            WHERE r.receipt_date >= :p1 AND r.receipt_date < DATE_ADD(:p2, INTERVAL 1 DAY)
              AND r.active NOT IN (0,2)
              AND r.deleted = 0
              AND o.deleted = 0
              AND o.unityp > 0
              AND (
                    (p.insurance_id = 62 AND (o.insured = 1 OR o.insured = 0))
                    OR (p.insurance_id != 62 AND o.insured = 0)
                  )
            GROUP BY receptionist
            ORDER BY cnt DESC
            LIMIT 8";

    $stmt = $db->prepare($sql);
    $stmt->execute([':p1' => $p1, ':p2' => $p2]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $response['data'][] = ["receptionist" => $row['receptionist'], "count" => (int) $row['cnt']];
    }
} catch (PDOException $e) {
    // Leave data empty rather than failing the whole dashboard.
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
