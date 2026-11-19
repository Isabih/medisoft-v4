<?php
require_once __DIR__ . '/../../link2.php';

class Ebuzima
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);  // Initialize database connection using PDO
    $this->db = $database->connect();
  }

  public function insertPatient($data)
  {
    $this->db->beginTransaction(); // Start a transaction

    try {
      // Insert into clients1 table
      $sql = "INSERT INTO clients1 
              (client_id, upid, district, sector, cellule, village, identification_type, identification_number, 
              first_name, middle_name, last_name, gender, blood_group, dob, insured, insurance_provider, 
              insurance_number, main_insured, main_insured_id_number, primary_phone_number, secondary_phone_number, 
              email, patient_occupation, patient_religion, is_main_insurer, date, user) 
              VALUES 
              (:client_id, :upid, :district, :sector, :cellule, :village, :identification_type, :identification_number, 
              :first_name, :middle_name, :last_name, :gender, :blood_group, :dob, :insured, :insurance_provider, 
              :insurance_number, :main_insured, :main_insured_id_number, :primary_phone_number, :secondary_phone_number, 
              :email, :patient_occupation, :patient_religion, :is_main_insurer, :date, :user)";

      $stmt = $this->db->prepare($sql);

      // Bind parameters (make sure all values are set)
      $stmt->bindParam(':client_id', $data['client_id'], PDO::PARAM_INT);
      $stmt->bindParam(':upid', $data['upid'], PDO::PARAM_STR);
      $stmt->bindParam(':district', $data['district'], PDO::PARAM_STR);
      $stmt->bindParam(':sector', $data['sector'], PDO::PARAM_INT);
      $stmt->bindParam(':cellule', $data['cellule'], PDO::PARAM_STR);
      $stmt->bindParam(':village', $data['village'], PDO::PARAM_STR);
      $stmt->bindParam(':identification_type', $data['identification_type'], PDO::PARAM_STR);
      $stmt->bindParam(':identification_number', $data['identification_number'], PDO::PARAM_STR);
      $stmt->bindParam(':first_name', $data['first_name'], PDO::PARAM_STR);
      $stmt->bindParam(':middle_name', $data['middle_name'], PDO::PARAM_STR);
      $stmt->bindParam(':last_name', $data['last_name'], PDO::PARAM_STR);
      $stmt->bindParam(':gender', $data['gender'], PDO::PARAM_STR);
      $stmt->bindParam(':blood_group', $data['blood_group'], PDO::PARAM_STR);
      $stmt->bindParam(':dob', $data['dob'], PDO::PARAM_STR);
      $stmt->bindParam(':insured', $data['insured'], PDO::PARAM_STR);
      $stmt->bindParam(':insurance_provider', $data['insurance_provider'], PDO::PARAM_STR);
      $stmt->bindParam(':insurance_number', $data['insurance_number'], PDO::PARAM_STR);
      $stmt->bindParam(':main_insured', $data['main_insured'], PDO::PARAM_STR);
      $stmt->bindParam(':main_insured_id_number', $data['main_insured_id_number'], PDO::PARAM_STR);
      $stmt->bindParam(':primary_phone_number', $data['primary_phone_number'], PDO::PARAM_STR);
      $stmt->bindParam(':secondary_phone_number', $data['secondary_phone_number'], PDO::PARAM_STR);
      $stmt->bindParam(':email', $data['email'], PDO::PARAM_STR);
      $stmt->bindParam(':patient_occupation', $data['patient_occupation'], PDO::PARAM_STR);
      $stmt->bindParam(':patient_religion', $data['patient_religion'], PDO::PARAM_STR);
      $stmt->bindParam(':is_main_insurer', $data['is_main_insurer'], PDO::PARAM_STR);
      $stmt->bindParam(':date', $data['date'], PDO::PARAM_STR);
      $stmt->bindParam(':user', $data['user_id'], PDO::PARAM_STR);

      // Execute query
      $stmt->execute();

      // Get last inserted ID
      $client_id = $this->db->lastInsertId();

      // Commit the transaction
      $this->db->commit();

      return $client_id;
    } catch (Exception $e) {
      // Rollback transaction on error
      $this->db->rollBack();
      die("<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>");
    }
  }

  public function insertOrientation($client_id, $orientation, $priority, $date)
  {
    try {
      // Check if the client already has this service on the same date
      $stmt = $this->db->prepare("SELECT COUNT(*) FROM orientations WHERE client_id = ? AND patient_to = ? AND date = ?");
      $stmt->execute([$client_id, $orientation, $date]);
      $count = $stmt->fetchColumn();

      if ($count > 0) {
        throw new Exception("Client already has this service today");
      }

      $stmt = $this->db->prepare("INSERT INTO orientations (client_id, patient_from, patient_to, priority, date, user) VALUES (?, ?, ?, ?, NOW(), ?)");
      $user_id = $_SESSION['name'] ?? 'Unknown User';
      $reception = 'Reception';
      $stmt->execute([$client_id, $reception, $orientation, $priority, $date, $user_id]);

      return true;
    } catch (Exception $e) {
      throw new Exception("Error inserting service: " . $e->getMessage());
    }
  }
}
