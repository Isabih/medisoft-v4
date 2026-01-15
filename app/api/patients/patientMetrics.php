<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../../../link2.php';

function respond_json(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function normalize_date(?string $value, string $fieldName): ?string
{
    if ($value === null || $value === '') {
        return null;
    }

    $dt = DateTime::createFromFormat('Y-m-d', $value);
    if (!$dt || $dt->format('Y-m-d') !== $value) {
        respond_json(400, [
            'status' => 'error',
            'message' => "Invalid {$fieldName}. Expected YYYY-MM-DD."
        ]);
    }

    return $value;
}

function build_page_url(int $page): ?string
{
    if ($page < 1) {
        return null;
    }

    $host = $_SERVER['HTTP_HOST'] ?? '';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if ($host === '' || $uri === '') {
        return null;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? $uri;
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    $query['page'] = $page;
    $queryString = http_build_query($query);

    return $scheme . '://' . $host . $path . ($queryString !== '' ? '?' . $queryString : '');
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond_json(405, [
        'status' => 'error',
        'message' => 'Method not allowed'
    ]);
}

$fromDate = normalize_date($_GET['from_date'] ?? null, 'from_date');
$toDate = normalize_date($_GET['to_date'] ?? null, 'to_date');

if ($fromDate && !$toDate) {
    $toDate = $fromDate;
}
if ($toDate && !$fromDate) {
    $fromDate = $toDate;
}
if ($fromDate && $toDate && $fromDate > $toDate) {
    respond_json(400, [
        'status' => 'error',
        'message' => 'from_date must be earlier than or equal to to_date.'
    ]);
}

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$limit = 100;
$offset = ($page - 1) * $limit;

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    respond_json(500, [
        'status' => 'error',
        'message' => 'DB connection failed',
        'detail' => $e->getMessage()
    ]);
}

$today = date('Y-m-d');
$baseWhere = "c.discharge = 0 AND p.patient_id IS NOT NULL AND p.beneficiary IS NOT NULL AND p.beneficiary <> ''";

try {
    $totalsStmt = $db->prepare(
        "SELECT
            COUNT(DISTINCT c.client_id) AS total_all,
            COUNT(DISTINCT CASE WHEN c.date = :today THEN c.client_id END) AS total_today
         FROM clientts c
         INNER JOIN patients p ON p.patient_id = c.client_id
         WHERE {$baseWhere}"
    );
    $totalsStmt->execute([':today' => $today]);
    $totals = $totalsStmt->fetch() ?: ['total_all' => 0, 'total_today' => 0];

    $totalRange = (int) $totals['total_all'];
    if ($fromDate && $toDate) {
        $rangeStmt = $db->prepare(
            "SELECT COUNT(DISTINCT c.client_id) AS total_range
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             WHERE {$baseWhere} AND c.date BETWEEN :from_date AND :to_date"
        );
        $rangeStmt->execute([
            ':from_date' => $fromDate,
            ':to_date' => $toDate
        ]);
        $rangeRow = $rangeStmt->fetch();
        $totalRange = (int) ($rangeRow['total_range'] ?? 0);
    }

    $dateClause = '';
    $params = [];
    if ($fromDate && $toDate) {
        $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
        $params[':from_date'] = $fromDate;
        $params[':to_date'] = $toDate;
    }

    $countStmt = $db->prepare(
        "SELECT COUNT(*) AS total_records
         FROM clientts c
         INNER JOIN patients p ON p.patient_id = c.client_id
         WHERE {$baseWhere}{$dateClause}"
    );
    $countStmt->execute($params);
    $totalRecords = (int) ($countStmt->fetch()['total_records'] ?? 0);

    $listStmt = $db->prepare(
        "SELECT
            c.mouvement_id,
            c.client_id,
            p.beneficiary AS patient_name,
            c.service_id,
            s.service AS service_name,
            c.date
         FROM clientts c
         INNER JOIN patients p ON p.patient_id = c.client_id
         LEFT JOIN services s ON s.id = c.service_id
         WHERE {$baseWhere}{$dateClause}
         ORDER BY c.date DESC, c.time DESC, c.mouvement_id DESC
         LIMIT :limit OFFSET :offset"
    );

    foreach ($params as $key => $value) {
        $listStmt->bindValue($key, $value);
    }
    $listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $records = $listStmt->fetchAll();
} catch (Throwable $e) {
    respond_json(500, [
        'status' => 'error',
        'message' => 'Failed to load patient metrics',
        'detail' => $e->getMessage()
    ]);
}

$totalPages = $limit > 0 ? (int) ceil($totalRecords / $limit) : 0;
$nextPage = $page < $totalPages ? $page + 1 : null;
$prevPage = $page > 1 ? $page - 1 : null;

respond_json(200, [
    'status' => 'success',
    'filters' => [
        'from_date' => $fromDate,
        'to_date' => $toDate,
        'today' => $today
    ],
    'metrics' => [
        'total_patients_all' => (int) $totals['total_all'],
        'total_patients_today' => (int) $totals['total_today'],
        'total_patients_range' => (int) $totalRange
    ],
    'records' => $records,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total_records' => $totalRecords,
        'total_pages' => $totalPages,
        'next_page' => $nextPage,
        'prev_page' => $prevPage,
        'next_url' => $nextPage ? build_page_url($nextPage) : null,
        'prev_url' => $prevPage ? build_page_url($prevPage) : null
    ]
]);
