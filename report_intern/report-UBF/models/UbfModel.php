<?php
class UbfModel {
    private $conn;
    private $table_patients = "patients";
    private $table_orders = "orders";
    private $table_insurance_patients = "insurance_patients";
    private $table_insurances = "insurances";
    private $hasCategoryColumn = false;

    public function __construct($db) {
        $this->conn = $db;
        // detect category column existence
        try {
            $stmt = $this->conn->prepare("SHOW COLUMNS FROM " . $this->table_patients . " LIKE 'category'");
            $stmt->execute();
            $this->hasCategoryColumn = $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->hasCategoryColumn = false;
        }
    }

    public function getUBFData($period = null, $category = null) {
        $selectCols = [
            'p.patient_id',
            'p.beneficiary',
            'p.nida',
            'p.age',
            'p.sex',
            'p.chef',
            'p.insurance_code',
            'o.type',
            'o.quantity',
            'o.unityp',
            'o.insured',
            'o.item',
            'o.period',
            'ip.categorie as insurance_category',
            'i.insurance',
            '(o.quantity * o.unityp) as total_amount',
            '(o.quantity * o.unityp) * 0.15 as fifteen_percent',
            '(o.quantity * o.unityp) * 0.85 as eightyfive_percent'
        ];
        if ($this->hasCategoryColumn) {
            array_unshift($selectCols, 'p.category');
        }

        $query = "SELECT " . implode(",\n                    ", $selectCols) . "\n" .
                 "FROM " . $this->table_patients . " p\n" .
                 "INNER JOIN " . $this->table_orders . " o ON p.patient_id = o.client_id\n" .
                 "INNER JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id\n" .
                 "INNER JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id\n" .
                 "WHERE i.insurance = 'UBF'";

        if ($period) {
            $query .= " AND o.period = :period";
        }
        if ($category) {
            if (!$this->hasCategoryColumn) {
                throw new Exception("Category filter requested but 'category' column does not exist in patients table");
            }
            $query .= " AND p.category = :category";
        }

        $query .= " ORDER BY o.period DESC, p.patient_id";

        $stmt = $this->conn->prepare($query);
        if ($period) {
            $stmt->bindParam(':period', $period);
        }
        if ($category) {
            $stmt->bindParam(':category', $category);
        }

        $stmt->execute();
        return $stmt;
    }

    public function getUBFSummary($period = null) {
        $query = "SELECT 
                    COUNT(DISTINCT p.patient_id) as total_patients,
                    COUNT(o.id) as total_orders,
                    SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) as consultations,
                    SUM(CASE WHEN o.type = 'laboratoire' THEN 1 ELSE 0 END) as laboratoire,
                    SUM(CASE WHEN o.type = 'hospitalization' THEN 1 ELSE 0 END) as hospitalizations,
                    SUM(CASE WHEN o.type = 'soins' THEN 1 ELSE 0 END) as soins,
                    SUM(CASE WHEN o.type = 'ambulance' THEN 1 ELSE 0 END) as ambulance,
                    SUM(CASE WHEN o.type = 'consommable' THEN 1 ELSE 0 END) as consommable,
                    SUM(CASE WHEN o.type = 'med' THEN 1 ELSE 0 END) as med,
                    SUM(CASE WHEN o.type = 'TM' THEN 1 ELSE 0 END) as TM,
                    SUM(o.quantity * o.unityp) as total_amount,
                    GROUP_CONCAT(DISTINCT o.period) as available_periods
                  FROM " . $this->table_patients . " p
                  INNER JOIN " . $this->table_orders . " o ON p.patient_id = o.client_id
                  INNER JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                  INNER JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                  WHERE i.insurance = 'UBF'";

        if ($period) {
            $query .= " AND o.period = :period";
        }

