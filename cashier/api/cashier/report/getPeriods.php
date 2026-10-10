<?php
    // api/cashier/report/getPeriods.php
    require_once '../../../config/db.php';
    header('Content-Type: application/json');

    try {
        $stmt = $pdo->query("SELECT DISTINCT period FROM orders ORDER BY period DESC");
        $periods = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo json_encode(['status' => 'success', 'data' => $periods]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'data' => $e->getMessage()]);
        exit;
    }
?>
