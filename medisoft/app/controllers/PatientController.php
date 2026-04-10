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
      $this->jsonResponse('error', 'Invalid request method');
    }

    try {
      /* =============================
               GET INPUT (JSON or FORM)
            ============================== */
      $raw  = file_get_contents('php://input');
      $json = json_decode($raw, true);
      $post = is_array($json) ? $json : $_POST;

      /* =============================
               SAFE VARIABLES
            ============================== */
      $insurance = $post['insurance'] ?? null;

      /* =============================
               DATE OF BIRTH
            ============================== */
      $age = isset($post['dob_year'], $post['dob_month'], $post['dob_day'])
        ? $post['dob_year'] . '-' . $post['dob_month'] . '-' . $post['dob_day']
        : date('Y-m-d');

      /* =============================
               INSURANCE
            ============================== */
      $percentage = $this->patientModel->getInsuranceId(
        $post['percentage'] ?? null,
        $insurance
      );

      /* =============================
               SEX & MARITAL STATUS
            ============================== */
      $sex = match ($post['sex'] ?? null) {
        'Male', '1'   => 1,
        'Female', '2' => 2,
        default       => null
      };

      $marital_status = match ($post['marital'] ?? null) {
        'Single', '1'     => 1,
        'Married', '2'    => 2,
        'Divorced', '3'  => 3,
        'Separated', '4' => 4,
        'Widowed', '5'   => 5,
        default          => null
      };

      /* =============================
               DEPARTMENT AFFILIATION
            ============================== */
      if ($insurance === 'prisoner') {
        $department_aff = $post['station'] ?? null;
      } elseif ($insurance === 'musa') {
        $department_aff = $post['zone'] ?? null;
      } else {
        $department_aff = $post['department'] ?? null; // fixed typo
      }

      /* =============================
               BUILD DATA
            ============================== */
      $data = [
        'insurance_code' => $post['insuranceNumber'] ?? null,
        'insurance_id'   => $percentage ?? null,

        'nida'       => $post['nida'] ?? null,
        'upid'       => $post['upid'] ?? null,
        'cbhi_nida'  => $post['cbhi_nida'] ?? null,

        'family_name' => $this->formatName($post['familyName'] ?? null),
        'given_name'  => $this->formatName($post['givenName'] ?? null),
        'beneficiary' => $this->formatName($post['beneficiary'] ?? null),
        'chef'        => $this->formatName($post['chefHouseholdName'] ?? null),

        'district' => isset($post['district']) ? (int)$post['district'] : 1,
        'section'  => isset($post['section']) ? (int)$post['section'] : 1,
        'sector'   => isset($post['sector']) ? (int)$post['sector'] : 1,
        'cell'     => isset($post['cell']) ? (int)$post['cell'] : 1,
        'village'  => isset($post['village']) ? (int)$post['village'] : 1,

        'sex'            => $sex,
        'marital_status' => $marital_status,

        'father_name' => $this->formatName($post['fatherName'] ?? null),
        'mother_name' => $this->formatName($post['motherName'] ?? null),
        'spouse_name' => $this->formatName($post['spouse'] ?? null),

        'tel' => $post['phone'] ?? null,

        'num_affiliation' => $post['num_affiliation'] ?? null,
        'serie'           => $post['serie'] ?? null,
        'adherent'        => $this->formatName($post['adherent'] ?? null),

        'department_aff' => $department_aff ?? 'Z',
        'disability'     => isset($post['disability']) ? (int)$post['disability'] : 0,
        'prisoner'       => isset($post['prisoner']) ? (int)$post['prisoner'] : 0,

        'doctype' => $post['documentType'] ?? null,
        'age'     => $age,

        'service_id' => isset($post['service_id']) ? (int)$post['service_id'] : 1,
        'date'       => $post['date'] ?? date('Y-m-d'),
        'user_id'    => isset($post['user_id']) ? (int)$post['user_id'] : 1,
      ];

      /* =============================
               INSERT PATIENT
            ============================== */
      $patient_id = $this->patientModel->insertPatient($data);

      if (!$patient_id) {
        $this->jsonResponse('error', 'Unable to insert patient');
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
        $this->jsonResponse('success', 'Service already exists', [
          'patient_id' => $patient_id,
          'service_exists' => true
        ]);
      }

      /* =============================
               SUCCESS RESPONSE
            ============================== */
      $this->jsonResponse('success', 'Patient created successfully', [
        'patient_id' => $patient_id,
        'service_id' => $data['service_id'],
        'date'       => $data['date']
      ]);
    } catch (Exception $e) {
      $this->jsonResponse('error', $e->getMessage());
    }
  }

  /* =============================
       HELPERS
    ============================== */

  private function formatName(?string $value): ?string
  {
    if (!$value) return null;

    return mb_convert_case(
      mb_strtolower(trim($value), 'UTF-8'),
      MB_CASE_TITLE,
      'UTF-8'
    );
  }

  private function jsonResponse(string $status, string $message, array $extra = [])
  {
    echo json_encode(array_merge([
      'status'  => $status,
      'message' => $message
    ], $extra));

    exit;
  }
}

/* =============================
   RUN CONTROLLER
============================== */
$controller = new PatientController();
$controller->handleRequest();