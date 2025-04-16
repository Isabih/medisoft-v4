<?php
require_once '../config/Database.php';

class EncounterModel {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->connect();
    }

    public function getEncounterData($date, $client_id) {
        $sql = "SELECT 
                em.encount_id AS main_encount_id,
                em.upid,
                em.client_id,
                em.date AS main_date,
                ep.encount_id AS med_encount_id,
                ep.source_id,
                o.item,
                o.quantity,
                o.time AS order_time,
                o.user,
                p.posologie,
                p.duration,
                pr.full_desc,
                pr.code
            FROM encounter_main em
            INNER JOIN encounter_patients ep 
                ON ep.client_id = em.client_id 
                AND ep.date = em.date 
                AND ep.type = 'medicine'
            INNER JOIN orders o 
                ON o.order_id = ep.source_id 
                AND o.client_id = em.client_id 
                AND o.date = em.date 
                AND o.type = 'med'
            LEFT JOIN posologies p 
                ON p.client_id = em.client_id 
                AND p.date = em.date 
                AND p.prod_id = o.item
            LEFT JOIN products pr 
                ON pr.prod_id = o.item
            WHERE em.rhie_status = 2 
            AND em.type = 'encountermedicine' AND em.date = '$date' AND em.client_id = $client_id
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
