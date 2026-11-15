<?php
// app/models/Patient.php

require_once __DIR__ . '/../../link2.php';
error_reporting(E_ALL);
ini_set('display_errors', 0);

class Patient
{
  private PDO $db;

  public function __construct()
  {
    $database = new Database(true);
    $this->db = $database->connect();
  }

  /* =============================
     INSERT PATIENT
  ============================== */
  public function insertPatient(array $data)
  {
    $this->db->beginTransaction();
    $sql = null;
    $insertData = [];

    try {
      // Check existing UPID
      if (!empty($data['upid'])) {
        $chk = $this->db->prepare(
          "SELECT patient_id FROM upid_patients WHERE upid = ?"
        );
        $chk->execute([$data['upid']]);
        if ($row = $chk->fetch(PDO::FETCH_ASSOC)) {
          $this->db->commit();
          return $row['patient_id'];
        }
      }

      // Check existing patient by NIDA (patients.nida is UNIQUE) -
      // the patient may exist without a upid_patients mapping
      if (!empty($data['nida'])) {
        $existingId = $this->findPatientIdByNida($data['nida']);
        if ($existingId) {
          $this->upsertUpidMapping($data, $existingId);
          $this->db->commit();
          return $existingId;
        }
      }

      $sql = "INSERT INTO patients (
          district, section, sector, cellule, village,
          nida, famille, insurance_code, insurance_id, department_aff,
          family_name, given_name, beneficiary, chef,
          marital_status, father_name, mother_name, spouse_name,
          age, sex, tel, num_affiliation, serie, adherent,
          disability, prisoner, created_at, updated_at
        ) VALUES (
          :district, :section, :sector, :cellule, :village,
          :nida, :cbhi_nida, :insurance_code, :insurance_id, :department_aff,
          :family_name, :given_name, :beneficiary, :chef,
          :marital_status, :father_name, :mother_name, :spouse_name,
          :age, :sex, :tel, :num_affiliation, :serie, :adherent,
          :disability, :prisoner, NOW(), NOW()
        )
      ";

      $stmt = $this->db->prepare($sql);
      $insertData = [
        'district'        => $data['district'],
        'section'         => $data['section'],
        'sector'          => $data['sector'],
        'cellule'         => $data['cell'],
        'village'         => $data['village'],
        'nida'            => $data['nida'],
        'cbhi_nida'       => $data['cbhi_nida'],
        'insurance_code'  => $data['insurance_code'],
        'insurance_id'    => $data['insurance_id'],
        'department_aff'  => $data['department_aff'],
        'family_name'     => $data['family_name'],
        'given_name'      => $data['given_name'],
        'beneficiary'     => $data['beneficiary'],
        'chef'            => $data['chef'],
        'marital_status'  => $data['marital_status'],
        'father_name'     => $data['father_name'],
        'mother_name'     => $data['mother_name'],
        'spouse_name'     => $data['spouse_name'],
        'age'             => $data['age'],
        'sex'             => $data['sex'],
        'tel'             => $data['tel'],
        'num_affiliation' => $data['num_affiliation'],
        'serie'           => $data['serie'],
        'adherent'        => $data['adherent'],
        'disability'      => $data['disability'],
        'prisoner'        => $data['prisoner'],
      ];

      $stmt->execute($insertData);

      $patient_id = $this->db->lastInsertId();

      // Insert UPID mapping
      if (!empty($data['upid'])) {
        $stmt = $this->db->prepare(
          "INSERT INTO upid_patients
           (upid, document_type, document_number, patient_id, client_id, status)
           VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
          $data['upid'],
          $data['doctype'],
          $data['nida'],
          $patient_id,
          $patient_id,
          1
        ]);
      }

