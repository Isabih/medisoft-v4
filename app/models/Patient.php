<?php
class Patient {
  private $conn;

  public function __construct($db) {
      $this->conn = $db;
  }

  public function insertPatient($data) {
      $stmt = $this->conn->prepare("INSERT INTO patients (nida, insurance_code, beneficiary, age, sex, tel, section, user_id, insurance_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
      $stmt->bind_param("sssisiisi", $data['nida'], $data['nida'], $data['beneficiary'], $data['age'], $data['sex'], $data['tel'], $data['section'], $data['user_id'], $data['insurance_patient_id']);
      return $stmt->execute() ? $this->conn->insert_id : false;
  }
}