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

$serviceFilter = isset($_GET['service']) ? trim((string) $_GET['service']) : '';
if ($serviceFilter !== '') {
    $allowedServices = [
        'OPD',
        'Laboratory',
        'Pharmacy',
        'IMCI',
        'Maternity',
        'ANC',
        'Family Planning',
        'Mental Health',
        'NCDs Management',
        'IPD'
    ];
    if (!in_array($serviceFilter, $allowedServices, true)) {
        respond_json(400, [
            'status' => 'error',
            'message' => 'Invalid service filter.'
        ]);
    }
}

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

$serviceCase = "CASE
    WHEN LOWER(s.service) LIKE 'opd%' THEN 'OPD'
    WHEN LOWER(s.service) LIKE 'laboratory%' THEN 'Laboratory'
    WHEN LOWER(s.service) LIKE 'pharmacy%' THEN 'Pharmacy'
    WHEN LOWER(s.service) LIKE 'pcime%' OR LOWER(s.service) LIKE 'imci%' THEN 'IMCI'
    WHEN LOWER(s.service) LIKE 'maternity%' THEN 'Maternity'
    WHEN LOWER(s.service) LIKE 'cpn%' OR LOWER(s.service) LIKE 'anc%' THEN 'ANC'
    WHEN LOWER(s.service) LIKE 'pf%' OR LOWER(s.service) LIKE 'family planning%' THEN 'Family Planning'
    WHEN LOWER(s.service) LIKE 'mental health%' THEN 'Mental Health'
    WHEN LOWER(s.service) LIKE 'ncd%' THEN 'NCDs Management'
    WHEN LOWER(s.service) LIKE 'ipd%' OR LOWER(s.service) LIKE 'hospital%' THEN 'IPD'
    ELSE NULL
END";

try {
    $useRange = ($fromDate && $toDate) ? 1 : 0;
    $serviceStmt = $db->prepare(
        "SELECT
            {$serviceCase} AS service_group,
            COUNT(DISTINCT c.client_id) AS total_all,
            COUNT(DISTINCT CASE WHEN c.date = :today THEN c.client_id END) AS total_today,
            COUNT(DISTINCT CASE WHEN :use_range = 1 AND c.date BETWEEN :from_date AND :to_date THEN c.client_id END) AS total_range
         FROM clientts c
         INNER JOIN patients p ON p.patient_id = c.client_id
         LEFT JOIN services s ON s.id = c.service_id
         WHERE {$baseWhere}
         GROUP BY service_group
         HAVING service_group IS NOT NULL"
    );
    $serviceStmt->execute([
        ':today' => $today,
        ':use_range' => $useRange,
        ':from_date' => $fromDate ?? $today,
        ':to_date' => $toDate ?? $today
    ]);
    $rows = $serviceStmt->fetchAll();

    $serviceKeys = [
        'OPD',
        'Laboratory',
        'Pharmacy',
        'IMCI',
        'Maternity',
        'ANC',
        'Family Planning',
        'Mental Health',
        'NCDs Management',
        'IPD'
    ];
    $serviceStats = [];
    foreach ($serviceKeys as $key) {
        $serviceStats[$key] = [
            'service' => $key,
            'total_patients' => 0,
            'total_patients_today' => 0,
            'total_patients_range' => 0
        ];
    }
    foreach ($rows as $row) {
        $key = $row['service_group'];
        if (!isset($serviceStats[$key])) {
            continue;
        }
        $serviceStats[$key]['total_patients'] = (int) $row['total_all'];
        $serviceStats[$key]['total_patients_today'] = (int) $row['total_today'];
        $serviceStats[$key]['total_patients_range'] = (int) $row['total_range'];
    }
    if (!$useRange) {
        foreach ($serviceStats as $key => $stats) {
            $serviceStats[$key]['total_patients_range'] = $stats['total_patients'];
        }
    }

    $dateClause = '';
    $params = [];
    if ($fromDate && $toDate) {
        $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
        $params[':from_date'] = $fromDate;
        $params[':to_date'] = $toDate;
    }
    if ($serviceFilter !== '') {
        $dateClause .= " AND {$serviceCase} = :service_filter";
        $params[':service_filter'] = $serviceFilter;
    }

    $countStmt = $db->prepare(
        "SELECT COUNT(*) AS total_records
         FROM clientts c
         INNER JOIN patients p ON p.patient_id = c.client_id
         LEFT JOIN services s ON s.id = c.service_id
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
            {$serviceCase} AS service_group,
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
        'message' => 'Failed to load service metrics',
        'detail' => $e->getMessage()
    ]);
}

respond_json(200, [
    'status' => 'success',
    'filters' => [
        'from_date' => $fromDate,
        'to_date' => $toDate,
        'today' => $today,
        'service' => $serviceFilter !== '' ? $serviceFilter : null
    ],
    'services' => array_values($serviceStats),
    'records' => $records,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total_records' => $totalRecords,
        'total_pages' => $limit > 0 ? (int) ceil($totalRecords / $limit) : 0
    ]
]);
