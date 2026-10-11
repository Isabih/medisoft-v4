<?php
// models/EdenReportModel.php
class EdenReportModel {
    private $conn;
    private $table_orders = "orders";
    private $table_patients = "patients";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function EdenReportModel($period) {
        $query = "SELECT 
            p.patient_id, p.beneficiary as beneficiary_names, p.nida as beneficiary_affiliation_number, 
            p.age as beneficiary_age, p.sex as beneficiary_sex, p.chef as phone_number,
            SUM(CASE WHEN o.type = 'consultation' THEN (o.quantity * o.unityp) ELSE 0 END) as consultation,
            SUM(CASE WHEN o.type = 'laboratoire' THEN (o.quantity * o.unityp) ELSE 0 END) as laboratory,
            SUM(CASE WHEN o.type = 'imaging' THEN (o.quantity * o.unityp) ELSE 0 END) as imaging,
            SUM(CASE WHEN o.type = 'hospitalization' THEN (o.quantity * o.unityp) ELSE 0 END) as hospitalization,
            SUM(CASE WHEN o.type = 'procedure' THEN (o.quantity * o.unityp) ELSE 0 END) as procedures,
            SUM(CASE WHEN o.type = 'med' THEN (o.quantity * o.unityp) ELSE 0 END) as medicines
        FROM " . $this->table_orders . " o
        JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id";
        
        if ($period) {
            $query .= " WHERE o.period = :period";
        }
        $query .= " GROUP BY p.patient_id, p.beneficiary, p.nida, p.age, p.sex, p.chef";
        
        $stmt = $this->conn->prepare($query);
        if ($period) $stmt->bindParam(':period', $period);
        $stmt->execute();
        
        return $this->calculateVoucherTotals($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function calculateVoucherTotals(array $rows) {
        $grand = [
            'consultation' => 0, 'laboratory' => 0, 'imaging' => 0,
            'hospitalization' => 0, 'procedures' => 0, 'medicines' => 0,
            'total_100' => 0, 'total_15_pct' => 0, 'total_85_pct' => 0
        ];

        foreach ($rows as &$row) {
            $row_total = $row['consultation'] + $row['laboratory'] + $row['imaging'] + 
                         $row['hospitalization'] + $row['procedures'] + $row['medicines'];
            
            $row['total_amount_100'] = $row_total;
            $row['share_15_pct'] = $row_total * 0.15;
            $row['share_85_pct'] = $row_total * 0.85;

            foreach (array_keys($grand) as $key) {
                $grand[$key] += $row[$key] ?? 0;
            }
        }
        return ['data' => $rows, 'footer' => $grand];
    }
}