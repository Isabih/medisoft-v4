<?php
require_once(__DIR__ . '/../../link2.php');

class InsertMissingPatientsModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function insertMissingClientsIntoPatients()
  {
    $conn = $this->conn;

    // Get all clients not in patients
    $query = "SELECT * FROM clients WHERE client_id NOT IN (SELECT client_id FROM patients)";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $inserted = 0;

    foreach ($clients as $client) {
      // Find insurance ID
      $insuranceQuery = "SELECT id FROM insurances WHERE insurance = ?";
      $stmtInsu = $conn->prepare($insuranceQuery);
      $stmtInsu->execute([$client['insurance']]);
      $insuranceRow = $stmtInsu->fetch(PDO::FETCH_ASSOC);
      $insurance_id = $insuranceRow ? $insuranceRow['id'] : null;

      if (!$insurance_id) continue;

      // Match insurance_patients row
      if ($client['insurance'] == 'MUSA') {
        $insuPatientQuery = "SELECT id FROM insurance_patients WHERE insu_id = ? AND categorie = ?";
        $stmtInsuPat = $conn->prepare($insuPatientQuery);
        $stmtInsuPat->execute([$insurance_id, $client['categorie']]);
      } else {
        $insuPatientQuery = "SELECT id FROM insurance_patients WHERE insu_id = ? AND percentage = ?";
        $stmtInsuPat = $conn->prepare($insuPatientQuery);
        $stmtInsuPat->execute([$insurance_id, $client['categorie']]);
      }

      $insurance_patient = $stmtInsuPat->fetch(PDO::FETCH_ASSOC);
      if ($client['insurance'] == 'PRIVE')
        $final_insurance_id = 62; // Default insurance ID for PRIVE
      else
        $final_insurance_id = $insurance_patient ? $insurance_patient['id'] : $insurance_id;

      // Check mandatory duplicates: beneficiary + sex + age
      $dupQuery = "SELECT * FROM patients WHERE beneficiary = ? AND sex = ? AND age = ?";
      $dupStmt = $conn->prepare($dupQuery);
      $dupStmt->execute([
        $client['beneficiary'],
        ($client['sex'] == 'M' ? 1 : 2),
        $client['age']
      ]);
      $duplicate = $dupStmt->fetch(PDO::FETCH_ASSOC);

      if ($duplicate) {
        if (
          ($duplicate['tel'] == $client['tel']) ||
          ($duplicate['insurance_code'] == $client['insurance_code']) ||
          ($duplicate['nida'] == $client['nida']) ||
          ($duplicate['insurance_id'] == $insurance_id)
        ) {
          continue; // Skip this duplicate
        }
      }

      // Handle NIDA (check and generate if needed)
      $nida = $client['nida'];
      $clid = $client['client_id'];
      if (empty($nida) || $nida === '0') {
        $datePart = date("ymd");
        $nida = "TP" . $datePart . $this->formatNumberTemp($clid);
      } else {
        // Check if NIDA already exists
        $nidaCheck = "SELECT patient_id FROM patients WHERE nida = ?";
        $stmtNida = $conn->prepare($nidaCheck);
        $stmtNida->execute([$nida]);
        if ($stmtNida->fetch(PDO::FETCH_ASSOC)) {
          continue; // Prevent NIDA duplicate
        }
      }

      // Insert into patients
      $insertQuery = "INSERT INTO patients (
        patient_id, district, section, sector, cellule, village, nida,
        famille, insurance_code, insurance_id, department_aff,
        beneficiary, chef, age, sex, tel, num_affiliation, serie,
        adherent, disability, prisoner, created_at, updated_at, client_id, rhie_status
      ) VALUES (
        NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, 2
      )";

      $insertStmt = $conn->prepare($insertQuery);
      $insertStmt->execute([
        $client['district'],
        0,
        $client['sector'],
        0,
        0,
        $nida,
        $client['famille'],
        $client['insurance_code'],
        $final_insurance_id,
        $client['department_aff'],
        $client['beneficiary'],
        $client['chef'],
        $client['age'],
        ($client['sex'] == 'M' ? 1 : 2),
        $client['tel'],
        $client['num_affiliation'],
        $client['serie'],
        $client['adherent'],
        ($client['disability'] == 'yes' ? 1 : 0),
        ($client['prisoner'] == 'yes' ? 1 : 0),
        $client['client_id']
      ]);

      // ✅ Update transfered_by = 1
      $updateClient = "UPDATE clients SET transfered = 1 WHERE client_id = ?";
      $updateStmt = $conn->prepare($updateClient);
      $updateStmt->execute([$client['client_id']]);

      $inserted++;
    }

    return $inserted;
  }

  private function formatNumberTemp($num)
  {
    return str_pad((string) ((int) $num), 8, "0", STR_PAD_LEFT);
  }
}
