<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

try {
    $client_id = $_GET['client_id'] ?? null;
    if (!$client_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'client_id is required']);
        exit;
    }

    $service   = $_GET['service']   ?? null;
    $date_from = $_GET['date_from'] ?? null;
    $date_to   = $_GET['date_to']   ?? null;
    $page      = max(1, (int)($_GET['page'] ?? 1));
    $per_page  = max(1, min(200, (int)($_GET['per_page'] ?? 50)));
    $offset    = ($page - 1) * $per_page;

    $database = new Database();
    $dbh = $database->connect();

    // Build WHERE clause
    $where = ["client_id = :client_id"];
    $params = [':client_id' => $client_id];

    if ($service) {
        $where[] = "service = :service";
        $params[':service'] = $service;
    }
    if ($date_from) {
        $where[] = "record_date >= :date_from";
        $params[':date_from'] = $date_from;
    }
    if ($date_to) {
        $where[] = "record_date <= :date_to";
        $params[':date_to'] = $date_to;
    }

    $whereSql = implode(' AND ', $where);

    // Count total
    $countSql = "SELECT COUNT(*) FROM maternal_records WHERE $whereSql";
    $stmt = $dbh->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    // Fetch data
    $sql = "SELECT * FROM maternal_records
            WHERE $whereSql
            ORDER BY COALESCE(created_at, record_date) DESC
            LIMIT :limit OFFSET :offset";
    $stmt = $dbh->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $rows,
        'page' => $page,
        'per_page' => $per_page,
        'total' => $total,
        'total_pages' => (int)ceil($total / $per_page)
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: '.$e->getMessage()]);
}
