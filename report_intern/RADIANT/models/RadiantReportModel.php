<?php
class RadiantReportModel {
    private $conn;
    private $table_orders = "orders";
    private $table_patients = "patients";
    private $table_insurances = "insurances";
    private $table_insurance_patients = "insurance_patients";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getRadiantOrders($period = null, $limit = 100) {
        $query = "SELECT 
                    o.order_id,
                    o.client_id,
                    o.voucher_no,
                    o.voucher_rssb,
                    o.item,
                    o.type,
                    o.quantity,
                    o.unityp,
                    o.cases,
                    o.service,
                    o.time,
                    o.period,
                    o.date,
                    o.status,
                    o.insured,
                    o.user,
                    o.verified,
                    o.total,
                    o.done,
                    o.printed,
                    o.verifier,
                    o.checked,
                    o.cache,
                    o.mutuel,
                    o.rhie_status,
                    o.discharge,
                    o.deleted,
                    o.deleted_at,
                    p.beneficiary,
                    p.nida,
                    p.age,
                    p.sex,
                    p.chef,
                    p.insurance_code,
                    i.insurance,
                    ip.categorie,
                    (o.quantity * o.unityp) as calculated_total
                FROM " . $this->table_orders . " o
                JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                WHERE i.insurance = 'RADIANT'
                AND (:period IS NULL OR o.period = :period)
                ORDER BY o.time DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':period', $period);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    public function getRadiantOrdersByType($period = null) {
        $query = "SELECT 
                    o.type,
                    COUNT(*) as order_count,
                    SUM(o.quantity) as total_quantity,
                    SUM(o.unityp) as total_unit_price,
                    SUM(o.quantity * o.unityp) as total_value,
                    AVG(o.unityp) as average_unit_price,
                    MIN(o.unityp) as min_unit_price,
                    MAX(o.unityp) as max_unit_price,
                    COUNT(DISTINCT o.client_id) as unique_patients
                FROM " . $this->table_orders . " o
                JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                WHERE i.insurance = 'RADIANT'
                AND (:period IS NULL OR o.period = :period)
                GROUP BY o.type
                ORDER BY total_value DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':period', $period);
        $stmt->execute();
        return $stmt;
    }

    public function getRadiantOrdersSummary($period = null) {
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
                JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                WHERE i.insurance = 'RADIANT'
                AND (:period IS NULL OR o.period = :period)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':period', $period);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRadiantOrdersByDateRange($start_date, $end_date) {
        $query = "SELECT 
                    DATE(o.date) as order_date,
                    COUNT(*) as daily_orders,
                    SUM(o.quantity * o.unityp) as daily_total,
                    COUNT(DISTINCT o.client_id) as daily_patients,
                    COUNT(DISTINCT o.user) as daily_users
                FROM " . $this->table_orders . " o
                JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                WHERE i.insurance = 'RADIANT'
                AND o.date BETWEEN :start_date AND :end_date
                GROUP BY DATE(o.date)
                ORDER BY DATE(o.date)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt;
    }

    public function getRadiantPatientOrders($patient_id, $period = null) {
        $query = "SELECT 
                    o.order_id,
                    o.item,
                    o.type,
                    o.quantity,
                    o.unityp,
                    o.period,
                    o.date,
                    o.status,
                    (o.quantity * o.unityp) as calculated_total
                FROM " . $this->table_orders . " o
                JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                WHERE i.insurance = 'RADIANT'
                AND o.client_id = :patient_id
                AND (:period IS NULL OR o.period = :period)
                ORDER BY o.date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':patient_id', $patient_id);
        $stmt->bindParam(':period', $period);
        $stmt->execute();
        return $stmt;
    }
}