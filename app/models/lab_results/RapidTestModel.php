<?php
// app/models/lab_results/RapidTestModel.php

require_once(__DIR__ . '/../../../link2.php');

class RapidTestModel
{
  private $db;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->connect();
    
    if (!$this->db) {
      throw new Exception('Database connection failed');
    }
  }

  public function getDb()
  {
    return $this->db;
  }

  // Check if order exists
  public function orderExists($client_id, $item, $date)
  {
    $sql = "SELECT order_id, deleted FROM orders WHERE client_id = :client_id AND item = :item AND date = :date LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':client_id' => $client_id, ':item' => $item, ':date' => $date]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Restore deleted order
  public function restoreOrder($data)
  {
    $sql = "UPDATE orders SET deleted = 0, quantity = :quantity, unityp = :unityp, status = :status, user = :user, time = NOW() 
            WHERE client_id = :client_id AND item = :item AND date = :date";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':quantity'  => $data['quantity'],
      ':unityp'    => $data['unityp'],
      ':status'    => $data['status'],
      ':user'      => $data['user'],
      ':client_id' => $data['client_id'],
      ':item'      => $data['item'],
      ':date'      => $data['date']
    ]);
  }

  // Insert into ORDERS
  public function insertOrder($data)
  {
    $sql = "INSERT INTO orders 
            (client_id, item, type, quantity, unityp, service, period, time, date, status, insured, user)
            VALUES (:client_id, :item, :type, :quantity, :unityp, :service, :period, NOW(), :date, :status, :insured, :user)";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $data['client_id'],
      ':item'      => $data['item'],
      ':type'      => $data['type'],
      ':quantity'  => $data['quantity'],
      ':unityp'    => $data['unityp'],
      ':service'   => $data['service'],
      ':period'    => $data['period'],
      ':date'      => $data['date'],
      ':status'    => $data['status'],
      ':insured'   => $data['insured'],
      ':user'      => $data['user']
    ]);

    return $this->db->lastInsertId();
  }

  // Update ORDERS
  public function updateOrder($data)
  {
    $sql = "UPDATE orders SET quantity = :quantity, unityp = :unityp, status = :status, user = :user, time = NOW() 
            WHERE client_id = :client_id AND item = :item AND date = :date";

    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':quantity'  => $data['quantity'],
      ':unityp'    => $data['unityp'],
      ':status'    => $data['status'],
      ':user'      => $data['user'],
      ':client_id' => $data['client_id'],
      ':item'      => $data['item'],
      ':date'      => $data['date']
    ]);
  }

  // Check if exam_id exists in lab_results
  public function examExists($client_id, $exam_id, $date)
  {
    $sql = "SELECT test_id FROM lab_results WHERE client_id = :client_id AND exam_id = :exam_id AND date = :date LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':client_id' => $client_id, ':exam_id' => $exam_id, ':date' => $date]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Insert into LAB_RESULTS
  public function insertLabResult($data)
  {
    if($data['rapidResult'] == 1) {
      $comment = 'Positive';
    } elseif($data['rapidResult'] == 3) {
      $comment = 'Negative';
    } elseif($data['rapidResult'] == 2) {
      $comment = 'Indeterminate';
    }else{
      $comment = 'Not Done';
    }

    $user = $_SESSION['name'] ?? $data['user'];

    $sql = "INSERT INTO lab_results
            (client_id, exam_id, pos_neg_result, service, exam, comment, date, lab_tech)
            VALUES (:client_id, :exam_id, :pos_neg_result, :service, :exam, :comment, :date, :lab_tech)";

    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':client_id' => $data['client_id'],
      ':exam_id'   => $data['item'],
      ':service'   => $data['service'],
      ':pos_neg_result' => $data['rapidResult'],
      ':comment'   => $comment,
      ':exam'      => $user,
      ':date'      => $data['date'],
      ':lab_tech'  => $data['user']
    ]);
  }

  // Update LAB_RESULTS
  public function updateLabResult($data)
  {
    if($data['rapidResult'] == 1) {
      $comment = 'Positive';
    } elseif($data['rapidResult'] == 3) {
      $comment = 'Negative';
    } elseif($data['rapidResult'] == 2) {
      $comment = 'Indeterminate';
    }else{
      $comment = 'Not Done';
    }

    $sql = "UPDATE lab_results SET pos_neg_result = :pos_neg_result, comment = :comment, lab_tech = :lab_tech 
            WHERE client_id = :client_id AND exam_id = :exam_id AND date = :date";

    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':pos_neg_result' => $data['rapidResult'],
      ':comment'   => $comment,
      ':lab_tech'  => $data['user'],
      ':client_id' => $data['client_id'],
      ':exam_id'   => $data['item'],
      ':date'      => $data['date']
    ]);
  }

  // Delete LAB_RESULTS
  public function deleteLabResult($client_id, $exam_id, $date)
  {
    $sql = "DELETE FROM lab_results WHERE client_id = :client_id AND exam_id = :exam_id AND date = :date";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([':client_id' => $client_id, ':exam_id' => $exam_id, ':date' => $date]);
  }
}
