<?php
// app/models/plaintes/PlainteModel.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

class PlainteModel
{

    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // autocomplete
    public function fetchPlaintes($search)
    {
        $sql = "SELECT DISTINCT plainte 
                FROM plaintes 
                WHERE LOWER(plainte) LIKE :s 
                ORDER BY plainte ASC 
                LIMIT 10";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':s' => "%$search%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // get initial plaintes
    public function getInitial($client_id, $date, $vital_id)
    {
        // if ($service == 10) {

        // $sql = "SELECT DISTINCT p.plainte
        //         FROM ncds nc
        //         LEFT JOIN plaintes p ON nc.value = p.id
        //         WHERE nc.client_id = :c
        //           AND nc.date = :d
        //           AND nc.vitael_id = :v
        //         ORDER BY p.plainte ASC";

        // $stmt = $this->conn->prepare($sql);
        // $stmt->execute([
        //     ':c' => $client_id,
        //     ':d' => $date,
        //     ':v' => $vital_id
        // ]);

        // $data = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // // fallback to vital_sign if nothing
        // if (!empty($data)) {
        //     return $data;
        // }
        // }
        $sql = "SELECT DISTINCT p.plainte
                FROM vital_sign vs
                LEFT JOIN plaintes p ON vs.value = p.id
                WHERE vs.patient_id = :c 
                  AND vs.date = :d 
                  AND vs.vital_id = :v
                ORDER BY p.plainte ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':c' => $client_id,
            ':d' => $date,
            ':v' => $vital_id
        ]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // create plainte if not exists — FIXED
    public function createPlaintesIfNotExists($comment)
    {

        // VALIDATION
        if ($comment === null || trim($comment) === "") {
            throw new Exception("Plainte (comment) cannot be NULL or empty");
        }

        // First check if exists
        $stmt = $this->conn->prepare("SELECT id FROM plaintes WHERE plainte = :p");
        $stmt->execute([':p' => trim($comment)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return $row['id'];
        }

        // Insert new plainte
        $stmt = $this->conn->prepare("INSERT INTO plaintes (plainte) VALUES (:p)");
        $stmt->execute([':p' => trim($comment)]);

        return $this->conn->lastInsertId();
    }

    // insert vital sign
    public function insertVitalSign($client_id, $date, $vital_id, $service, $value, $user)
    {
        $sql = "INSERT IGNORE INTO vital_sign 
                (patient_id, date, vital_id, service, value, user_id) 
                VALUES (:c, :d, :vital, :s, :val, :u)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':c' => $client_id,
            ':d' => $date,
            ':vital' => $vital_id,
            ':s' => $service,
            ':val' => $value,  // this must be plainte_id
            ':u' => $user
        ]);
    }

    // delete
    public function deleteVitalSign($client_id, $date, $vital_id, $service, $value)
    {
        $sql = "DELETE FROM vital_sign 
                WHERE patient_id = :c 
                  AND date = :d 
                  AND vital_id = :v 
                  AND service = :s 
                  AND value = :val";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':c' => $client_id,
            ':d' => $date,
            ':v' => $vital_id,
            ':s' => $service,
            ':val' => $value
        ]);
    }
}
