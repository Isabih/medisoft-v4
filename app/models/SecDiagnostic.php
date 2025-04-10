<?php
require_once __DIR__ . '/../config/Database.php';

class SecDiagnostic
{
    private $db;

    public function __construct()
    {
        $database = new Database(true);  // Use PDO for the database connection
        $this->db = $database->connect();
    }

    public function insertdiagnostic($data)
    {
        $this->db->beginTransaction(); // Start a transaction

        try {
            // Insert into hospital

            $sql = "INSERT INTO diag_client_s (client_id , diag_id,  date, user, online, rhie_status) VALUES (:client_id, :diag_id,  :date, :user,:online,:rhie_status)";
            $stmt = $this->db->prepare($sql);
            // Bind parameters using PDO's named parameters
            $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':diag_id', $data['diag_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //9
            $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //12
            $stmt->bindParam(':online', $data['online'], PDO::PARAM_STR); //12
            $stmt->bindParam(':rhie_status', $data['rhie_status'], PDO::PARAM_STR); //12

            // Execute the query
            $stmt->execute();
            $id_diag = $this->db->lastInsertId();  // Get the last inserted ID

            // Commit the transaction
            $this->db->commit();

            return ['status' => 'success', 'diag_client_id' => $id_diag];
        } catch (Exception $e) {
            // Rollback the transaction in case of error
            $this->db->rollBack();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
    public function insertdiagnostics($data)
    {
        $this->db->beginTransaction(); // Start a transaction

        try {
            // Insert into hospital

            $sql = "INSERT INTO diag_client_s (client_id , diag_id,  date, user, online, rhie_status) VALUES (:client_id, :diag_id,  :date, :user,:online,:rhie_status)";
            $stmt = $this->db->prepare($sql);
            // Bind parameters using PDO's named parameters
            $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':diag_id', $data['diag_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //9
            $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //12
            $stmt->bindParam(':online', $data['online'], PDO::PARAM_STR); //12
            $stmt->bindParam(':rhie_status', $data['rhie_status'], PDO::PARAM_STR); //12

            // Execute the query
            $stmt->execute();
            $id_diag = $this->db->lastInsertId();  // Get the last inserted ID

            // Commit the transaction
            $this->db->commit();

            return ['status' => 'success', 'diag_client_id' => $id_diag];
        } catch (Exception $e) {
            // Rollback the transaction in case of error
            $this->db->rollBack();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getSecDiag($client_id, $date = null)
    {
        $sql = "SELECT d.diagnostic FROM diagnostic d JOIN diag_client_s dc ON d.id = dc.diag_id 
          WHERE dc.client_id = :client_id";

        if ($date) {
            $sql .= " AND dc.date = :date";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

        if ($date) {
            $stmt->bindParam(':date', $date, PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
    //update order all fields
    
}