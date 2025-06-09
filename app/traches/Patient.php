<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once "Database.php";

class Patient
{
  private $db;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->getConnection();
  }

  public function insertPatient($data)
  {
    $this->db->begin_transaction();

    try {
      // Insert into insurance_patients
      // $stmt = $this->db->prepare("INSERT INTO insurance_patients (insu_id, created_at, updated_at) VALUES ( ?, NOW(), NOW())");
      // if (!$stmt) {
      //   die("Prepare failed: " . $this->db->error);
      // }
      // $stmt->bind_param("i", $data['insurance_id']);
      // $stmt->execute();
      // $insurance_patient_id = $stmt->insert_id;

      // Insert into patients
      $stmt = $this->db->prepare("INSERT INTO patients (nida, insurance_code, famille, chef, beneficiary, age, sex, tel, section, created_at, updated_at,  district, sector, cellule, village, insurance_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?, ?)");
      if (!$stmt) {
        die("Prepare failed: " . $this->db->error);
      }
      $stmt->bind_param(
        "sssssisiiiiiii",
        $data['nida'],
        $data['nida'],
        $data['nida'],
        $data['beneficiary'],
        $data['beneficiary'],
        $data['age'],
        $data['sex'],
        $data['tel'],
        $data['section'],
        // $insurance_patient_id,
        $data['district'],
        $data['sector'],
        $data['cellule'],
        $data['village'],
        $data['district'],
      );
      $stmt->execute();
      $patient_id = $stmt->insert_id;

      // Insert into clientts
      $stmt = $this->db->prepare("INSERT INTO clientts (patient_id, service_id, time, prisoner,  user_id) VALUES (?, ?, NOW(), ?, ?)");
      if (!$stmt) {
        die("Prepare failed: " . $this->db->error);
      }
      $stmt->bind_param(
        "iiii",
        $patient_id,
        $data['service_id'],
        $data['prisoner'],
        $data['user_id']
    
      );
      $stmt->execute();

      $this->db->commit();
      return $patient_id;
    } catch (Exception $e) {
      $this->db->rollback();
      die("<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>");
    }
  }
}
