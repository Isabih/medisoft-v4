<?php
// app/models/Patient.php

// app/models/Patient.php

require_once __DIR__ . '/../../link2.php';
error_reporting(E_ALL);
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('display_errors', 0);

class Patient
{
  private PDO $db;
  private PDO $db;

  public function __construct()
  {
    $database = new Database(true);
    $database = new Database(true);
    $this->db = $database->connect();
  }

  /* =============================
     INSERT PATIENT
  ============================== */
  public function insertPatient(array $data)
  /* =============================
     INSERT PATIENT
  ============================== */
  public function insertPatient(array $data)
  {
    $this->db->beginTransaction();

    try {
      // Check existing UPID
      if (!empty($data['upid'])) {
        $chk = $this->db->prepare(
          "SELECT patient_id FROM upid_patients WHERE upid = ?"
        );
        $chk->execute([$data['upid']]);
        if ($row = $chk->fetch(PDO::FETCH_ASSOC)) {
          return $row['patient_id'];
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
      // Check existing UPID
      if (!empty($data['upid'])) {
        $chk = $this->db->prepare(
          "SELECT patient_id FROM upid_patients WHERE upid = ?"
        );
        $chk->execute([$data['upid']]);
        if ($row = $chk->fetch(PDO::FETCH_ASSOC)) {
          return $row['patient_id'];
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

      $stmt->execute($insertData);

      $stmt->execute($insertData);

      $patient_id = $this->db->lastInsertId();

      // Insert UPID mapping
      // Insert UPID mapping
      if (!empty($data['upid'])) {
        $stmt = $this->db->prepare(
          "INSERT INTO upid_patients
           (upid, document_type, document_number, patient_id, client_id, status)
           VALUES (?, ?, ?, ?, ?, ?)"
        );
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
      $this->db->rollBack();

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
    INSERT SERVICE
  ============================== */
  public function insertService(
    int $patient_id,
    int $service_id,
    string $date,
    int $user_id
  ) {
  /* =============================
    INSERT SERVICE
  ============================== */
  public function insertService(
    int $patient_id,
    int $service_id,
    string $date,
    int $user_id
  ) {
    try {
      $this->db->beginTransaction();

      /* =============================
        PREVENT DUPLICATE VISIT
      ============================== */
      $stmt = $this->db->prepare(
        "SELECT COUNT(*) FROM clientts
        WHERE client_id = ? AND service_id = ? AND date = ?"
      );
      $this->db->beginTransaction();

      /* =============================
        PREVENT DUPLICATE VISIT
      ============================== */
      $stmt = $this->db->prepare(
        "SELECT COUNT(*) FROM clientts
        WHERE client_id = ? AND service_id = ? AND date = ?"
      );
      $stmt->execute([$patient_id, $service_id, $date]);

      if ($stmt->fetchColumn() > 0) {
        $this->db->rollBack();
        return ['already_exists' => true];
      }

      /* =============================
        GET PATIENT CODE
      ============================== */
      $stmt = $this->db->prepare(
        "SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1"
      );
      $stmt->execute([$patient_id]);
      $patientId = $stmt->fetchColumn();
      $patientCode = str_pad($patientId, 6, '0', STR_PAD_LEFT);

      if (!$patientCode) {
        throw new Exception("Patient code not found");
      }

      /* =============================
        GET FOSA
      ============================== */
      $stmt = $this->db->query(
        "SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1"
      );
      $fosaid = str_pad((int)$stmt->fetchColumn(), 4, '0', STR_PAD_LEFT);

      /* =============================
        FORMAT DATE
      ============================== */
      $year  = date('y');
      $month = date('m');
      $day   = date('d');

      /* =============================
        BUILD VISIT CODE
      ============================== */
      $visit = "v-$year$month$day-$fosaid-$patientCode";

      /* =============================
        TOKEN (PER SERVICE / DAY)
      ============================== */
      $stmt = $this->db->prepare(
        "SELECT COALESCE(MAX(token),0) + 1
        FROM clientts
        WHERE service_id = ? AND date = ?"
      );

      if ($stmt->fetchColumn() > 0) {
        $this->db->rollBack();
        return ['already_exists' => true];
      }

      /* =============================
        GET PATIENT CODE
      ============================== */
      $stmt = $this->db->prepare(
        "SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1"
      );
      $stmt->execute([$patient_id]);
      $patientId = $stmt->fetchColumn();
      $patientCode = str_pad($patientId, 6, '0', STR_PAD_LEFT);

      if (!$patientCode) {
        throw new Exception("Patient code not found");
      }

      /* =============================
        GET FOSA
      ============================== */
      $stmt = $this->db->query(
        "SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1"
      );
      $fosaid = str_pad((int)$stmt->fetchColumn(), 4, '0', STR_PAD_LEFT);

      /* =============================
        FORMAT DATE
      ============================== */
      $year  = date('y');
      $month = date('m');
      $day   = date('d');

      /* =============================
        BUILD VISIT CODE
      ============================== */
      $visit = "v-$year$month$day-$fosaid-$patientCode";

      /* =============================
        TOKEN (PER SERVICE / DAY)
      ============================== */
      $stmt = $this->db->prepare(
        "SELECT COALESCE(MAX(token),0) + 1
        FROM clientts
        WHERE service_id = ? AND date = ?"
      );
      $stmt->execute([$service_id, $date]);
      $token = (int)$stmt->fetchColumn();
      $token = (int)$stmt->fetchColumn();

      /* =============================
        INSERT VISIT
      ============================== */
      $stmt = $this->db->prepare(
        "INSERT INTO clientts
        (client_id, service_id, visits, token, date, time, user_id)
        VALUES (?, ?, ?, ?, ?, NOW(), ?)"
      );

      $stmt->execute([
        $patient_id,
        $service_id,
        $visit,
        $token,
        $date,
        $user_id
      ]);

      $this->db->commit();

      return [
        'success' => true,
        'visit'   => $visit,
        'token'   => $token
      ];

      /* =============================
        INSERT VISIT
      ============================== */
      $stmt = $this->db->prepare(
        "INSERT INTO clientts
        (client_id, service_id, visits, token, date, time, user_id)
        VALUES (?, ?, ?, ?, ?, NOW(), ?)"
      );

      $stmt->execute([
        $patient_id,
        $service_id,
        $visit,
        $token,
        $date,
        $user_id
      ]);

      $this->db->commit();

      return [
        'success' => true,
        'visit'   => $visit,
        'token'   => $token
      ];

    } catch (Exception $e) {
      $this->db->rollBack();
      return [
        'success' => false,
        'error'   => $e->getMessage()
      ];
    }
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
      
      $stmt = $this->db->prepare(
        "SELECT id FROM insurance_patients WHERE categorie = ? AND insu_id = ?"
      );
    }else{
      $stmt = $this->db->prepare(
        "SELECT id FROM insurance_patients WHERE percentage = ? AND insu_id = ?"
      );
    }
    
    $stmt->execute([$percentage, $insurance_id]);
    $insurance_patient_id = $stmt->fetchColumn();

    return $insurance_patient_id;
      $this->db->rollBack();
      return [
        'success' => false,
        'error'   => $e->getMessage()
      ];
    }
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
      
      $stmt = $this->db->prepare(
        "SELECT id FROM insurance_patients WHERE categorie = ? AND insu_id = ?"
      );
    }else{
      $stmt = $this->db->prepare(
        "SELECT id FROM insurance_patients WHERE percentage = ? AND insu_id = ?"
      );
    }
    
    $stmt->execute([$percentage, $insurance_id]);
    $insurance_patient_id = $stmt->fetchColumn();

    return $insurance_patient_id;
  }
}

