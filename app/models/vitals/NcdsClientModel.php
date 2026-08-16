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

    /**
     * Search clients by code or name across ALL dates and ALL services.
     * Returns one row per patient with their most recent visit time.
     */
    public function searchClientsAnyDate(string $term, int $limit = 50): array
    {
        $sql = "SELECT
                c.client_id AS code,
                p.beneficiary,
                MAX(c.time) AS time,
                p.age AS birth_date,
                TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age
            FROM clientts c
            INNER JOIN patients p
                ON p.patient_id = c.client_id
            WHERE (c.client_id LIKE :term_code OR p.beneficiary LIKE :term_name)
            GROUP BY c.client_id, p.beneficiary, p.age
            ORDER BY MAX(c.time) DESC
            LIMIT " . (int) $limit;

        $like = '%' . $term . '%';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':term_code' => $like,
            ':term_name' => $like
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

}