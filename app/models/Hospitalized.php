<?php
require_once __DIR__ . '/../../link2.php';

class Hospitalized
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);  // Use PDO for the database connection
    $this->db = $database->connect();
  }

  public function insertHospital($data)
  {
    $this->db->beginTransaction(); // Start a transaction

    try {
      // Insert into hospital
      $sql = "INSERT INTO hospitals (client_id , order_id, entry_date, exit_date, date, user) VALUES (:client_id, :order_id, :entry_date, :exit_date, :date, :user)";
      $stmt = $this->db->prepare($sql);
      // Bind parameters using PDO's named parameters
      $stmt->bindParam(':entry_date', $data['entry_date'], PDO::PARAM_STR); //5
      $stmt->bindParam(':exit_date', $data['exit_date'], PDO::PARAM_STR); //7
      $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //1
      $stmt->bindParam(':order_id', $data['order_id'], PDO::PARAM_INT); //1
      $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //9
      $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //12

      // Execute the query
      $stmt->execute();
      $id_hosp = $this->db->lastInsertId();  // Get the last inserted ID

      // Commit the transaction
      $this->db->commit();

      return ['status' => 'success', 'id_hosp' => $id_hosp];
    } catch (Exception $e) {
      // Rollback the transaction in case of error
      $this->db->rollBack();
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }


  public function getHospital($client_id, $date = null)
  {
    $sql = "SELECT o.item, o.quantity, o.unityp, (o.quantity * o.unityp) AS tot,p.description
    FROM orders o
    JOIN products p ON o.item = p.prod_id
    WHERE o.type='med' AND o.client_id = :client_id LIMIT 5";
    if ($date) {
      $sql .= " AND o.date = :date";
    }
    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    if ($date) {
      $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    }
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
