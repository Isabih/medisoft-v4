<?php

require_once '../models/ReferralModel.php';
require_once __DIR__ . '/../models/ReferralDiagnosticModel.php';
require_once __DIR__ . '/../../app/models/plaintes/PlainteModel.php';
require_once __DIR__ . '/../../config/hie_link.php';
require_once __DIR__ . '/../config/receiving_services.php';

class ReferralController
{
  private $model;

  public function __construct()
  {
    $this->model = new ReferralModel();
  }

  public function saveReferral()
  {

    /*
        |--------------------------------------------------------------------------
        | GET FORM DATA
        |--------------------------------------------------------------------------
        */

    $data = [

      'client_id'                   => trim($_POST['client_id'] ?? ''),
      'referral_type'               => trim($_POST['referral_type'] ?? ''),
      'referral_date'               => trim($_POST['referral_date'] ?? ''),
      'referral_reason_id'          => trim($_POST['referral_reason_id'] ?? ''),
      'receiving_facility_id'       => trim($_POST['receiving_facility_id'] ?? ''),
      'referral_status'             => trim($_POST['referral_status'] ?? ''),
      'ambulance_call_time'         => trim($_POST['ambulance_call_time'] ?? '') ?: null,
      'departure_time'              => trim($_POST['departure_time'] ?? '') ?: null,
      'receiving_clinician_contact' => trim($_POST['receiving_clinician_contact'] ?? ''),
      'receiving_clinician_name'    => trim($_POST['receiving_clinician_name'] ?? ''),
      'receiving_clinician_title'   => trim($_POST['receiving_clinician_title'] ?? '') ?: null,
      'insurance_type'              => trim($_POST['insurance_type'] ?? ''),
      'caregiver_id'                => trim($_POST['caregiver_id'] ?? '') ?: null,
      'caregiver_contact'           => trim($_POST['caregiver_contact'] ?? ''),
      'service_type'                => trim($_POST['service_type'] ?? ''),
      'receiving_service'           => RhieReceivingServices::normalize($_POST['receiving_service'] ?? null),
      'visit_date'                  => trim($_POST['visit_date'] ?? ''),
      'rhie_transfer_type'          => trim($_POST['rhie_transfer_type'] ?? '') ?: '2',
      'transport_type'              => trim($_POST['transport_type'] ?? '') ?: null,
      'ambulance_source'            => trim($_POST['ambulance_source'] ?? '') ?: null,
      'provider_facility_id'        => trim($_POST['provider_facility_id'] ?? '') ?: null,
      'private_provider_name'       => trim($_POST['private_provider_name'] ?? '') ?: null,
      'provider_phone'              => trim($_POST['provider_phone'] ?? '') ?: null,
      'parent_referral_id'          => trim($_POST['parent_referral_id'] ?? '') ?: null,
      'transport_required'          => trim($_POST['transport_required'] ?? '') === '1' ? 1 : 0,
      'ambulance_id'                => trim($_POST['ambulance_id'] ?? '') ?: null,
      'vehicle_registration'        => trim($_POST['vehicle_registration'] ?? '') ?: null,
      'transport_comments'          => trim($_POST['transport_comments'] ?? '') ?: null,
      'recorded_by'                 => (int) ($_SESSION['user_id'] ?? 0) ?: null,

    ];

    if (($data['caregiver_id'] === null || $data['caregiver_id'] === '')
        && !empty($_SESSION['user_id'])) {
      $data['caregiver_id'] = (string) $_SESSION['user_id'];
    }

    if (($data['transport_type'] ?? '') !== '' && in_array((string) $data['transport_type'], ['1', '3', '4'], true)) {
      $data['transport_required'] = 1;
    }

    $plainteModel = new PlainteModel($this->model->getConnection());
    $diagnosticModel = new ReferralDiagnosticModel($this->model->getConnection());
    $visitDate = $data['visit_date'];
    $clientId = (int) $data['client_id'];

    if ($clientId <= 0 || !$plainteModel->isValidVisitDate($visitDate)) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Complaint is required before referral.',
        'errors' => ['Complaint is required before referral.'],
      ]);
      exit;
    }

    if (!$plainteModel->hasComplaintVitalSign($clientId, $visitDate)) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Complaint is required before referral.',
        'errors' => ['Complaint is required before referral.'],
      ]);
      exit;
    }

    if (!$diagnosticModel->hasActiveDiagnostic($clientId, $visitDate)) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Diagnostic is required before referral.',
        'errors' => ['Diagnostic is required before referral.'],
      ]);
      exit;
    }

    $rawReceivingService = trim((string) ($_POST['receiving_service'] ?? ''));
    if ($rawReceivingService !== '' && !RhieReceivingServices::isAllowed($rawReceivingService)) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Receiving service must be chosen from the list.',
        'errors' => ['Receiving service must be chosen from the list.'],
      ]);
      exit;
    }


    /*
        |--------------------------------------------------------------------------
        | DEBUG
        |--------------------------------------------------------------------------
        */

    error_log(print_r($data, true));


    /*
        |--------------------------------------------------------------------------
        | VALIDATION
        |--------------------------------------------------------------------------
        */

    $errors = $this->validateReferralData($data);

    /*
        |--------------------------------------------------------------------------
        | RETURN ERRORS
        |--------------------------------------------------------------------------
        */

    if (!empty($errors)) {

      echo json_encode([
        "status" => "error",
        "errors" => $errors
      ]);

      exit;
    }

    $data['caregiver_contact'] = $this->model->getUserContact((int) $data['caregiver_id']);

    /*
        |--------------------------------------------------------------------------
        | FORMAT DATETIME — keep referral calendar day aligned with visit_date
        | (diagnosis/vitals/complaint are keyed by visit_date).
        |--------------------------------------------------------------------------
        */

    $visitDay = date('Y-m-d', strtotime((string) $data['visit_date']));
    $referralTs = strtotime((string) $data['referral_date']);
    if ($visitDay !== '1970-01-01' && $referralTs !== false) {
      // Preserve time-of-day from referral_date, but force the visit calendar day.
      $data['referral_date'] = $visitDay . ' ' . date('H:i:s', $referralTs);
    }

    $data['referral_date'] =
      date('Y-m-d H:i:s', strtotime($data['referral_date']));

    if ($data['ambulance_call_time']) {

      $data['ambulance_call_time'] =
        date('Y-m-d H:i:s', strtotime($data['ambulance_call_time']));
    }

    if ($data['departure_time']) {

      $data['departure_time'] =
        date('Y-m-d H:i:s', strtotime($data['departure_time']));
    }


    /*
        |--------------------------------------------------------------------------
        | INSERT
        |--------------------------------------------------------------------------
        */

    $insert = $this->model->insertReferral($data);

    $referralId = null;
    $diagWarning = null;
    $wasUpdate = false;

    if (is_int($insert) && $insert > 0) {
      $referralId = $insert;
    } elseif (is_array($insert) && isset($insert['referral_id']) && (int) $insert['referral_id'] > 0) {
      $referralId = (int) $insert['referral_id'];
      $diagWarning = $insert['diag_warning'] ?? null;
      $wasUpdate = !empty($insert['updated']);
    }

    if ($referralId !== null) {
      $response = [
        "status" => "success",
        "message" => $wasUpdate
          ? "Referral updated successfully"
          : "Referral saved successfully",
        "referral_id" => $referralId,
        "updated" => $wasUpdate,
      ];

      if ($diagWarning) {
        $response['diag_warning'] = $diagWarning;
      }

      $facilityId = (int) ($_POST['facility_id'] ?? resolveFacilityIdFromDbName() ?? 0);

      if ($facilityId > 0) {
        try {
          require_once __DIR__ . '/../../rhie-local/services/RealtimeTransferService.php';
          $db = $this->model->getConnection();
          $transferService = new RealtimeTransferService();
          $hieResult = $transferService->processAfterReferralSave(
            $db,
            $facilityId,
            (int) $data['client_id'],
            $data['referral_date'],
            $referralId,
            false,
            $wasUpdate
          );

          $response['hie_upload'] = $hieResult;

          if (!empty($hieResult['success'])) {
            $response['message'] = $wasUpdate
              ? 'Referral updated and transfer re-sent to HIE (receiving hospital sees latest).'
              : 'Referral saved and transfer sent to HIE.';
          } elseif (!empty($hieResult['message'])) {
            $response['message'] = ($wasUpdate ? 'Referral updated. ' : 'Referral saved. ')
              . $hieResult['message'];
          }
        } catch (Throwable $e) {
          $response['hie_upload'] = [
            'success' => false,
            'message' => $e->getMessage(),
          ];
          $response['message'] = ($wasUpdate ? 'Referral updated locally. ' : 'Referral saved locally. ')
            . 'HIE transfer will retry in background.';
        }
      }

      echo json_encode($response);
    } else {
      $message = is_array($insert) ? ($insert['message'] ?? 'Failed to save referral') : 'Failed to save referral';

      if (is_array($insert) && !empty($insert['duplicate'])) {
        echo json_encode([
          'status' => 'error',
          'errors' => [$message],
          'message' => $message,
        ]);
      } else {
        echo json_encode([
          'status' => 'error',
          'message' => $message,
        ]);
      }
    }

    exit;
  }

  // get reference reason list from Table: reference_reasons
  public function getReferenceReasons()
  {
    $result = $this->model->getReferenceReasons();
    echo json_encode($result);
  }

  // get list of facilities from Table: reference_hospital
  public function getFacilities()
  {
    $result = $this->model->getFacilities();
    echo json_encode($result);
  }

  // get lis of users with post

  public function getUsers()
  {
    $result = $this->model->getUsers();
    echo json_encode($result);
  }

  public function updateCaregiverContact()
  {
    $userId = trim($_POST['user_id'] ?? '');
    $contact = trim($_POST['contact'] ?? '');

    if ($userId === '') {
      echo json_encode([
        'status' => 'error',
        'message' => 'Health care provider is required',
      ]);
      exit;
    }

    if (!preg_match('/^07\d{8}$/', $contact)) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Phone number must be 10 digits and start with 07 (e.g. 0781234567)',
      ]);
      exit;
    }

    if (!$this->userExists((int) $userId)) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Health care provider not found',
      ]);
      exit;
    }

    if (!$this->model->updateUserContact((int) $userId, $contact)) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Failed to update phone number',
      ]);
      exit;
    }

    $this->model->updateUserRhieProfile((int) $userId, [
      'contact'             => ReferralModel::normalizeContact($contact),
      'license_number'      => trim($_POST['license_number'] ?? '') ?: null,
      'qualification_code'  => trim($_POST['qualification_code'] ?? '') ?: null,
      'specialty_code'      => trim($_POST['specialty_code'] ?? '') ?: null,
    ]);

    echo json_encode([
      'status' => 'success',
      'message' => 'Phone number updated successfully',
      'contact' => ReferralModel::normalizeContact($contact),
      'license_number' => trim($_POST['license_number'] ?? ''),
      'qualification_code' => trim($_POST['qualification_code'] ?? ''),
      'specialty_code' => trim($_POST['specialty_code'] ?? ''),
    ]);
    exit;
  }

  private function userExists(int $userId): bool
  {
    $stmt = $this->model->getConnection()->prepare(
      'SELECT COUNT(*) FROM users WHERE id = :id'
    );
    $stmt->execute([':id' => $userId]);

    return (int) $stmt->fetchColumn() > 0;
  }

  /**
   * @param array<string, mixed> $data
   * @return list<string>
   */
  private function validateReferralData(array $data): array
  {
    $errors = [];

    if ($data['client_id'] === '') {
      $errors[] = 'Client ID is required';
    }

    if ($data['referral_type'] === '') {
      $errors[] = 'Referral type is required';
    }

    if ($data['referral_date'] === '') {
      $errors[] = 'Referral date is required';
    }

    if ($data['referral_reason_id'] === '') {
      $errors[] = 'Referral reason is required';
    }

    if ($data['receiving_facility_id'] === '') {
      $errors[] = 'Receiving facility is required';
    }

    if ($data['referral_status'] === '') {
      $errors[] = 'Referral status is required';
    }

    if ($data['insurance_type'] === '') {
      $errors[] = 'Insurance type is required';
    }

    if ($data['service_type'] === '') {
      $errors[] = 'Service type is required';
    }

    if ($data['caregiver_id'] === null || $data['caregiver_id'] === '') {
      $errors[] = 'Referring health care provider is required';
    } elseif ($this->model->getUserContact((int) $data['caregiver_id']) === null) {
      $errors[] = 'This health care provider does not have a registered phone number. Please update the contact information before creating a referral.';
    }

    if ($data['referral_type'] === '1') {
      if ($data['ambulance_call_time'] === null || $data['ambulance_call_time'] === '') {
        $errors[] = 'Ambulance call time is required for emergency referrals';
      }

      if ($data['departure_time'] === null || $data['departure_time'] === '') {
        $errors[] = 'Departure time is required for emergency referrals';
      }
    }

    if ($data['transport_type'] === null || $data['transport_type'] === '') {
      $errors[] = 'Transport type is required';
    }

    if ($data['transport_type'] === '1') {
      if ($data['ambulance_source'] === null || $data['ambulance_source'] === '') {
        $errors[] = 'Ambulance source is required when transport is ambulance';
      }

      if ($data['ambulance_source'] === '2' && ($data['provider_facility_id'] === null || $data['provider_facility_id'] === '')) {
        $errors[] = 'Provider facility is required when ambulance is borrowed from another facility';
      }

      if ($data['ambulance_source'] === '3') {
        if ($data['private_provider_name'] === null || trim((string) $data['private_provider_name']) === '') {
          $errors[] = 'Private provider name is required for private ambulance transport';
        }
      }
    }

    if ($data['rhie_transfer_type'] === '3' && ($data['parent_referral_id'] === null || $data['parent_referral_id'] === '')) {
      $errors[] = 'Original referral is required for counter-referral';
    }

    if ($data['client_id'] !== '' && $data['referral_date'] !== '') {
      $referralTimestamp = strtotime($data['referral_date']);
      if ($referralTimestamp !== false) {
        $calendarDate = date('Y-m-d', $referralTimestamp);
        if ($this->model->hasReferralForClientOnDate((int) $data['client_id'], $calendarDate)) {
          $errors[] = ReferralModel::DUPLICATE_REFERRAL_MESSAGE;
        }
      }
    }

    return $errors;
  }
}