      $this->db->commit();
      return $patient_id;
    } catch (Exception $e) {
      if ($this->db->inTransaction()) {
        $this->db->rollBack();
      }

      // A patient with this NIDA already exists (or was inserted by a
      // concurrent request) - reuse that record instead of failing.
      if (!empty($data['nida']) && stripos($e->getMessage(), 'Duplicate entry') !== false) {
        $existingId = $this->findPatientIdByNida($data['nida']);
        if ($existingId) {
          $this->upsertUpidMapping($data, $existingId);
          return $existingId;
        }
      }

      throw new Exception(json_encode([
        'error' => 'Patient insert failed',
        'message' => $e->getMessage(),
        'sql' => $sql,
        'expected_placeholders' => array_keys($insertData),
        'provided_keys' => array_keys($data)
      ]));
    }

    // catch (Exception $e) {
    //   $this->db->rollBack();
    //   throw new Exception("Patient insert failed: " . $e->getMessage());
    // }
  }

  /* =============================
     LOOKUP PATIENT BY NIDA
  ============================== */
  private function findPatientIdByNida($nida)
  {
    $stmt = $this->db->prepare(
      "SELECT patient_id FROM patients WHERE nida = ? LIMIT 1"
    );
    $stmt->execute([$nida]);
    $id = $stmt->fetchColumn();
    return $id ? (int)$id : null;
  }

  /* =============================
     BACKFILL UPID MAPPING
  ============================== */
  private function upsertUpidMapping(array $data, int $patient_id): void
  {
    if (empty($data['upid'])) {
      return;
    }

    $stmt = $this->db->prepare(
      "SELECT patient_id FROM upid_patients WHERE upid = ?"
    );
    $stmt->execute([$data['upid']]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
      return; // UPID already mapped
    }

    $stmt = $this->db->prepare(
      "INSERT INTO upid_patients
       (upid, document_type, document_number, patient_id, client_id, status)
       VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
      $data['upid'],
      $data['doctype'] ?? null,
      $data['nida'] ?? null,
      $patient_id,
      $patient_id,
      1
    ]);
  }

  /* =============================
     INSERT SERVICE
  ============================== */
  public function insertService(
    int $patient_id,
    int $service_id,
    string $date,
    int $user_id
  ) {
    // Prevent duplicate service same day
    $stmt = $this->db->prepare(
      "SELECT COUNT(*) FROM clientts
       WHERE client_id = ? AND service_id = ? AND date = ?"
    );
    $stmt->execute([$patient_id, $service_id, $date]);

    if ($stmt->fetchColumn() > 0) {
      return ['already_exists' => true];
    }

    // Token
    $stmt = $this->db->prepare(
      "SELECT MAX(token) FROM clientts
       WHERE service_id = ? AND date = ?"
    );
    $stmt->execute([$service_id, $date]);
    $token = ((int)$stmt->fetchColumn()) + 1;

    // Insert service
    $stmt = $this->db->prepare(
      "INSERT INTO clientts
       (client_id, service_id, token, date, time, user_id)
       VALUES (?, ?, ?, ?, NOW(), ?)"
    );

    $stmt->execute([
      $patient_id,
      $service_id,
      $token,
      $date,
      $user_id
    ]);

    return ['success' => true];
  }

  /* =============================
    get insurance id
  ============================== */

  public function getInsuranceId($percentage, $insurance)
  {
    $stmt = $this->db->prepare(
      "SELECT id FROM insurances WHERE insurance = ?"
    );
    $stmt->execute([$insurance]);
    $insurance_id = $stmt->fetchColumn();

    if ($insurance == 'musa') {

      // MUSA uses category
      $stmt = $this->db->prepare(
        "SELECT id 
             FROM insurance_patients 
             WHERE categorie = ? AND insu_id = ?"
      );

      $stmt->execute([$percentage, $insurance_id]);
    } elseif ($insurance == 'indigent') {

      // INDIGENT always 0%
      $stmt = $this->db->prepare(
        "SELECT id 
             FROM insurance_patients 
             WHERE percentage = 0 AND insu_id = ?"
      );

      $stmt->execute([$insurance_id]);
    } else {

      // Other insurances use percentage
      $stmt = $this->db->prepare(
        "SELECT id 
             FROM insurance_patients 
             WHERE percentage = ? AND insu_id = ?"
      );

      $stmt->execute([$percentage, $insurance_id]);
    }

    $insurance_patient_id = $stmt->fetchColumn();

    return $insurance_patient_id;
  }
}