        $stmt = $this->conn->prepare($query);
        if ($period) {
            $stmt->bindParam(':period', $period);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getUBFByCategory($period = null) {
        if (!$this->hasCategoryColumn) {
            throw new Exception("Cannot group by category: patients table does not have a 'category' column");
        }

        $query = "SELECT 
                    p.category,
                    COUNT(DISTINCT p.patient_id) as patient_count,
                    COUNT(o.id) as order_count,
                    SUM(o.quantity * o.unityp) as total_insured
                  FROM " . $this->table_patients . " p
                  INNER JOIN " . $this->table_orders . " o ON p.patient_id = o.client_id
                  INNER JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                  INNER JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                  WHERE i.insurance = 'UBF'";

        if ($period) {
            $query .= " AND o.period = :period";
        }

        $query .= "\n                  GROUP BY p.category";

        $stmt = $this->conn->prepare($query);
        if ($period) {
            $stmt->bindParam(':period', $period);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getUBFDetailedSummary($period = null) {
        $query = "SELECT 
                    SUM(o.quantity * o.unityp) as total_amount,
                    SUM(CASE WHEN o.type='consultation' THEN o.quantity * o.unityp ELSE 0 END) as consultation_total,
                    SUM(CASE WHEN o.type='laboratoire' THEN o.quantity * o.unityp ELSE 0 END) as laboratoire_total,
                    SUM(CASE WHEN o.type='hospitalization' THEN o.quantity * o.unityp ELSE 0 END) as hospitalization_total,
                    SUM(CASE WHEN o.type='soins' THEN o.quantity * o.unityp ELSE 0 END) as soins_total,
                    SUM(CASE WHEN o.type='ambulance' THEN o.quantity * o.unityp ELSE 0 END) as ambulance_total,
                    SUM(CASE WHEN o.type='consommable' THEN o.quantity * o.unityp ELSE 0 END) as consommable_total,
                    SUM(CASE WHEN o.type='med' THEN o.quantity * o.unityp ELSE 0 END) as med_total,
                    SUM(CASE WHEN o.type='TM' THEN o.quantity * o.unityp ELSE 0 END) as TM_total
                  FROM " . $this->table_patients . " p
                  INNER JOIN " . $this->table_orders . " o ON p.patient_id = o.client_id
                  INNER JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                  INNER JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                  WHERE i.insurance = 'UBF'";

        if ($period) {
            $query .= " AND o.period = :period";
        }

        $stmt = $this->conn->prepare($query);
        if ($period) {
            $stmt->bindParam(':period', $period);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getUBFByCategoryDetailed($period = null) {
        if (!$this->hasCategoryColumn) {
            throw new Exception("Cannot group by category: patients table does not have a 'category' column");
        }

        $query = "SELECT 
                    p.category,
                    COUNT(DISTINCT p.patient_id) as patient_count,
                    COUNT(o.id) as order_count,
                    SUM(CASE WHEN o.type='consultation' THEN o.quantity * o.unityp ELSE 0 END) as consultation_total,
                    SUM(CASE WHEN o.type='laboratoire' THEN o.quantity * o.unityp ELSE 0 END) as laboratoire_total,
                    SUM(CASE WHEN o.type='hospitalization' THEN o.quantity * o.unityp ELSE 0 END) as hospitalization_total,
                    SUM(CASE WHEN o.type='soins' THEN o.quantity * o.unityp ELSE 0 END) as soins_total,
                    SUM(CASE WHEN o.type='ambulance' THEN o.quantity * o.unityp ELSE 0 END) as ambulance_total,
                    SUM(CASE WHEN o.type='consommable' THEN o.quantity * o.unityp ELSE 0 END) as consommable_total,
                    SUM(CASE WHEN o.type='med' THEN o.quantity * o.unityp ELSE 0 END) as med_total,
                    SUM(CASE WHEN o.type='TM' THEN o.quantity * o.unityp ELSE 0 END) as TM_total,
                    SUM(o.quantity * o.unityp) as category_total,
                    SUM(o.quantity * o.unityp)*0.15 as fifteen_percent,
                    SUM(o.quantity * o.unityp)*0.85 as eightyfive_percent
                  FROM " . $this->table_patients . " p
                  INNER JOIN " . $this->table_orders . " o ON p.patient_id = o.client_id
                  INNER JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                  INNER JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                  WHERE i.insurance = 'UBF'";

        if ($period) {
            $query .= " AND o.period = :period";
        }

        $query .= "\n                  GROUP BY p.category";

        $stmt = $this->conn->prepare($query);
        if ($period) {
            $stmt->bindParam(':period', $period);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getUBFByPeriod($period = null) {
        $query = "SELECT 
                    o.period,
                    SUM(o.quantity * o.unityp) as daily_total,
                    SUM(o.quantity * o.unityp)*0.15 as daily_fifteen_percent,
                    SUM(o.quantity * o.unityp)*0.85 as daily_eightyfive_percent
                  FROM " . $this->table_patients . " p
                  INNER JOIN " . $this->table_orders . " o ON p.patient_id = o.client_id
                  INNER JOIN " . $this->table_insurance_patients . " ip ON p.insurance_id = ip.id
                  INNER JOIN " . $this->table_insurances . " i ON ip.insu_id = i.id
                  WHERE i.insurance = 'UBF'";

        if ($period) {
            $query .= " AND o.period = :period";
        }

        $query .= "\n                  GROUP BY o.period
                    ORDER BY o.period DESC";

        $stmt = $this->conn->prepare($query);
        if ($period) {
            $stmt->bindParam(':period', $period);
        }
        $stmt->execute();
        return $stmt;
    }
}
?>