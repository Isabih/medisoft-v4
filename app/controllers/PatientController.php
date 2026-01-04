<?php
// app/controllers/PatientController.php

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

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

    try {

      /* =============================
         BUILD DATA SAFELY
      ============================== */
      $raw = file_get_contents('php://input');
      $json = json_decode($raw, true);
      $post = is_array($json) ? $json : $_POST;
      $age = $post['dob_year'].'-'.$post['dob_month'].'-'.$post['dob_day'] ?? date('Y-m-d');
      if (isset($post['sex'])) {
        $sex = null;
        if (($post['sex']) === 'Male' || $post['sex'] === '1') {
          $sex = 1;
        } elseif (($post['sex']) === 'Female' || $post['sex'] === '2') {
          $sex = 2;
        }
      }

      if (isset($post['marital_status'])) {
        $marital_status = null;
        if (($post['marital_status']) === 'Single' || $post['marital_status'] === '1') {
          $marital_status = 1;
        } elseif (($post['marital_status']) === 'Married' || $post['marital_status'] === '2') {
          $marital_status = 2;
        } elseif (($post['marital_status']) === 'Divorced' || $post['marital_status'] === '3') {
          $marital_status = 3;
        } elseif (($post['marital_status']) === 'Separated' || $post['marital_status'] === '4') {
          $marital_status = 4;
        } elseif (($post['marital_status']) === 'Widowed' || $post['marital_status'] === '5') {
          $marital_status = 5;
        }
      }

      $data = [
        'insurance_code' => $post['insuranceNumber'] ?? null,
        'insurance_id'   => (int)($post['percentage'] ?? 1),

        'nida' => $post['nida'] ?? null,
        'upid' => $post['upid'] ?? null,

        'family_name' => $post['familyName'] ?? null,
        'given_name'  => $post['givenName'] ?? null,
        'beneficiary' => $post['beneficiary'] ?? null,
        'chef'        => $post['chefHouseholdName'] ?? null,

        'district' => (int)($post['district'] ?? 1),
        'section'  => (int)($post['section'] ?? 1),
        'sector'   => (int)($post['sector'] ?? 1),
        'cellule'  => (int)($post['cellule'] ?? 1),
        'village'  => (int)($post['village'] ?? 1),

        'sex' => $sex,
        'marital_status' => $marital_status,

        'father_name' => $post['fatherName'] ?? null,
        'mother_name' => $post['motherName'] ?? null,
        'spouse_name' => $post['spouse'] ?? null,

        'tel' => $post['phone'] ?? null,
        'num_affiliation' => $post['num_affiliation'] ?? null,
        'serie' => $post['serie'] ?? null,
        'adherent' => $post['adherent'] ?? null,

        'department_aff' => $post['departement'] ?? 'Z',
        'disability' => (int)($post['disability'] ?? 0),
        'prisoner'  => (int)($post['prisoner'] ?? 0),

        'doctype' => $post['documentType'] ?? null,
        'age' => $age ,

        'service_id' => (int)($post['service_id'] ?? 1),
        'date' => $post['date'] ?? date('Y-m-d'),
        'user_id' => (int)($post['user_id'] ?? 1),
      ];

      /* =============================
         INSERT PATIENT
      ============================== */
      $patient_id = $this->patientModel->insertPatient($data);

      if (!$patient_id) {
        echo json_encode([
          'status' => 'error',
          'message' => 'Unable to insert patient'
        ]);
        exit;
      }

      /* =============================
         INSERT SERVICE
      ============================== */
      $serviceResult = $this->patientModel->insertService(
        $patient_id,
        $data['service_id'],
        $data['date'],
        $data['user_id']
      );

      if (!empty($serviceResult['already_exists'])) {
        echo json_encode([
          'status' => 'success',
          'patient_id' => $patient_id,
          'service_exists' => true
        ]);
        exit;
      }

      echo json_encode([
        'status' => 'success',
        'patient_id' => $patient_id,
        'service_id' => $data['service_id'],
        'date' => $data['date']
      ]);
      exit;
    } catch (Exception $e) {
      echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
      ]);
      exit;
    }
  }
}

$controller = new PatientController();
$controller->handleRequest();

