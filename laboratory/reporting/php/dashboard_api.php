<?php
/**
 * Laboratory dashboard summary API.
 *
 * Aggregates the tables the lab reporting pages already read - lab_results,
 * orders (type='laboratoire') and acts - into KPI/chart-ready JSON.
 *
 * Definitions are taken from the existing pages rather than invented, so the
 * dashboard agrees with the lists a user can open next to it:
 *   - "pending" is orders.done = 0 AND orders.discharge = 0, the same test
 *     manage_pending_result.php uses for its pending count.
 *   - a result's polarity comes from lab_results.pos_neg_result, decoded the
 *     same way exam_result() in php/manage_exam.php decodes it:
 *     '1' positive, '3' negative, anything else a free-text/other result.
 *
 * Every query goes through safeQuery(), so a missing table or column degrades
 * that one card to zero instead of taking the page down.
 */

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

$p1 = $_GET['p1'] ?? date('Y-m-d', strtotime('-29 days'));
$p2 = $_GET['p2'] ?? date('Y-m-d');

if (!isValidDate($p1)) {
    $p1 = date('Y-m-d', strtotime('-29 days'));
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

/**
 * Half-open range, so it is correct whether `date` is DATE or DATETIME, and
 * stays sargable (no function wrapped around the column).
 */
function dateWhere($alias = '')
{
    $c = $alias === '' ? 'date' : $alias . '.date';
    return "$c >= :p1 AND $c < DATE_ADD(:p2, INTERVAL 1 DAY)";
}

$rangeParams = [':p1' => $p1, ':p2' => $p2];

$response = [
    "status" => "success",
    "range" => ["from" => $p1, "to" => $p2],
    "exams_ordered" => 0,
    "results_recorded" => 0,
    "pending" => 0,
    "patients_tested" => 0,
    "positivity_rate" => null,
    "result_breakdown" => ["positive" => 0, "negative" => 0, "other" => 0],
    "daily_trend" => [],
    "top_exams" => [],
    "by_lab_tech" => [],
    "by_clinician" => [],
];

// --- KPI: lab exams ordered -------------------------------------------------
$row = safeQuery($pdo, "SELECT COUNT(*) AS cnt
                        FROM orders
                        WHERE type = 'laboratoire' AND deleted = 0 AND " . dateWhere(), $rangeParams);
if ($row) {
    $response['exams_ordered'] = (int) ($row[0]['cnt'] ?? 0);
}

// --- KPI: results recorded + patients tested --------------------------------
$row = safeQuery($pdo, "SELECT COUNT(*) AS cnt, COUNT(DISTINCT client_id) AS patients
                        FROM lab_results
                        WHERE " . dateWhere(), $rangeParams);
if ($row) {
    $response['results_recorded'] = (int) ($row[0]['cnt'] ?? 0);
    $response['patients_tested'] = (int) ($row[0]['patients'] ?? 0);
}

// --- KPI: still pending -----------------------------------------------------
$row = safeQuery($pdo, "SELECT COUNT(*) AS cnt
                        FROM orders
                        WHERE type = 'laboratoire' AND done = 0 AND discharge = 0 AND " . dateWhere(), $rangeParams);
if ($row) {
    $response['pending'] = (int) ($row[0]['cnt'] ?? 0);
}

// --- Result polarity breakdown ---------------------------------------------
$rows = safeQuery($pdo, "SELECT pos_neg_result, COUNT(*) AS cnt
                         FROM lab_results
                         WHERE " . dateWhere() . "
                         GROUP BY pos_neg_result", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $code = (string) $r['pos_neg_result'];
        if ($code === '1') {
            $response['result_breakdown']['positive'] += (int) $r['cnt'];
        } elseif ($code === '3') {
            $response['result_breakdown']['negative'] += (int) $r['cnt'];
        } else {
            $response['result_breakdown']['other'] += (int) $r['cnt'];
        }
    }
}

// Positivity is only meaningful over results that are actually positive or
// negative - free-text results have no polarity, so they are excluded from the
// denominator rather than silently counted as negative.
$conclusive = $response['result_breakdown']['positive'] + $response['result_breakdown']['negative'];
if ($conclusive > 0) {
    $response['positivity_rate'] = round(($response['result_breakdown']['positive'] / $conclusive) * 100, 1);
}

// --- Daily trend: ordered vs resulted ---------------------------------------
$byDay = [];

$rows = safeQuery($pdo, "SELECT DATE(date) AS d, COUNT(*) AS cnt
                         FROM orders
                         WHERE type = 'laboratoire' AND deleted = 0 AND " . dateWhere() . "
                         GROUP BY DATE(date)", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $byDay[$r['d']]['ordered'] = (int) $r['cnt'];
    }
}

$rows = safeQuery($pdo, "SELECT DATE(date) AS d, COUNT(*) AS cnt
                         FROM lab_results
                         WHERE " . dateWhere() . "
                         GROUP BY DATE(date)", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $byDay[$r['d']]['resulted'] = (int) $r['cnt'];
    }
}

ksort($byDay);
foreach ($byDay as $d => $counts) {
    $response['daily_trend'][] = [
        "date" => $d,
        "ordered" => (int) ($counts['ordered'] ?? 0),
        "resulted" => (int) ($counts['resulted'] ?? 0),
    ];
}

// --- Top exams by result volume ---------------------------------------------
$rows = safeQuery($pdo, "SELECT a.act AS exam, COUNT(*) AS cnt
                         FROM lab_results lr
                         JOIN acts a ON a.act_id = lr.exam_id
                         WHERE " . dateWhere('lr') . "
                         GROUP BY a.act
                         ORDER BY cnt DESC
                         LIMIT 10", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['top_exams'][] = ["exam" => $r['exam'], "count" => (int) $r['cnt']];
    }
}

// --- Workload by lab technician ---------------------------------------------
$rows = safeQuery($pdo, "SELECT COALESCE(u.fullname, 'Unassigned') AS person, COUNT(*) AS cnt
                         FROM lab_results lr
                         LEFT JOIN users u ON u.id = lr.lab_tech
                         WHERE " . dateWhere('lr') . "
                         GROUP BY person
                         ORDER BY cnt DESC
                         LIMIT 8", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['by_lab_tech'][] = ["person" => $r['person'], "count" => (int) $r['cnt']];
    }
}

// --- Requesting clinicians ---------------------------------------------------
$rows = safeQuery($pdo, "SELECT COALESCE(u.fullname, 'Unassigned') AS person, COUNT(*) AS cnt
                         FROM orders o
                         LEFT JOIN users u ON u.id = o.user
                         WHERE o.type = 'laboratoire' AND o.deleted = 0 AND " . dateWhere('o') . "
                         GROUP BY person
                         ORDER BY cnt DESC
                         LIMIT 8", $rangeParams);
if ($rows) {
    foreach ($rows as $r) {
        $response['by_clinician'][] = ["person" => $r['person'], "count" => (int) $r['cnt']];
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
