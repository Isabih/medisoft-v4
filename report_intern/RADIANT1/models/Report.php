<?php
class Report {
    private $conn;
    private $table_orders = "orders";
    private $table_patients = "patients";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getEdenCareData($period) {
       
                $query = "SELECT 
                                        p.patient_id, p.beneficiary, p.nida, p.age, p.sex, p.chef,
                                        SUM(CASE WHEN o.type = 'consultation' THEN (o.quantity * o.unityp) ELSE 0 END) as consultation,
                                        SUM(CASE WHEN o.type = 'laboratoire' THEN (o.quantity * o.unityp) ELSE 0 END) as laboratory,
                                        SUM(CASE WHEN o.type = 'med' THEN (o.quantity * o.unityp) ELSE 0 END) as drugs,
                                        SUM(CASE WHEN o.type = 'TM' THEN (o.quantity * o.unityp) ELSE 0 END) as ticket_moderateur
                                    FROM " . $this->table_orders . " o
                                    JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                                    GROUP BY p.patient_id, p.beneficiary, p.nida, p.age, p.sex, p.chef";

                $stmt = $this->conn->prepare($query);
                $stmt->execute();
                return $stmt;
    }

    public function getRadiantData($period) {

        $query = "SELECT 
                                p.patient_id, p.beneficiary, p.nida, p.age, p.sex, p.chef,
                                SUM(CASE WHEN o.type = 'consultation' THEN (o.quantity * o.unityp) ELSE 0 END) as consultation,
                                SUM(CASE WHEN o.type = 'laboratoire' THEN (o.quantity * o.unityp) ELSE 0 END) as laboratory,
                                SUM(CASE WHEN o.type = 'med' THEN (o.quantity * o.unityp) ELSE 0 END) as drugs,
                                SUM(CASE WHEN o.type = 'TM' THEN (o.quantity * o.unityp) ELSE 0 END) as ticket_moderateur
                            FROM " . $this->table_orders . " o
                            JOIN " . $this->table_patients . " p ON o.client_id = p.patient_id
                            WHERE p.insurance_id = 17
                            GROUP BY p.patient_id, p.beneficiary, p.nida, p.age, p.sex, p.chef";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}