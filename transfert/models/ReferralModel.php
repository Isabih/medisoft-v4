<?php

require_once '../../link2.php';

class ReferralModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function getConnection(): PDO
  {
    return $this->conn;
  }

  public function insertReferral($data)
  {
    try {

      /*
        |--------------------------------------------------------------------------
        | START TRANSACTION
        |--------------------------------------------------------------------------
        */

      $this->conn->beginTransaction();

      /*
        |--------------------------------------------------------------------------
        | INSERT REFERRAL
        |--------------------------------------------------------------------------
        */

      $sql = "INSERT INTO referral (

                    client_id,
                    referral_type,
                    referral_date,
                    referral_reason_id,
                    reference_hospital_id,
                    referral_status,
                    ambulance_call_time,
                    departure_time,
                    receiving_clinician_contact,
                    receiving_clinician_name,
                    receiving_clinician_title,
                    insurance_type,
                    caregiver_id,
                    caregiver_contact,
                    service_type

                ) VALUES (

                    :client_id,
                    :referral_type,
                    :referral_date,
                    :referral_reason_id,
                    :reference_hospital_id,
                    :referral_status,
                    :ambulance_call_time,
                    :departure_time,
                    :receiving_clinician_contact,
                    :receiving_clinician_name,
                    :receiving_clinician_title,
                    :insurance_type,
                    :caregiver_id,
                    :caregiver_contact,
                    :service_type

                )";

      $stmt = $this->conn->prepare($sql);

      $stmt->execute([

        ':client_id' =>
        $data['client_id'],

        ':referral_type' =>
        $data['referral_type'],

        ':referral_date' =>
        $data['referral_date'],

        ':referral_reason_id' =>
        $data['referral_reason_id'],

        ':reference_hospital_id' =>
        $data['receiving_facility_id'],

        ':referral_status' =>
        $data['referral_status'],

        ':ambulance_call_time' =>
        $data['ambulance_call_time'],

        ':departure_time' =>
        $data['departure_time'],

        ':receiving_clinician_contact' =>
        $data['receiving_clinician_contact'],

        ':receiving_clinician_name' =>
        $data['receiving_clinician_name'],

        ':receiving_clinician_title' =>
        $data['receiving_clinician_title'],

        ':insurance_type' =>
        $data['insurance_type'],

        ':caregiver_id' =>
        $data['caregiver_id'],

        ':caregiver_contact' =>
        $data['caregiver_contact'],

        ':service_type' =>
        $data['service_type']

      ]);

      $referralId = (int) $this->conn->lastInsertId();

      /*
        |--------------------------------------------------------------------------
        | INSERT DIAG CLIENT
        |--------------------------------------------------------------------------
        */

      $diagSql = "INSERT INTO diag_client (

                        client_id,
                        diag_id,
                        diag_id_sec,
                        date,
                        ref,
                        reference_reason,
                        service,
                        user,
                        rhie_status,
                        time,
                        deleted

                    ) VALUES (

                        :client_id,
                        :diag_id,
                        :diag_id_sec,
                        :date,
                        :ref,
                        :reference_reason,
                        :service,
                        :user,
                        :rhie_status,
                        :time,
                        :deleted

                    )";

      $diagStmt = $this->conn->prepare($diagSql);

      $diagStmt->execute([

        ':client_id' => $data['client_id'],

        /*
            |--------------------------------------------------------------------------
            | MAIN DIAGNOSIS
            |--------------------------------------------------------------------------
            */

        ':diag_id' => $data['diag_id'] ?? 0,

        ':diag_id_sec' => 0,

        ':date' => $data['referral_date'],

        /*
        |--------------------------------------------------------------------------
        | REFERRAL FLAG
        |--------------------------------------------------------------------------
        */

        ':ref' => $data['receiving_facility_id'],

        /*
        |--------------------------------------------------------------------------
        | REFERRAL REASON
        |--------------------------------------------------------------------------
        */

        ':reference_reason' =>
        $data['referral_reason_id'],
        /*
        |--------------------------------------------------------------------------
        | SERVICE
        |--------------------------------------------------------------------------
        */

        ':service' => $data['service'] ?? null,

        ':user' => $data['user'] ?? 1,

        ':rhie_status' => 0,

        ':time' => date('Y-m-d H:i:s'),

        ':deleted' => 0

      ]);

      /*
        |--------------------------------------------------------------------------
        | COMMIT
        |--------------------------------------------------------------------------
        */

      $this->conn->commit();

      return $referralId;
    } catch (Exception $e) {

      /*
        |--------------------------------------------------------------------------
        | ROLLBACK
        |--------------------------------------------------------------------------
        */

      $this->conn->rollBack();

      return [

        'success' => false,

        'message' => $e->getMessage()

      ];
    }
  }
  // select reference reason list from Table: reference_reasons

  public function getReferenceReasons()
  {
    $sql = "SELECT * FROM reference_reasons WHERE 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // get list of facilities from Table: reference_hospital

  public function getFacilities()
  {
    $sql = "SELECT id,name FROM reference_hospital WHERE 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // get lis of users with post
  public function getUsers()
  {
    $sql = "SELECT id,fullname,post,contact,role FROM users WHERE post NOT IN  ('laboratin','caissiere', 'accountant', 'manager') ";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}