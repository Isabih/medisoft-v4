<?php
class ClientModel
{
    private $db;

    public function __construct($pdo)
    {
        $this->db = $pdo;
    }

    public function getTodayService10Clients()
    {
        $sql = "
            SELECT 
                c.client_id AS code,
                p.beneficiary,
                c.time
            FROM clientts c
            INNER JOIN patients p 
                ON c.client_id = p.patient_id
            WHERE c.service_id = 10
              AND DATE(c.time) = CURDATE()
            ORDER BY c.time DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}