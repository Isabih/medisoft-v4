<?php
class ClientServicesxModel {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getReport($service, $p1, $p2) {

        $sql = "SELECT DISTINCT 
                    o.client_id,
                    p.beneficiary,
                    p.sector,
                    p.cellule,
                    p.village,
                    p.sex,
                    p.age AS dob,
                    p.department_aff,
                    i.insurance,
                    o.service,
                    o.date
                FROM orders o
                JOIN patients p ON o.client_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE o.service = :service
                AND o.date BETWEEN :p1 AND :p2
                ORDER BY o.date";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(compact('service','p1','p2'));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countSex($service, $p1, $p2, $sex) {
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT o.client_id)
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            WHERE o.service=:service AND o.date BETWEEN :p1 AND :p2
            AND p.sex=:sex
        ");
        $stmt->execute(compact('service','p1','p2','sex'));
        return $stmt->fetchColumn();
    }

    public function countZone($service, $p1, $p2, $zone) {
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT o.client_id)
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            WHERE o.service=:service AND o.date BETWEEN :p1 AND :p2
            AND p.department_aff=:zone
        ");
        $stmt->execute(compact('service','p1','p2','zone'));
        return $stmt->fetchColumn();
    }
}