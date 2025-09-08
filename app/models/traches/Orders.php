<?php
require_once __DIR__ . '/../config/Database.php';

class Orders
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);  // Use PDO for the database connection
    $this->db = $database->connect();
  }

  public function insertOrder($data)
  {
    $this->db->beginTransaction(); // Start a transaction

    try {
      // Insert into orders
      $sql = "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, time,date, status, insured, user) VALUES (:client_id, :item, :type, :quantity, :unityp, :service, :period, :time, :date, :status, :insured, :user)";

      $stmt = $this->db->prepare($sql);
      // Bind parameters using PDO's named parameters
      $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //1
      $stmt->bindParam(':item', $data['item'], PDO::PARAM_STR); //2
      $stmt->bindParam(':type', $data['type'], PDO::PARAM_STR); //3
      $stmt->bindParam(':quantity', $data['quantity'], PDO::PARAM_INT); //4
      $stmt->bindParam(':service', $data['service'], PDO::PARAM_STR); //5
      //time is now
      $stmt->bindParam(':time', date('Y-m-d H:i:s'), PDO::PARAM_STR); //6
      $stmt->bindParam(':unityp', $data['unityp'], PDO::PARAM_STR); //7
      $stmt->bindParam(':period', $data['period'], PDO::PARAM_STR);  //8
      $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //9
      $stmt->bindParam(':status', $data['status'], PDO::PARAM_STR); //10
      $stmt->bindParam(':insured', $data['insured'], PDO::PARAM_STR); //11
      $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //12

      // Execute the query
      $stmt->execute();
      $order_id = $this->db->lastInsertId();  // Get the last inserted ID

      // Commit the transaction
      $this->db->commit();

      return ['status' => 'success', 'order_id' => $order_id];
    } catch (Exception $e) {
      // Rollback the transaction in case of error
      $this->db->rollBack();
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }

  // make hospital insert methode
  public function insertHospital($data)
  {
    $this->db->beginTransaction(); // Start a transaction
    try {
      // Insert into hospital
      $sql = "INSERT INTO hospital (entry_date, exit_date, client_id, date, user) VALUES (:entry_date, :exit_date, :client_id, :date, :user)";
      $stmt = $this->db->prepare($sql);
      // Bind parameters using PDO's named parameters
      $stmt->bindParam(':entry_date', $data['entry_date'], PDO::PARAM_STR); //1
      $stmt->bindParam(':exit_date', $data['exit_date'], PDO::PARAM_STR); //2
      $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //3
      $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //4
      $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //5
      // Execute the query
      $stmt->execute();
      $hospital_id = $this->db->lastInsertId();  // Get the last inserted ID
    } catch (Exception $e) {
      // Rollback the transaction in case of error
      $this->db->rollBack();
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
    // Commit the transaction
    $this->db->commit();
    return ['status' => 'success', 'hospital_id' => $hospital_id];
  }

  // make diag_client insert methode
  public function insertDiagClient($data)
  {
    $this->db->beginTransaction(); // Start a transaction
    try {
      // Insert into diag_client
      $sql = "INSERT INTO diag_client (client_id, diag_id, diag_id_sec, date, ref, user) VALUES (:client_id, :diag_id, :diag_id_sec, :date, :ref, :user)";
      $stmt = $this->db->prepare($sql);
      // Bind parameters using PDO's named parameters
      $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT); //1
      $stmt->bindParam(':diag_id', $data['diag_id'], PDO::PARAM_STR); //2
      $stmt->bindParam(':diag_id_sec', $data['diag_id_sec'], PDO::PARAM_STR); //3
      $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR); //4
      $stmt->bindParam(':ref', $data['ref'], PDO::PARAM_STR); //5
      $stmt->bindParam(':user', $data['user'], PDO::PARAM_STR); //6
      // Execute the query
      $stmt->execute();
      $diag_client_id = $this->db->lastInsertId();  // Get the last inserted ID
    } catch (Exception $e) {
      // Rollback the transaction in case of error
      $this->db->rollBack();
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
    // Commit the transaction
    $this->db->commit();
    return ['status' => 'success', 'diag_client_id' => $diag_client_id];
  }

  public function getOrder($order_id)
  {
    $sql = "SELECT * FROM orders WHERE order_id = :order_id";
    $stmt = $this->db->prepare($sql);
    $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // make a method to get all hospital
  public function getAllHospital()
  {
    $sql = "SELECT * FROM hospital";
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  // make a method to get all diag_client
  public function getAllDiagClient()
  {
    $sql = "SELECT * FROM diag_client";
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}