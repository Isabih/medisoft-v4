<?php
// app/controllers/PatientController.php

header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../models/Patient.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (
    empty($_SESSION['name']) ||
    empty($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] <= 0
) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'code' => 'login',
        'message' => 'Medisoft login required.'
    ]);
    exit;
}

/* 12 Dec 2026: the old "$_SESSION['timeout'] older than 15 minutes -> Session expired" check is removed.
   That value is only refreshed by a few pages, so someone working for 15 minutes in another module (HIV Care
   registration...) got "Session expired. Log in again." while still active and still signed in.
   Idle sign-out is done for every page by config/idle_timeout.php (loaded through link2.php by models/Patient.php
   above): real inactivity of 15 minutes ends the session and answers 401 {code:"idle"}; activity keeps it alive. */

$_SESSION['timeout'] = time();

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
        'user_id' => (int) $_SESSION['user_id'],
      ];

      /* =============================
         EDEN CARE AUTHORIZATION CHECK
      ============================== */
      $isEdenCare = strtolower(
        trim((string) ($post['insurance'] ?? ''))
      ) === 'eden care';

      /*
       * A prior Eden Care patient binding must not survive
       * a different registration attempt.
       */
      if (!$isEdenCare) {
        unset($_SESSION['edencare_registered_visit']);
      }


      if ($isEdenCare) {
        $authCode = (string) (
          $_SESSION['edencare_authorization_code'] ?? ''
        );

        $eligibleCode = (string) (
          $_SESSION['edencare_eligibility_checked'] ?? ''
        );

        $verifiedMember = (string) (
          $_SESSION['edencare_verified_member_number'] ?? ''
        );

        $submittedMember = trim(
          (string) ($post['insuranceNumber'] ?? '')
        );

        if (
          $authCode === '' ||
          $eligibleCode === '' ||
          $verifiedMember === '' ||
          $submittedMember === '' ||
          !hash_equals($authCode, $eligibleCode) ||
          !hash_equals($verifiedMember, $submittedMember)
        ) {
          http_response_code(403);
          echo json_encode([
            'status' => 'error',
            'message' => 'Eden Care authorization or eligibility is not verified.'
          ]);
          exit;
        }
      }

      /* =============================
         EDEN CARE PRE-INSERT SAFETY GUARD
      ============================== */
      if ($isEdenCare) {

        /*
         * A previously saved patient must never be
         * inserted again through this registration flow.
         */
        if (!empty($_SESSION['edencare_registered_visit'])) {
          http_response_code(409);
          echo json_encode([
            'status' => 'error',
            'message' => 'An Eden Care patient is already registered in this session. Check the existing visit status instead.'
          ]);
          exit;
        }

        /*
         * Fail closed if the integration configuration
         * is missing or cannot be read.
         */
        $edenEnvFile = dirname(__DIR__, 2) . '/.env';
        $edenWritesEnabled = false;

        if (is_readable($edenEnvFile)) {
          $edenConfig = file_get_contents($edenEnvFile);

          if ($edenConfig !== false) {
            $edenMatches = [];

            preg_match_all(
              '/^\\s*EDENCARE_ENABLE_WRITE\\s*=\\s*([^\\r\\n]*)$/m',
              $edenConfig,
              $edenMatches
            );

            if (count($edenMatches[1]) === 1) {
              $edenWritesEnabled = in_array(
                trim(trim($edenMatches[1][0]), chr(34) . chr(39) . ' '),
                ['1'],
                true
              );
            }
          }
        }

        /*
         * Local registration remains possible while Ginja writes
         * are disabled. The visit must remain pending/reserved.
         */
        $edenStartVisitPending = !$edenWritesEnabled;
      }

      /*
       * Eden Care registration transaction.
       * All local database writes use the same connection.
       */
      $edenAtomicPdo = null;
      $registrationModel = $this->patientModel;

      if ($isEdenCare) {
        require_once __DIR__ . '/../../link2.php';

        $edenAtomicDb = new Database(true);
        $edenAtomicPdo = $edenAtomicDb->connect();

        $edenAtomicPdo->setAttribute(
          PDO::ATTR_ERRMODE,
          PDO::ERRMODE_EXCEPTION
        );

        $edenAtomicPdo->beginTransaction();
        $registrationModel = new Patient($edenAtomicPdo);
      }

      /* =============================
         INSERT PATIENT
      ============================== */
      $patient_id = $registrationModel->insertPatient($data);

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
      $serviceResult = $registrationModel->insertService(
        $patient_id,
        $data['service_id'],
        $data['date'],
        $data['user_id']
      );

      /* =============================
         PERSIST EDEN CARE VISIT RESERVATION
      ============================== */
      if ($isEdenCare) {
        require_once __DIR__ . '/../eden/VisitStartReservation.php';
        require_once __DIR__ . '/../../link2.php';

        $facilityCode = trim((string) (
          $_SESSION['edencare_verified_facility_id'] ?? ''
        ));

        if (
          $facilityCode === '' ||
          (int) $patient_id <= 0 ||
          (int) $_SESSION['user_id'] <= 0
        ) {
          throw new RuntimeException(
            'Eden Care visit reservation identity is incomplete.'
          );
        }

        if (
          !($edenAtomicPdo instanceof PDO) ||
          !$edenAtomicPdo->inTransaction()
        ) {
          throw new RuntimeException(
            'Eden Care registration transaction unavailable.'
          );
        }

        $reservationService = new VisitStartReservation(
          $edenAtomicPdo
        );

        $edenReservedVisit = $reservationService->reserve(
          $facilityCode,
          $authCode,
          (int) $patient_id,
          (int) $_SESSION['user_id']
        );

        if (
          empty($edenReservedVisit['id']) ||
          empty($edenReservedVisit['provider_visit_code'])
        ) {
          throw new RuntimeException(
            'Eden Care visit reservation failed.'
          );
        }
      }

      if ($isEdenCare) {
        if (
          !($edenAtomicPdo instanceof PDO) ||
          !$edenAtomicPdo->inTransaction()
        ) {
          throw new RuntimeException(
            'Eden Care registration transaction was lost.'
          );
        }

        $edenAtomicPdo->commit();
      }

      /* =============================
         EDEN CARE PATIENT BINDING
      ============================== */
      if ($isEdenCare) {
        if (
          (int) $patient_id <= 0 ||
          (int) $data['service_id'] <= 0 ||
          empty($data['date'])
        ) {
          throw new RuntimeException(
            'Invalid Eden Care patient or service registration.'
          );
        }

        $_SESSION['edencare_registered_visit'] = [
          'patient_id' => (int) $patient_id,
          'service_id' => (int) $data['service_id'],
          'service_date' => (string) $data['date'],
          'user_id' => (int) $_SESSION['user_id'],
          'authorization_code' => (string) $authCode,
          'member_number' => (string) $verifiedMember,
          'facility_id' => (string) (
            $_SESSION['edencare_verified_facility_id'] ?? ''
          ),
          'bound_at' => time(),
        ];
      }

      /* 12 Dec 2026: the person was already registered (same NIDA / UPID): no error, the visit is
         opened on the existing record and the page tells the user. */
      $existingPatient = $registrationModel->existingPatient;
      $existingInfo = $existingPatient ? [
        'patient_exists' => true,
        'existing_patient_name' => $existingPatient['name'],
        'existing_matched_by' => $existingPatient['matched_by'],
      ] : [];

      if (!empty($serviceResult['already_exists'])) {
        echo json_encode($existingInfo + [
          'status' => 'success',
          'patient_id' => $patient_id,
          'service_exists' => true,
          'service_id' => $data['service_id'],
          'date' => $data['date'],
          'eden_start_visit_pending' => $isEdenCare && !empty($edenStartVisitPending)
        ]);
        exit;
      }

      echo json_encode($existingInfo + [
        'status' => 'success',
        'patient_id' => $patient_id,
        'service_id' => $data['service_id'],
        'date' => $data['date'],
        'eden_start_visit_pending' => $isEdenCare && !empty($edenStartVisitPending)
      ]);
      exit;
    } catch (Throwable $e) {
      if (
        isset($edenAtomicPdo) &&
        $edenAtomicPdo instanceof PDO &&
        $edenAtomicPdo->inTransaction()
      ) {
        $edenAtomicPdo->rollBack();
      }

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
