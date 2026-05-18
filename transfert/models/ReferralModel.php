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

  public function insertReferral($data)
  {
    $sql = "INSERT INTO referral (

            client_id,
            referral_type,
            referral_date,
            referral_reason_id,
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

    return $stmt->execute([

      ':client_id'                   => $data['client_id'],
      ':referral_type'               => $data['referral_type'],
      ':referral_date'               => $data['referral_date'],
      ':referral_reason_id'          => $data['referral_reason_id'],
      ':referral_status'             => $data['referral_status'],
      ':ambulance_call_time'         => $data['ambulance_call_time'],
      ':departure_time'              => $data['departure_time'],
      ':receiving_clinician_contact' => $data['receiving_clinician_contact'],
      ':receiving_clinician_name'    => $data['receiving_clinician_name'],
      ':receiving_clinician_title'   => $data['receiving_clinician_title'],
      ':insurance_type'              => $data['insurance_type'],
      ':caregiver_id'                => $data['caregiver_id'],
      ':caregiver_contact'           => $data['caregiver_contact'],
      ':service_type'                => $data['service_type']

    ]);
  }

  // select reference reason list from Table: reference_reasons
  
  public function getReferenceReasons(){
    $sql = "SELECT * FROM reference_reasons WHERE 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC); 

  }

  // get lis of users with post
  public function getUsers(){
    $sql = "SELECT id,fullname,post,contact,role FROM users WHERE post NOT IN  ('laboratin','caissiere', 'accountant', 'manager') ";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
    
  }
}
