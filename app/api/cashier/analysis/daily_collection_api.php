<?php
// app/api/cashier/analysis/daily_collection_api.php
// Day-by-day "cash collected" totals for a date range, using the exact same
// computation as PaidItemReportModel::incomeDetails() (MUSA ambulance halved,
// debt-paying clients excluded, same receipt/order filters) — just grouped by
// day instead of by item, so it sums back to the same musa_total the Paid
// Item Report / Review dashboard KPI cards already show.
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

$p1 = $_GET['p1'] ?? date('Y-m-d', strtotime('-2 months', strtotime(date('Y-m-01'))));
$p2 = $_GET['p2'] ?? date('Y-m-d');

if (!isValidDate($p1)) {
    $p1 = date('Y-m-d', strtotime('-2 months', strtotime(date('Y-m-01'))));
}
if (!isValidDate($p2)) {
    $p2 = date('Y-m-d');
}
if ($p1 > $p2) {
    [$p1, $p2] = [$p2, $p1];
}

$response = ["status" => "success", "range" => ["from" => $p1, "to" => $p2], "data" => []];

try {
    // Same range-wide debt-client exclusion as incomeDetails().
    $stDebt = $db->prepare("SELECT DISTINCT client_id FROM dettes2 WHERE date BETWEEN :p1 AND :p2");
    $stDebt->execute([':p1' => $p1, ':p2' => $p2]);
    $debtIds = $stDebt->fetchAll(PDO::FETCH_COLUMN);

    $sql = "SELECT DATE(o.date) AS day,
                   SUM(
                       CASE
                           WHEN i.insurance = 'MUSA' AND o.type = 'ambulance'
                           THEN (o.quantity * o.unityp) / 10
                           ELSE (o.quantity * o.unityp)
                       END
                   ) AS total
            FROM orders o
            JOIN receipts r ON o.order_id = r.order_id
            JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.date BETWEEN :p1 AND :p2
              AND r.active NOT IN (0,2)
              AND o.deleted = 0
              AND r.deleted = 0
              AND ((p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0)
                   OR (p.insurance_id != 62 AND o.insured = 0))
              AND o.type NOT IN ('debts')";

    $params = [':p1' => $p1, ':p2' => $p2];

    if (!empty($debtIds)) {
        $placeholders = [];
        foreach ($debtIds as $k => $id) {
            $ph = ":c$k";
            $placeholders[] = $ph;
            $params[$ph] = $id;
        }
        $sql .= " AND o.client_id NOT IN (" . implode(',', $placeholders) . ")";
    }

    $sql .= " GROUP BY DATE(o.date) ORDER BY day";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $response['data'][] = ["date" => $row['day'], "total" => (float) $row['total']];
    }
} catch (PDOException $e) {
    // Leave data empty rather than failing the whole dashboard.
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
