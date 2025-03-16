<?php
class Client {
  private $conn;

  public function __construct($db) {
      $this->conn = $db;
  }

  public function insertClient($data) {
      $stmt = $this->conn->prepare("INSERT INTO clientts (patient_id, service_id, district, sector, cellule, village, time, prisoner, disability, user_id) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)");
      $stmt->bind_param("iiiiiiiii", $data['patient_id'], $data['service_id'], $data['district'], $data['sector'], $data['cellule'], $data['village'], $data['prisoner'], $data['disability'], $data['user_id']);
      return $stmt->execute();
  }
}