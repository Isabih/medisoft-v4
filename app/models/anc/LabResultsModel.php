<?php
// app/models/anc/LabResultsModel.php

require_once __DIR__ . '/../../../link2.php';

class LabResultsModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->connect();
    }

    public function getLabResults($client_id, $date)
    {
        try {
            $query = "SELECT 
    lr.client_id,
    lr.exam_id,
    a.act AS exam_name,
    lr.pos_neg_result,
    lr.service,
    lr.exam,
    lr.comment,
    lr.date,
    lr.time,
    lr.lab_tech,
    lr.done,
    CASE 
        WHEN TRIM(o.item) = TRIM(a.act) THEN 1
        ELSE 0
    END AS service_check
FROM lab_results lr
LEFT JOIN acts a 
    ON lr.exam_id = a.act_id
LEFT JOIN orders o 
    ON lr.client_id = o.client_id 
   AND o.date = :date
WHERE lr.client_id = :client_id
ORDER BY lr.time DESC

            ";

            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':client_id' => $client_id,
                ':date' => $date
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Return error array to controller so API can respond JSON
            return ['error' => $e->getMessage()];
        }
    }
}