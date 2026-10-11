<?php
// models/MediplanReportModel.php
class MediplanReportModel {
    private $conn;
    private $table_orders = "orders";
    private $table_patients = "patients";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getOrdersByPeriod($period = null, $limit = 100) {
        $query = "SELECT 
                    o.order_id,
                    o.client_id,
                    o.type,
                    o.quantity,
                    o.unityp,
                    o.service,
                    o.period,
                    o.date,
                    o.status,
                    o.insured,
                    o.user,
                    p.nida,
                    p.insurance_code
                FROM " . $this->table_orders . " o
                JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                WHERE (:period IS NULL OR o.period = :period)
                ORDER BY o.time DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':period', $period);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    public function getOrdersByType($period = null, $type = null) {
        $query = "SELECT 
                    o.type,
                    COUNT(*) as order_count,
                    SUM(o.quantity) as total_quantity,
                    SUM(o.unityp) as total_unit_price,
                    SUM(o.quantity * o.unityp) as total_value,
                    AVG(o.unityp) as average_unit_price,
                    MIN(o.unityp) as min_unit_price,
                    MAX(o.unityp) as max_unit_price
                FROM " . $this->table_orders . " o
                WHERE (:period IS NULL OR o.period = :period)";
        
        if ($type) {
            $query .= " AND o.type = :type";
        }
        
        $query .= " GROUP BY o.type ORDER BY total_value DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':period', $period);
        if ($type) {
            $stmt->bindParam(':type', $type);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getOrdersSummary($period = null) {
        $query = "SELECT 
                    COUNT(*) as total_orders,
                    COUNT(DISTINCT o.client_id) as unique_patients,
                    COUNT(DISTINCT o.user) as unique_users,
                    SUM(o.quantity) as total_quantity,
                    SUM(o.quantity * o.unityp) as grand_total,
                    AVG(o.quantity * o.unityp) as average_order_value,
                    MIN(o.quantity * o.unityp) as min_order_value,
                    MAX(o.quantity * o.unityp) as max_order_value,
                    COUNT(CASE WHEN o.insured = 1 THEN 1 END) as insured_orders,
                    COUNT(CASE WHEN o.verified = 1 THEN 1 END) as verified_orders,
                    COUNT(CASE WHEN o.done = 1 THEN 1 END) as completed_orders,
                    COUNT(CASE WHEN o.deleted = 1 THEN 1 END) as deleted_orders
                FROM " . $this->table_orders . " o
                WHERE (:period IS NULL OR o.period = :period)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':period', $period);
        $stmt->execute();
        return $stmt;
    }

    public function getOrdersByDateRange($start_date, $end_date) {
        $query = "SELECT 
                    DATE(o.date) as order_date,
                    COUNT(*) as daily_orders,
                    SUM(o.quantity * o.unityp) as daily_total,
                    COUNT(DISTINCT o.client_id) as daily_patients
                FROM " . $this->table_orders . " o
                WHERE o.date BETWEEN :start_date AND :end_date
                GROUP BY DATE(o.date)
                ORDER BY DATE(o.date)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt;
    }

    public function searchOrders($search_term, $period = null, $limit = 50) {
        $query = "SELECT 
                    o.order_id,
                    o.client_id,
                    o.quantity,
                    o.unityp,
                    o.period,
                    o.date,
                    (o.quantity * o.unityp) as calculated_total
                FROM " . $this->table_orders . " o
                JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                WHERE (p.beneficiary LIKE :search_term 
                    OR p.nida LIKE :search_term 
                    OR o.item LIKE :search_term
                    OR o.voucher_no LIKE :search_term)";
        
        if ($period) {
            $query .= " AND o.period = :period";
        }
        
        $query .= " ORDER BY o.time DESC LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $search_param = '%' . $search_term . '%';
        $stmt->bindParam(':search_term', $search_param);
        if ($period) {
            $stmt->bindParam(':period', $period);
        }
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }
}