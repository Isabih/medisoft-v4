<?php
class InsurancePatient {
  private $conn;

  public function __construct($db) {
      $this->conn = $db;
  }

  public function insertInsurancePatient($insu_client_id, $insurance_id) {
      $stmt = $this->conn->prepare("INSERT INTO insurance_patients (num_affiliation, insu_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
      $stmt->bind_param("si", $insu_client_id, $insurance_id);
      return $stmt->execute() ? $this->conn->insert_id : false;
  }
}