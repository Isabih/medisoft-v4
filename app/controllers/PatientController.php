<?php
// app/controllers/PatientController.php

header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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
      $age = $post['dob_year'] . '-' . $post['dob_month'] . '-' . $post['dob_day'] ?? date('Y-m-d');
      $percentage = $this->patientModel->getInsuranceId($post['percentage'], $post['insurance']);

      if (isset($post['sex'])) {
        $sex = null;
        if (($post['sex']) === 'Male' || $post['sex'] === '1') {
          $sex = 1;
        } elseif (($post['sex']) === 'Female' || $post['sex'] === '2') {
          $sex = 2;
        }
      }

      if (isset($post['marital'])) {
        $marital_status = null;
        if (($post['marital']) === 'Single' || $post['marital'] === '1') {
          $marital_status = 1;
        } elseif (($post['marital']) === 'Married' || $post['marital'] === '2') {
          $marital_status = 2;
        } elseif (($post['marital']) === 'Divorced' || $post['marital'] === '3') {
          $marital_status = 3;
        } elseif (($post['marital']) === 'Separated' || $post['marital'] === '4') {
          $marital_status = 4;
        } elseif (($post['marital']) === 'Widowed' || $post['marital'] === '5') {
          $marital_status = 5;
        }
      }

      /* =============================
         dapartment affiliation
      ============================== */
      if ($post['insurance'] == 'prisoner') {
        $department_aff = $post['station'] ?? null;
      } else if ($post['insurance'] == 'musa') {
        $department_aff = $post['zone'] ?? null;
      } else {
        $department_aff = $post['departement'];
      }

      /* =============================
         FORMAT NAMES
      ============================== */
      function formatName(?string $value): ?string
      {
        if (!$value) {
          return null;
        }

        return mb_convert_case(
          mb_strtolower(trim($value), 'UTF-8'),
          MB_CASE_TITLE,
          'UTF-8'
        );
      }

      /* =============================
         BUILD DATA
      ============================== */

      $data = [
        'insurance_code' => $post['insuranceNumber'] ?? null,
        'insurance_id'   => $percentage ?? null,

        'nida' => $post['nida'] ?? null,
        'upid' => $post['upid'] ?? null,
        'cbhi_nida' => $post['cbhi_nida'] ?? null,

        'family_name' => formatName($post['familyName'] ?? null),
        'given_name'  => formatName($post['givenName'] ?? null),
        'beneficiary' => formatName($post['beneficiary'] ?? null),
        'chef'        => formatName($post['chefHouseholdName'] ?? null),

        'district' => (int)($post['district'] ?? 1),
        'section'  => (int)($post['section'] ?? 1),
        'sector'   => (int)($post['sector'] ?? 1),
        'cell'  => (int)($post['cell'] ?? 1),
        'village'  => (int)($post['village'] ?? 1),

        'sex' => $sex,
        'marital_status' => $marital_status,

        'father_name' => formatName($post['fatherName'] ?? null),
        'mother_name' => formatName($post['motherName'] ?? null),
        'spouse_name' => formatName($post['spouse'] ?? null),

        'tel' => $post['phone'] ?? null,
        'num_affiliation' => $post['num_affiliation'] ?? null,
        'serie' => $post['serie'] ?? null,
        'adherent' => formatName($post['adherent'] ?? null),

        'department_aff' => $department_aff ?? 'Z',
        'disability' => (int)($post['disability'] ?? 0),
        'prisoner'  => (int)($post['prisoner'] ?? 0),

        'doctype' => $post['documentType'] ?? null,
        'age' => $age,

        'service_id' => (int)($post['service_id'] ?? 1),
        'date' => $post['date'] ?? date('Y-m-d'),
        'user_id' => (int)($post['user_id'] ?? 1),
      ];
      echo json_encode([
        'debug' => true,
        'serie' => $data['serie'],
        'adherent' => $data['adherent'],
        'raw_post_serie' => $post['serie'] ?? null,
        'raw_post_adherent' => $post['adherent'] ?? null,
      ]);
      exit;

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