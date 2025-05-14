<?php
require_once(__DIR__ . '/../config/Database.php');

class InsertMissingPatientsModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  // Main method to insert missing clients into patients
  public function insertMissingClientsIntoPatients()
  {
    $query = "SELECT * FROM clients c
            WHERE NOT EXISTS (
                SELECT 1 FROM patients p WHERE p.client_id = c.client_id
            )
        ";
    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $insertedCount = 0;
    foreach ($clients as $client) {
      $insuranceId = $this->resolveInsurancePatientId($client);
      if ($insuranceId === null) continue; // Skip if no matching insurance patient

      $insertQuery = "INSERT INTO patients (
          district, section, sector, cellule, village,
          nida, famille, insurance_code, insurance_id,
          department_aff, beneficiary, chef, age, sex, tel,
          num_affiliation, serie, adherent, disability,
          prisoner, client_id, rhie_status
        ) VALUES (
          :district, :section, :sector, :cellule, :village,
          :nida, :famille, :insurance_code, :insurance_id,
          :department_aff, :beneficiary, :chef, :age, :sex, :tel,
          :num_affiliation, :serie, :adherent, :disability,
          :prisoner, :client_id, 0
        )
      ";
      $insertStmt = $this->conn->prepare($insertQuery);

      $insertStmt->execute([
        ':district' => $client['district'],
        ':section' => $client['section'],
        ':sector' => $client['sector'],
        ':cellule' => $client['cellule'],
        ':village' => $client['village'],
        ':nida' => $client['nida'],
        ':famille' => $client['famille'],
        ':insurance_code' => $client['insurance_code'],
        ':insurance_id' => $insuranceId,
        ':department_aff' => $client['department_aff'],
        ':beneficiary' => $client['beneficiary'],
        ':chef' => $client['chef'],
        ':age' => $client['age'],
        ':sex' => ($client['sex'] == 'M' ? 1 : 2),
        ':tel' => $client['tel'],
        ':num_affiliation' => $client['num_affiliation'],
        ':serie' => $client['serie'],
        ':adherent' => $client['adherent'],
        ':disability' => ($client['disability'] !== '0' ? 1 : 0),
        ':prisoner' => ($client['prisoner'] !== '0' ? 1 : 0),
        ':client_id' => $client['client_id']
      ]);

      $insertedCount++;
    }

    return $insertedCount;
  }

  // Resolve correct insurance_patient.id from the insurance logic
  private function resolveInsurancePatientId($client)
  {
    $insuranceName = $client['insurance'];
    $categorie = $client['categorie'];
    $percentage = intval($client['insurance_code']);

    // Get insu_id from insurances
    $stmt = $this->conn->prepare("SELECT id FROM insurances WHERE insurance = ?");
    $stmt->execute([$insuranceName]);
    $insurance = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$insurance) return null;

    $insu_id = $insurance['id'];

    // Check for matching insurance_patient
    if ($insuranceName === 'MUSA') {
      $query = "SELECT id FROM insurance_patients WHERE categorie = ? AND insu_id = ?";
      $stmt = $this->conn->prepare($query);
      $stmt->execute([$categorie, $insu_id]);
    } else {
      $query = "SELECT id FROM insurance_patients WHERE percentage = ? AND insu_id = ?";
      $stmt = $this->conn->prepare($query);
      $stmt->execute([$percentage, $insu_id]);
    }

    $insurancePatient = $stmt->fetch(PDO::FETCH_ASSOC);
    return $insurancePatient ? $insurancePatient['id'] : null;
  }
}
