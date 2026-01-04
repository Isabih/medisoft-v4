<?php
// app/controllers/PatientController.php

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0); // IMPORTANT: do NOT output HTML errors

require_once __DIR__ . '/../models/Patient.php';

class PatientController
{
  private Patient $patientModel;

  public function __construct()
  {
    $this->patientModel = new Patient();
  }

  public function handleRequest()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request method'
      ]);
      exit;
    }

    $post = $_POST;

    // -------------------------------
    // BUILD DATA SAFELY
    // -------------------------------
    $data = [
      'insurance_code' => $post['insuranceNumber'] ?? '',
      'nida'     => htmlspecialchars($post['nida'] ?? ''),
      'upid'    => htmlspecialchars($post['upid'] ?? ''),
      'date' => $post['date'] ?? date('Y-m-d'),
      'age' => htmlspecialchars(
        ($post['dob_year'] ?? '') . '-' .
        ($post['dob_month'] ?? '') . '-' .
        ($post['dob_day'] ?? '')
      ),
      'family_name' => htmlspecialchars($post['familyName'] ?? ''),
      'given_name'  => htmlspecialchars($post['givenName'] ?? ''),
      'beneficiary'   => htmlspecialchars($post['beneficiary'] ?? ''),
      'district' => (int) ($post['district'] ?? 0),
      'section'  => (int) ($post['section'] ?? 0),
      'sector'   => (int) ($post['sector'] ?? 0),
      'cellule'  => (int) ($post['cellule'] ?? 0),
      'village'  => (int) ($post['village'] ?? 0),
      'sex' => htmlspecialchars($post['sex'] ?? ''),
      'tel' => htmlspecialchars($post['phone'] ?? ''),
      'insurance_id'   => $post['percentage'] ?? '',
      'chef'          => htmlspecialchars($post['chefHouseholdName'] ?? ''),
      'service_id' => (int) ($post['service_id'] ?? 0),
      'serie' => $post['serie'] ?? '',
      'adherent' => $post['adherent'] ?? '',
      'department_aff'=> htmlspecialchars($post['departement'] ?? ''),
      'marital_status' => htmlspecialchars($post['marital'] ?? ''),
      'father_name' => htmlspecialchars($post['fatherName'] ?? ''),
      'mother_name' => htmlspecialchars($post['motherName'] ?? ''),
      'spouse_name' => htmlspecialchars($post['spouse'] ?? ''),

      // 'num_affiliation' => htmlspecialchars($post['num_affiliation'] ?? ''),

      'disability' => (int) ($post['disability'] ?? 0),
      'prisoner'  => (int) ($post['prisoner'] ?? 0),

      'user_id' => isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : (int) ($post['user_id'] ?? 0),

      'doctype' => htmlspecialchars($post['documentType'] ?? ''),
    ];

    // ===============================
    // INSERT PATIENT
    // ===============================
    $patient_id = $this->patientModel->insertPatient($data);

    if (!$patient_id) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Error inserting patient'
      ]);
      exit;
    }

    // ===============================
    // INSERT SERVICE
    // ===============================
    $this->patientModel->insertService(
      $patient_id,
      $data['service_id'],
      $data['date']
    );

    echo json_encode([
      'status' => 'success',
      'patient_id' => $patient_id,
      'date' => $data['date'],
      'service_id' => $data['service_id']
    ]);
    exit;
  }
}

$controller = new PatientController();
$controller->handleRequest();

