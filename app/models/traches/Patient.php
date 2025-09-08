<?php
require_once __DIR__ . '/../config/Database.php';

class Patient
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);  // Use PDO for the database connection
    $this->db = $database->connect();
  }

  public function insertPatient($data)
  {
    $this->db->beginTransaction(); // Start a transaction

    try {
      // Insert into patients
      $sql = "INSERT INTO patients (district, section, sector, cellule, village, nida, famille, insurance_code, insurance_id, department_aff, beneficiary, chef, age, sex, tel, num_affiliation, serie, adherent, disability, prisoner, created_at, updated_at) VALUES (:district, :section, :sector, :cellule, :village, :nida, :famille, :insurance_code, :insurance_id, :department_aff, :beneficiary, :chef, :age, :sex, :tel, :num_affiliation, :serie, :adherent, :disability, :prisoner, NOW(), NOW())";

      $stmt = $this->db->prepare($sql);
      // Bind parameters using PDO's named parameters
      $stmt->bindParam(':district', $data['district'], PDO::PARAM_INT);
      $stmt->bindParam(':section', $data['section'], PDO::PARAM_INT);
      $stmt->bindParam(':sector', $data['sector'], PDO::PARAM_INT);
      $stmt->bindParam(':cellule', $data['cellule'], PDO::PARAM_INT);
      $stmt->bindParam(':village', $data['village'], PDO::PARAM_INT);
      $stmt->bindParam(':nida', $data['nida'], PDO::PARAM_STR);
      $stmt->bindParam(':famille', $data['famille'], PDO::PARAM_STR);
      $stmt->bindParam(':insurance_code', $data['insurance_code'], PDO::PARAM_STR);
      $stmt->bindParam(':insurance_id', $data['insurance_id'], PDO::PARAM_INT);
      $stmt->bindParam(':department_aff', $data['department_aff'], PDO::PARAM_STR);
      $stmt->bindParam(':beneficiary', $data['beneficiary'], PDO::PARAM_STR);
      $stmt->bindParam(':chef', $data['chef'], PDO::PARAM_STR);
      $stmt->bindParam(':age', $data['age'], PDO::PARAM_STR);
      $stmt->bindParam(':sex', $data['sex'], PDO::PARAM_INT);
      $stmt->bindParam(':tel', $data['tel'], PDO::PARAM_STR);
      $stmt->bindParam(':num_affiliation', $data['num_affiliation'], PDO::PARAM_STR);
      $stmt->bindParam(':serie', $data['serie'], PDO::PARAM_STR);
      $stmt->bindParam(':adherent', $data['adherent'], PDO::PARAM_STR);
      $stmt->bindParam(':disability', $data['disability'], PDO::PARAM_INT);
      $stmt->bindParam(':prisoner', $data['prisoner'], PDO::PARAM_INT);

      // Execute the query
      $stmt->execute();
      $patient_id = $this->db->lastInsertId();  // Get the last inserted ID

      // Insert into upids if `upid` exists
      if (!empty($data['upid'])) {
        $sqlUpid = "INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (:upid, :doctype, :nida, :patient_id, :status)";
        $stmtUpid = $this->db->prepare($sqlUpid);

        $stmtUpid->bindParam(':upid', $data['upid'], PDO::PARAM_STR);
        $stmtUpid->bindParam(':doctype', $data['doctype'], PDO::PARAM_STR);
        $stmtUpid->bindParam(':nida', $data['nida'], PDO::PARAM_STR);
        $stmtUpid->bindParam(':patient_id', $patient_id, PDO::PARAM_INT);
        $status = 1;
        $stmtUpid->bindParam(':status', $status, PDO::PARAM_INT);

        $stmtUpid->execute();
      }

      // Insert services data

      // Commit the transaction
      $this->db->commit();
      return $patient_id;
    } catch (Exception $e) {
      // Rollback the transaction on error
      $this->db->rollBack();
      die("<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>");
    }
  }

  public function insertService($patient_id, $service_id, $date)
  {
    try {
      // Check if the client already has this service on the same date
      $stmt = $this->db->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND service_id = ? AND date = ?");
      $stmt->execute([$patient_id, $service_id, $date]);
      $count = $stmt->fetchColumn();

      if ($count > 0) {
        throw new Exception("Client already has this service today");
      }

      // Get the last token for this client on the given date
      $stmt = $this->db->prepare("SELECT MAX(token) FROM clientts WHERE client_id = ? AND date = ?");
      $stmt->execute([$patient_id, $date]);
      $lastToken = $stmt->fetchColumn();

      // Assign token (start at 1 if none exists)
      $token = $lastToken ? $lastToken + 1 : 1;

      // Insert the service into clientts
      $stmt = $this->db->prepare("INSERT INTO clientts (client_id, service_id, token, date, time, user_id) VALUES (?, ?, ?, ?, NOW(), ?)");
      $user_id = 1; // Replace with session user ID if needed
      $stmt->execute([$patient_id, $service_id, $token, $date, $user_id]);

      return true;
    } catch (Exception $e) {
      throw new Exception("Error inserting service: " . $e->getMessage());
    }
  }
}