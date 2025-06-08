<?php
require_once __DIR__ . '/../config/Database.php';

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

      // Insert into patients
      $stmt = $this->db->prepare("INSERT INTO patients (district, section, sector, cellule, village,nida,famille, insurance_code,insurance_id, department_aff,  beneficiary, chef, age, sex, tel, num_affiliation, serie, adherent, disability, prisoner, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
      if (!$stmt) {
        die("Prepare failed: " . $this->db->error);
      }
      $stmt->bind_param(
        "iiiiisssisssssssssii",
        $data['district'], //1
        $data['section'], //2
        $data['sector'], //3
        $data['cellule'], //4
        $data['village'], //5
        $data['nida'], //6
        $data['famille'], //7
        $data['insurance_code'], //8
        $data['insurance_id'], //9
        $data['department_aff'], //10
        $data['beneficiary'], //11
        $data['chef'], //12
        $data['age'], //13
        $data['sex'], //14
        $data['tel'], //15
        $data['num_affiliation'], //16
        $data['serie'], //17
        $data['adherent'], //18
        $data['disability'], //19
        $data['prisoner'], //20
      );
      $stmt->execute();
      $patient_id = $stmt->insert_id;

      // Insert into upids
      if(!empty($data['upid'])){
        $status = 1;
        $stmt = $this->db->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
          die("Prepare failed: " . $this->db->error);
        }
        $stmt->bind_param(
          "sssii",
          $data['upid'],
          $data['doctype'],
          $data['nida'],
          $patient_id,
          $status
        );
        $stmt->execute();
      }

      $this->db->commit();
      return $patient_id;
    } catch (Exception $e) {
      $this->db->rollback();
      die("<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>");
    }
  }
}