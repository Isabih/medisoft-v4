<?php
class ClientData
{
    private $conn;
    private $table = "ncds";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getVitalSignsWithNames($clientId, $date)
    {
        $query = "SELECT 
                cd.client_id, 
                cd.value, 
                cd.comment,
                cd.vitael_id, 
                v.vitael, 
                cd.date_admission,
                cd.date
              FROM ncds cd 
              LEFT JOIN vitael_sign v ON cd.vitael_id = v.id 
              WHERE cd.value IS NOT NULL 
                AND cd.client_id = :client_id
                AND DATE(cd.date) = :date";

        error_log("Running query for client_id=$clientId and date=$date");

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':date', $date); // Ensure format is 'YYYY-MM-DD'
        $stmt->execute();

        return $stmt;
    }
    public function getLabResultsForClient($clientId, $date)
    {
        $query = "SELECT 
                lr.pos_neg_result,lr.comment,
                lr.exam_id,
                lr.client_id,
                lr.date
              FROM lab_results lr
              WHERE lr.exam_id IN (119, 243, 296)
                AND lr.client_id = :client_id
                AND DATE(lr.date) = :date";

        error_log("Fetching lab results for client_id=$clientId on date=$date");

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':date', $date);
        $stmt->execute();

        return $stmt;
    }





    // public function getRaison()
    // {
    //     $query = "SELECT raison, date FROM ncds 
    //           WHERE raison IS NOT NULL AND client_id = :client_id AND date = :date";

    //     $stmt = $this->conn->prepare($query);
    // $stmt->bindParam(':client_id', $clientId);
    // $stmt->bindParam(':date', $date);
    //     $stmt->execute();
    //     return $stmt;
    // }
}