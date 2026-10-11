<?php
/**
 * api/cashier/debts/getDebts.php
 *
 * Returns paginated list of outstanding debts (reste > 0), joining client location tables
 * to retrieve human-readable district/sector/cell/village names.
 * Uses GET parameters:
 *   - page      (int, default 1)
 *   - per_page  (int, default 7)
 *
 * Response JSON:
 * {
 *   "status":"success",
 *   "data":{
 *     "page":1,
 *     "per_page":7,
 *     "total_records":54,
 *     "total_pages":8,
 *     "records":[ { ... }, … ]
 *   }
 * }
 *
 * @package MedisoftV2\Api\Cashier\Debts
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/db.php';  // provides $pdo (PDO instance)

/**
 * Send JSON response and exit.
 *
 * @param string $status  'success' or 'error'
 * @param mixed  $data    payload or error message
 */
function sendResponse(string $status, $data): void {
    echo json_encode(['status' => $status, 'data' => $data]);
    exit;
}

// Only accept GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse('error', 'Invalid request method. Use GET.');
}

// Read and validate pagination parameters
$page     = isset($_GET['page'])      ? max(1, (int)$_GET['page'])           : 1;
$perPage  = isset($_GET['per_page'])  ? max(1, (int)$_GET['per_page'])        : 7;
$offset   = ($page - 1) * $perPage;

try {
    // 1) Count total outstanding debts
    $countStmt = $pdo->query("SELECT COUNT(*) FROM dettes2 WHERE reste > 0");
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages   = (int)ceil($totalRecords / $perPage);

    // 2) Fetch paginated debts with client and location joins
    $sql = <<<SQL
SELECT 
    d.dette_id,
    d.client_id,
    c.beneficiary,
    c.nida,
    c.tel,
    dist.district   AS district_name,
    sec.sector      AS sector_name,
    cel.cell        AS cell_name,
    vil.village     AS village_name,
    d.total,
    d.paid,
    d.reste,
    d.date          AS pdate
FROM dettes2 AS d
JOIN clients AS c ON d.client_id = c.client_id
LEFT JOIN districts_client AS dist ON c.district = dist.district_id
LEFT JOIN sectors_client   AS sec  ON c.sector   = sec.sector_id
LEFT JOIN cells_client     AS cel  ON c.cellule  = cel.cell_id
LEFT JOIN villages         AS vil  ON c.village  = vil.village_id
WHERE d.reste > 0
ORDER BY d.date DESC
LIMIT :offset, :per_page
SQL;

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue('offset',   $offset,    PDO::PARAM_INT);
    $stmt->bindValue('per_page', $perPage,   PDO::PARAM_INT);
    $stmt->execute();

    $records = [];
    $no = $offset + 1;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $records[] = [
            'no'          => $no++,
            'dette_id'    => (int)$row['dette_id'],
            'client_id'   => (int)$row['client_id'],
            'beneficiary' => $row['beneficiary'],
            'nida'        => $row['nida'],
            'tel'         => $row['tel'],
            'district'    => $row['district_name'] ?: 'N/A',
            'sector'      => $row['sector_name']   ?: 'N/A',
            'cell'        => $row['cell_name']     ?: 'N/A',
            'village'     => $row['village_name']  ?: 'N/A',
            'total'       => number_format($row['total'], 0, '.', ',') . ' FRW',
            'paid'        => number_format($row['paid'],  0, '.', ',') . ' FRW',
            'reste'       => number_format($row['reste'], 0, '.', ',') . ' FRW',
            'pdate'       => $row['pdate'],
        ];
    }

    // 3) Return paginated response
    sendResponse('success', [
        'page'          => $page,
        'per_page'      => $perPage,
        'total_records' => $totalRecords,
        'total_pages'   => $totalPages,
        'records'       => $records,
    ]);

} catch (PDOException $e) {
    sendResponse('error', 'Database error: ' . $e->getMessage());
}
