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
        $query = "SELECT cd.client_id, cd.value, cd.comment, cd.vitael_id, v.vitael, cd.date_admission, cd.date 
        FROM ncds cd 
        LEFT JOIN vitael_sign v ON cd.vitael_id = v.id WHERE cd.client_id = :client_id AND DATE(cd.date) = :date AND cd.vitael_id NOT IN (11, 12, 1, 2)";

        error_log("Fetching non-pressure vitals for client_id=$clientId on $date");

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':date', $date);
        $stmt->execute();

        return $stmt;
    }
    public function getMonthlyVital17($clientId, $year)
    {
        $query = "SELECT cd.client_id, cd.value, cd.vitael_id, v.vitael, cd.date
        FROM ncds cd
        LEFT JOIN vitael_sign v ON cd.vitael_id = v.id
        WHERE cd.client_id = :client_id 
          AND cd.vitael_id = 17
          AND YEAR(cd.date) = :year
        ORDER BY cd.date
    ";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':year', $year, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }


    public function getVitalSignsPressureOnly($clientId, $month, $year)
    {
        $query = "SELECT cd.client_id, cd.value, cd.comment, cd.vitael_id, v.vitael, cd.date_admission, cd.date 
                  FROM ncds cd 
                  LEFT JOIN vitael_sign v ON cd.vitael_id = v.id 
                  WHERE cd.client_id = :client_id 
                    AND cd.vitael_id IN (11, 12, 16,1,2)
                    AND MONTH(cd.date) = :month 
                    AND YEAR(cd.date) = :year";

        error_log("Fetching pressure vitals for client_id=$clientId in $month/$year");

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':month', $month, PDO::PARAM_INT);
        $stmt->bindParam(':year', $year, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }
    public function getMonthlyTTTWithProducts($clientId, $month, $year)
    {
        $query = "SELECT 
        n1.client_id,
        n2.vitael_id,
        n1.date,
        n1.ttt,
        p.ncds,
        n2.value
        FROM ncds n1
        JOIN products p ON CAST(n1.ttt AS UNSIGNED) = p.prod_id
        LEFT JOIN ncds n2 
        ON n1.client_id = n2.client_id 
        AND DATE(n1.date) = DATE(n2.date)
        AND n2.value IS NOT NULL
        WHERE n1.client_id = :client_id
        AND n2.vitael_id = 19
        AND n1.ttt IS NOT NULL
        AND MONTH(n1.date) = :month
        AND YEAR(n1.date) = :year
        AND n2.value IN (1, 2, 3, 4);

    ";



        error_log("Fetching monthly TTT with product info for client_id=$clientId in $month/$year");

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':month', $month, PDO::PARAM_INT);
        $stmt->bindParam(':year', $year, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }



    // public function getLabResultsForClient($clientId, $date)
    // {
    //     $query = "SELECT lr.pos_neg_result,lr.comment,lr.exam_id,lr.client_id,lr.date FROM lab_results lr
    //               WHERE lr.exam_id IN (119, 243, 296, 17) AND lr.client_id = :client_id AND DATE(lr.date) = :date";

    //     error_log("Fetching lab results for client_id=$clientId on date=$date");

    //     $stmt = $this->conn->prepare($query);
    //     $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
    //     $stmt->bindParam(':date', $date);
    //     $stmt->execute();

    //     return $stmt;
    // }
    public function getLabResultsForClientWithWindow($clientId, $referenceDate)
    {
        $query = "
        SELECT 
            lr.pos_neg_result, lr.comment, lr.exam_id, lr.client_id, lr.date,
            n.mois
        FROM lab_results lr
        LEFT JOIN ncds n ON 
            n.client_id = lr.client_id 
            AND n.exam_id = lr.exam_id 
            AND DATE(n.date) = DATE(lr.date)
        WHERE lr.exam_id IN (119, 243, 296, 17) 
          AND lr.client_id = :client_id
    ";

        error_log("Fetching lab results with mois for client_id=$clientId before reference_date=$referenceDate");

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->execute();

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $validResults = [];

        $reference = new DateTime($referenceDate);

        foreach ($results as $result) {
            $examId = (int)$result['exam_id'];
            $resultDate = new DateTime($result['date']);

            // Determine required period in months
            $monthsWindow = in_array($examId, [119, 243, 296]) ? 6 : 3;

            // Calculate cutoff date
            $cutoff = (clone $reference)->modify("-{$monthsWindow} months");

            // Flag if within valid time window
            $result['within_window'] = ($resultDate >= $cutoff && $resultDate <= $reference);

            // Cast mois to int, default to 0 if missing or invalid
            $result['mois'] = isset($result['mois']) ? (int)$result['mois'] : 0;

            $validResults[] = $result;
        }

        return $validResults;
    }
}
