<?php
// Reports Dashboard summary API.
// Aggregates data already used by the other report pages (clientts, patients,
// services, diag_client/diags, orders) into chart/KPI-ready JSON. Every query
// is wrapped so a missing table or bad param degrades to an empty result
// instead of breaking the whole dashboard.

header("Content-Type: application/json");

require_once __DIR__ . '/../../../link2.php';

$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
    echo json_encode(["status" => "error", "message" => "Database connection error"]);
    exit;
}

function isValidDate($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

$p1 = $_GET['p1'] ?? date('Y-m-d', strtotime('-6 days'));
$p2 = $_GET['p2'] ?? date('Y-m-d');

if (!isValidDate($p1)) {
    $p1 = date('Y-m-d', strtotime('-6 days'));
}
if (!isValidDate($p2)) {
    $p2 = date('Y-m-d');
}
if ($p1 > $p2) {
    [$p1, $p2] = [$p2, $p1];
}

function safeQuery($pdo, $sql, $params = [])
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

$response = [
    "status" => "success",
    "range" => ["from" => $p1, "to" => $p2],
    "total_visits" => 0,
    "total_patients" => 0,
    "lab_exams" => 0,
    "gender" => ["M" => 0, "F" => 0],
    "by_service" => [],
    "daily_trend" => [],
    "top_diagnoses" => [],
    "by_provider" => [],
    "insurance" => [],
];

// Sargable half-open date range, valid whether `date` is DATE or DATETIME.
$dateWhere = "date >= :p1 AND date < DATE_ADD(:p2, INTERVAL 1 DAY)";
$rangeParams = [':p1' => $p1, ':p2' => $p2];

// Total visits + distinct patients, from clientts (the real visit-creation table).
$row = safeQuery($pdo, "SELECT COUNT(*) AS cnt, COUNT(DISTINCT client_id) AS patients
                         FROM clientts
                         WHERE $dateWhere", $rangeParams);
if ($row) {
    $response['total_visits'] = (int) ($row[0]['cnt'] ?? 0);
    $response['total_patients'] = (int) ($row[0]['patients'] ?? 0);
}

// Gender split (sex = 1 is Male, everything else counted as Female — same
// convention already used by ReportconsxModel::fetchReport).
$rows = safeQuery($pdo, "SELECT p.sex, COUNT(*) AS cnt
                          FROM clientts c
                          JOIN patients p ON p.patient_id = c.client_id
                          WHERE c.$dateWhere
                          GROUP BY p.sex", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        if ((string) $r['sex'] === '1') {
            $response['gender']['M'] += (int) $r['cnt'];
        } else {
            $response['gender']['F'] += (int) $r['cnt'];
        }
    }
}

// Distinct patients by service.
$rows = safeQuery($pdo, "SELECT c.service_id, s.service AS service_name, COUNT(DISTINCT c.client_id) AS cnt
                          FROM clientts c
                          LEFT JOIN services s ON s.id = c.service_id
                          WHERE c.$dateWhere
                          GROUP BY c.service_id, s.service
                          ORDER BY cnt DESC", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['by_service'][] = [
            "service_id" => $r['service_id'],
            "service" => $r['service_name'] !== null && $r['service_name'] !== ''
                ? $r['service_name']
                : ('Service #' . $r['service_id']),
            "count" => (int) $r['cnt'],
        ];
    }
}

// Daily visit trend.
$rows = safeQuery($pdo, "SELECT DATE(date) AS d, COUNT(*) AS cnt
                          FROM clientts
                          WHERE $dateWhere
                          GROUP BY DATE(date)
                          ORDER BY d ASC", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['daily_trend'][] = ["date" => $r['d'], "count" => (int) $r['cnt']];
    }
}

// Top 5 diagnoses.
$rows = safeQuery($pdo, "SELECT d.english AS diagnosis, COUNT(*) AS cnt
                          FROM diag_client dc
                          JOIN diags d ON dc.diag_id = d.id
                          WHERE dc.deleted = 0 AND dc.$dateWhere
                          GROUP BY d.english
                          ORDER BY cnt DESC
                          LIMIT 5", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['top_diagnoses'][] = ["diagnosis" => $r['diagnosis'], "count" => (int) $r['cnt']];
    }
}

// Distinct patients received per user (staff member who logged the diagnosis
// in diag_client), top 8. Uses diag_client.user -> users.id, same FK
// convention as orders.user in ReportconsxModel.
$rows = safeQuery($pdo, "SELECT COALESCE(u.fullname, 'Unassigned') AS provider, COUNT(DISTINCT dc.client_id) AS cnt
                          FROM diag_client dc
                          LEFT JOIN users u ON dc.user = u.id
                          WHERE dc.deleted = 0 AND dc.$dateWhere
                          GROUP BY provider
                          ORDER BY cnt DESC
                          LIMIT 8", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['by_provider'][] = ["provider" => $r['provider'], "count" => (int) $r['cnt']];
    }
}

// Insurance breakdown (distinct patients seen in range).
$rows = safeQuery($pdo, "SELECT COALESCE(i.insurance, 'Unknown') AS insurance, COUNT(DISTINCT c.client_id) AS cnt
                          FROM clientts c
                          JOIN patients p ON p.patient_id = c.client_id
                          LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                          LEFT JOIN insurances i ON i.id = ip.insu_id
                          WHERE c.$dateWhere
                          GROUP BY insurance
                          ORDER BY cnt DESC", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['insurance'][] = ["insurance" => $r['insurance'], "count" => (int) $r['cnt']];
    }
}

// Lab exams ordered in range.
$row = safeQuery($pdo, "SELECT COUNT(*) AS cnt
                         FROM orders
                         WHERE type = 'laboratoire' AND deleted = 0 AND $dateWhere", $rangeParams);
if ($row) {
    $response['lab_exams'] = (int) ($row[0]['cnt'] ?? 0);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
