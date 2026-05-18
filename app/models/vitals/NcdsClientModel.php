<?php
// app/models/vitals/NcdsClientModel.php
class ClientModel
{
    private PDO $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    public function getTodayService10Clients(): array
    {
        $sql = "
            SELECT 
                c.client_id AS code,
                p.beneficiary,
                c.time
            FROM clientts c
            INNER JOIN patients p 
                ON p.patient_id = c.client_id
            WHERE c.service_id = :service_id
              AND DATE(c.time) = CURDATE()
            ORDER BY c.time DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':service_id' => 2
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getTodayServiceClients($service_id): array
    {
        // get age as a number like age = 10
        $sql = "SELECT 
                c.client_id AS code,
                p.beneficiary,
                c.time,
                p.age AS birth_date,
                TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age
            FROM clientts c
            INNER JOIN patients p 
                ON p.patient_id = c.client_id
            WHERE c.service_id = :service_id
              AND DATE(c.time) = CURDATE()
            ORDER BY c.time ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':service_id' => $service_id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }


}