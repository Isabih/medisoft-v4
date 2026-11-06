<?php
require_once __DIR__ . '/../config/Database.php';
session_start(); // Start the session
class Diagnostic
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
            // number columns must get numbers: a strict MySQL (Ubuntu) refuses '' or text such as 'finished' for an int column
            $num = function ($v) {
                return is_numeric($v) ? (int) $v : 0;
            };
            $data['diag_id'] = $num($data['diag_id'] ?? 0);
            $data['service'] = $num($data['service'] ?? 0);
            $data['rhie_status'] = $num($data['rhie_status'] ?? 0);
            $diag_sec = $num($data['diag_id_sec'] ?? 0);
            $ref = $data['ref'] ?? ''; // Default value for ref if not provided
            $user = $_SESSION['name'] ?? ''; // session user name
            $user_id = $_SESSION['user_id'] ?? ''; // Default value for user if not provided
            $time = date('Y-m-d H:i:s'); // Get the current time
            $sql = "INSERT INTO diag_client (client_id , diag_id, diag_id_sec, date, time, ref,user, rhie_status, service) VALUES (:client_id, :diag_id, :diag_id_sec, :date, :time, :ref,:user,:rhie_status,:service)";
            $stmt = $this->db->prepare($sql);
            // Bind parameters using PDO's named parameters
            $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':diag_id', $data['diag_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':diag_id_sec', $diag_sec, PDO::PARAM_STR); //5
            $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //9
            $stmt->bindParam(':time', $time, PDO::PARAM_STR); //9
            $stmt->bindParam(':ref', $ref, PDO::PARAM_STR); //7
            $stmt->bindParam(':user', $user_id, PDO::PARAM_INT); //12
            $stmt->bindParam(':rhie_status', $data['rhie_status'], PDO::PARAM_STR); //12
            $stmt->bindParam(':service', $data['service'], PDO::PARAM_INT); //12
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
    public function updateDiagnostic($data)
    {
        $this->db->beginTransaction();

        try {
            $sql = "UPDATE diag_client SET deleted = 1, deleted_at = NOW() WHERE client_id = :client_id AND id = :diag_id AND date = :date";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT);
            $stmt->bindParam(':diag_id', $data['diag_id'], PDO::PARAM_INT);
            $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR);
            $stmt->execute();

            $this->db->commit();
            return ['status' => 'success', 'message' => 'Diagnostic updated successfully'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
    public function insertdiagnostics($data)
    {
        $this->db->beginTransaction(); // Start a transaction

        try {
            $user_id = $_SESSION['user_id'] ?? '';

            $sql = "INSERT INTO diag_client (client_id , diag_id, diag_id_sec, date, ref,user, online, rhie_status) VALUES (:client_id, :diag_id, :diag_id_sec, :date, :ref,:user,:online,:rhie_status)";
            $stmt = $this->db->prepare($sql);
            // Bind parameters using PDO's named parameters
            $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':diag_id', $data['diag_id'], PDO::PARAM_INT); //1
            $stmt->bindParam(':diag_id_sec', $data['diag_id_sec'], PDO::PARAM_STR); //5
            $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //9
            $stmt->bindParam(':ref', $data['ref'], PDO::PARAM_STR); //7
            $stmt->bindParam(':user', $user_id, PDO::PARAM_INT); //12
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

    public function getDiagOrders($client_id, $date = null)
    {
        $sql = "SELECT d.english, dc.id 
                FROM diags d 
                JOIN diag_client dc ON d.id = dc.diag_id 
                WHERE dc.client_id = :client_id 
                  AND dc.deleted = 0";

        if ($date) {
            $sql .= " AND dc.date = :date";
        }

        $sql .= " LIMIT 15";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

        if ($date) {
            $stmt->bindParam(':date', $date, PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSecDiagOrders($client_id, $date = null)
    {
        $sql = "SELECT d.diagnostic FROM diagnostic d JOIN diag_client_s dc ON d.id = dc.diag_id 
          WHERE dc.client_id = :client_id LIMIT 15";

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

    public function getReferOrders($client_id, $date = null, $service = null)
    {
        $sql = "
        SELECT
            diag_client.id,
            reference_hospital.name AS hospital,
            reference_reasons.name AS reason
        FROM diag_client
        JOIN reference_hospital
            ON diag_client.ref = reference_hospital.id
        JOIN reference_reasons
            ON diag_client.reference_reason = reference_reasons.id
        WHERE diag_client.client_id = :client_id
          AND diag_client.deleted = 0
          AND diag_client.ref <> ''
          AND diag_client.ref <> 'none'
    ";

        if ($date) {
            $sql .= " AND diag_client.date = :date";
        }

        if ($service) {
            $sql .= " AND diag_client.service = :service";
        }

        $sql .= " ORDER BY diag_client.id DESC LIMIT 15";

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(':client_id', $client_id, PDO::PARAM_INT);

        if ($date) {
            $stmt->bindValue(':date', $date, PDO::PARAM_STR);
        }

        if ($service) {
            $stmt->bindValue(':service', $service, PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // update ref
    public function updateRef($data)
    {
        $this->db->beginTransaction();

        try {
            $sql = "UPDATE diag_client SET deleted = 1, deleted_at = NOW() 
                WHERE client_id = :client_id AND id = :id AND date = :date AND ref != 'none'";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT);
            $stmt->bindParam(':id', $data['id'], PDO::PARAM_INT);
            $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR);
            $stmt->execute();

            $this->db->commit();
            return ['status' => 'success', 'message' => 'Ref updated successfully'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function deleteHospital($order_id)
    {
        $sql = "DELETE FROM orders WHERE id = :order_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
    //update order all fields
    public function updateHospital($data)
    {
        $sql = "UPDATE orders SET client_id = :client_id, item = :item, type = :type, quantity = :quantity, unityp = :unityp, service = :service, period = :period, time = :time, date = :date, status = :status, insured = :insured, user = :user WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $data['id'], PDO::PARAM_INT); //1
        $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //2
        $stmt->bindParam(':item', $data['item'], PDO::PARAM_STR); //3
        $stmt->bindParam(':type', $data['type'], PDO::PARAM_STR); //4
        $stmt->bindParam(':quantity', $data['quantity'], PDO::PARAM_INT); //5
        $stmt->bindParam(':service', $data['service'], PDO::PARAM_STR); //6
        //time is now
        $stmt->bindParam(':time', date('Y-m-d H:i:s'), PDO::PARAM_STR); //7
        $stmt->bindParam(':unityp', $data['unityp'], PDO::PARAM_STR); //8
        $stmt->bindParam(':period', $data['period'], PDO::PARAM_STR);  //9
        $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //10
        $stmt->bindParam(':status', $data['status'], PDO::PARAM_STR); //11
        $stmt->bindParam(':insured', $data['insured'], PDO::PARAM_STR); //12
        $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //13

        return $stmt->execute();
    }
}