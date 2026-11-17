<?php
/**
 * Reception Existing Patients list / search.
 *
 * Fixes:
 * - PDO ATTR_EMULATE_PREPARES=false forbids reusing one named placeholder (:any)
 *   three times — that raised HY093 and left the Existing tab empty.
 * - An empty search no longer runs LIKE '%' across the whole table (very slow);
 *   it lists the newest patients with a simple ORDER BY + LIMIT.
 */
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../models/Patient.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['status' => 'error', 'message' => 'GET only']);
    exit;
}

$any = trim((string) ($_GET['any'] ?? ''));
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$limit = isset($_GET['limit']) ? min(200, max(1, (int) $_GET['limit'])) : 30;
$offset = ($page - 1) * $limit;

try {
    $db = new Database();
    $conn = $db->connect();

    $select = "SELECT p.patient_id, p.nida, p.beneficiary, p.chef,
                      TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age, p.age AS birth_date,
                      CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, p.tel, i.insurance, u.upid
               FROM patients p
               LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
               LEFT JOIN insurances i ON ip.insu_id = i.id
               LEFT JOIN upid_patients u ON p.patient_id = u.patient_id";

    if ($any === '') {
        // Newest-first page without scanning joins for the whole table.
        $stmt = $conn->prepare(
            "SELECT p.patient_id, p.nida, p.beneficiary, p.chef,
                    TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age, p.age AS birth_date,
                    CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex, p.tel, i.insurance, u.upid
             FROM (
               SELECT patient_id FROM patients ORDER BY patient_id DESC LIMIT :limit OFFSET :offset
             ) x
             INNER JOIN patients p ON p.patient_id = x.patient_id
             LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
             LEFT JOIN insurances i ON ip.insu_id = i.id
             LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
             ORDER BY p.patient_id DESC"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $client_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalCount = (int) $conn->query('SELECT COUNT(*) FROM patients')->fetchColumn();
    } else {
        $searchTerm = '%' . $any . '%';
        $where = ' WHERE (u.upid LIKE :q1 OR p.nida LIKE :q2 OR p.beneficiary LIKE :q3)';
        $stmt = $conn->prepare($select . $where . ' ORDER BY p.patient_id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':q1', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':q2', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':q3', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $client_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $conn->prepare(
            'SELECT COUNT(*) AS total FROM patients p
             LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
             WHERE (u.upid LIKE :q1 OR p.nida LIKE :q2 OR p.beneficiary LIKE :q3)'
        );
        $countStmt->bindValue(':q1', $searchTerm, PDO::PARAM_STR);
        $countStmt->bindValue(':q2', $searchTerm, PDO::PARAM_STR);
        $countStmt->bindValue(':q3', $searchTerm, PDO::PARAM_STR);
        $countStmt->execute();
        $totalCount = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    }

    if ($client_data) {
        echo json_encode([
            'status' => 'success',
            'data' => $client_data,
            'pagination' => [
                'current_page' => $page,
                'limit' => $limit,
                'total_records' => $totalCount,
                'total_pages' => (int) ceil($totalCount / max(1, $limit)),
            ],
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No clients found : use NIDA / UPID or NAME...']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
