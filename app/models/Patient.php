<?php
require_once __DIR__ . '/../../link2.php';
error_reporting(E_ALL);
ini_set('display_errors', 0); // IMPORTANT: do NOT output HTML errors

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
    if (!empty($data['upid'])) {
      $check = $this->db->prepare("SELECT patient_id FROM upid_patients WHERE upid = ?");
      $check->execute([$data['upid']]);
      $existing = $check->fetch(PDO::FETCH_ASSOC);

      if ($existing) {
        return $existing['patient_id'];
      }
    }

    $this->db->beginTransaction();

    try {
      $sql = "INSERT INTO patients (district, section, sector, cellule, village, nida, famille, insurance_code, insurance_id, department_aff, beneficiary, chef, age, sex, tel, num_affiliation, serie, adherent, disability, prisoner, created_at, updated_at) VALUES (:district, :section, :sector, :cellule, :village, :nida, :famille, :insurance_code, :insurance_id, :department_aff, :beneficiary, :chef, :age, :sex, :tel, :num_affiliation, :serie, :adherent, :disability, :prisoner, NOW(), NOW())";

      $stmt = $this->db->prepare($sql);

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

      $stmt->execute();
      $patient_id = $this->db->lastInsertId();
      $fosaStmt = $this->db->prepare("SELECT offline FROM address WHERE address_id = 1");
      $fosaStmt->execute(); // ✅ execute the statement first
      $fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
      $online = $fosaRow['offline'] ?? 0;

      // Insert into upids
      if (!empty($data['upid'])) {
        // ✅ Normalize date format for 'age'
        if (!empty($data['age'])) {
          // If format looks like DD-MM-YYYY, convert it to YYYY-MM-DD
          if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $data['age'])) {
            $dateObj = DateTime::createFromFormat('d-m-Y', $data['age']);
            if ($dateObj) {
              $data['age'] = $dateObj->format('Y-m-d');
            }
          }
          // If format is already YYYY-MM-DD, leave as is
          elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['age'])) {
            // OK — correct format
          } else {
            // Invalid format → optional: reject or set to NULL
            $data['age'] = null;
          }
        }


        $sqlUpid = "INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status) VALUES (:upid, :doctype, :nida, :patient_id, :patient_id, :status)";
        $stmtUpid = $this->db->prepare($sqlUpid);

        $stmtUpid->bindParam(':upid', $data['upid'], PDO::PARAM_STR);
        $stmtUpid->bindParam(':doctype', $data['doctype'], PDO::PARAM_STR);
        $stmtUpid->bindParam(':nida', $data['nida'], PDO::PARAM_STR);
        $stmtUpid->bindParam(':patient_id', $patient_id, PDO::PARAM_INT);
        if ($online == 1) {
          $status = 9; // Online status
        } else {
          $status = 1; // Offline status
        }
        $stmtUpid->bindParam(':status', $status, PDO::PARAM_INT);

        $stmtUpid->execute();
      }

      $this->db->commit();
      return $patient_id;
    } catch (Exception $e) {
      $this->db->rollBack();
      // die("<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>");
      die("Error: " . $e->getMessage());
    }
  }


  public function insertService($patient_id, $service_id, $date)
  {
    try {
      // 1. Check if client already has the same service today
      $stmt = $this->db->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND service_id = ? AND date = ? ");
      $stmt->execute([$patient_id, $service_id, $date]);
      $count = $stmt->fetchColumn();

      if ($count > 0) {
        // Redirect to details page if service already inserted today
        header("Location: ../../detail/details.php?client_id=$patient_id&date=$date&service=$service_id");
        exit();
      }

      // 2. Get the last token for this service today
      $stmt = $this->db->prepare("SELECT MAX(token) FROM clientts WHERE service_id = ? AND date = ? ");
      $stmt->execute([$service_id, $date]);
      $lastToken = $stmt->fetchColumn();

      $token = $lastToken ? $lastToken + 1 : 1;

      // 3. Insert the new service record
      $stmt = $this->db->prepare(" INSERT INTO clientts (client_id, service_id, token, date, time, user_id) VALUES (?, ?, ?, ?, NOW(), ?) ");
      $user_id = $data['user_id'] ?? 0; // fallback to 0 if not set
      $stmt->execute([$patient_id, $service_id, $token, $date, $user_id]);

      return true;
    } catch (Exception $e) {
      throw new Exception("Error inserting service: " . $e->getMessage());
    }
  }
}