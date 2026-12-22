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

    $caregiverId = trim((string) ($_POST['caregiver_id'] ?? ''));
    if ($caregiverId === '') {
      // Hearts360 legacy field name
      $caregiverId = trim((string) ($_POST['referring_health_care_provider'] ?? ''));
    }

    $clinicianTitle = trim((string) ($_POST['receiving_clinician_title'] ?? ''));
    if ($clinicianTitle === '') {
      $clinicianTitle = $this->normalizeClinicianTitleAlias($_POST['clinician_title'] ?? null);
    }

    $insuranceType = $this->normalizeInsuranceType(trim((string) ($_POST['insurance_type'] ?? '')));
    $serviceType = $this->normalizeServiceType(trim((string) ($_POST['service_type'] ?? '')));

    $visitDate = trim((string) ($_POST['visit_date'] ?? ''));
    if ($visitDate === '') {
      $referralDateRaw = trim((string) ($_POST['referral_date'] ?? ''));
      if ($referralDateRaw !== '') {
        $ts = strtotime($referralDateRaw);
        if ($ts !== false) {
          $visitDate = date('Y-m-d', $ts);
        }
      }
    }

    $data = [

      'referral_id'                => (int) ($_POST['referral_id'] ?? 0),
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
      'receiving_clinician_title'   => $clinicianTitle !== '' ? $clinicianTitle : null,
      'insurance_type'              => $insuranceType,
      'caregiver_id'                => $caregiverId !== '' ? $caregiverId : null,
      'caregiver_contact'           => trim($_POST['caregiver_contact'] ?? ''),
      'service_type'                => $serviceType,
      'receiving_service'           => RhieReceivingServices::normalize($_POST['receiving_service'] ?? null),
      'visit_date'                  => $visitDate,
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
    $isExplicitEdit = (int) $data['referral_id'] > 0;
    // Match old medisoft: create and edit both push to HIE by default.
    // Edit forms ship resync_to_hie checked; unchecking it skips HIE for a local-only save.
    $resyncToHie = !$isExplicitEdit
        || !array_key_exists('resync_to_hie_present', $_POST)
        || (isset($_POST['resync_to_hie']) && $_POST['resync_to_hie'] === '1');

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

    // Everything that would stop the transfer (or the patient registration
    // right after it) at HIE must be present BEFORE the nurse saves — the
    // transfer is sent immediately on save (transfer-first), so a missing
    // item here would otherwise only surface as a failed send.
    $sendBlockingErrors = $this->validateSendBlockingData(
      $this->model->getConnection(),
      $clientId,
      $visitDate,
      $data
    );
    if (!empty($sendBlockingErrors)) {
      echo json_encode([
        'status' => 'error',
        'message' => $sendBlockingErrors[0],
        'errors' => $sendBlockingErrors,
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

      if ($isExplicitEdit && !$resyncToHie) {
        $response['message'] = 'Referral updated locally. HIE was not resynced.';
      } elseif ($resyncToHie && $facilityId <= 0) {
        $response['hie_upload'] = [
          'success' => false,
          'message' => 'Facility ID could not be resolved for HIE send.',
        ];
        $response['message'] = ($wasUpdate ? 'Referral updated locally. ' : 'Referral saved locally. ')
          . 'HIE send could not start because the facility ID is missing.';
      } elseif ($facilityId > 0 && $resyncToHie) {
        try {
          require_once __DIR__ . '/../../rhie-local/services/RealtimeTransferService.php';
          $db = $this->model->getConnection();
          $transferService = new RealtimeTransferService();
          // forceResync on edit; immediate=true so create/edit push now (no need for a second Edit click).
          $hieResult = $transferService->processAfterReferralSave(
            $db,
            $facilityId,
            (int) $data['client_id'],
            $data['referral_date'],
            $referralId,
            false,
            $wasUpdate || $isExplicitEdit,
            true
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
  /**
   * Hearts360 historically posted Dr/Nurse; Medisoft expects 1–4.
   */
  private function normalizeClinicianTitleAlias(?string $raw): string
  {
    $raw = trim((string) $raw);
    if ($raw === '') {
      return '';
    }
    if (ctype_digit($raw)) {
      return $raw;
    }
    $map = [
      'dr' => '1',
      'doctor' => '1',
      'nurse' => '2',
      'paramedic' => '3',
      'other' => '4',
    ];

    return $map[strtolower($raw)] ?? '';
  }

  /**
   * Hearts360 historically posted CBHI/RSSB strings; Medisoft expects 1–13.
   */
  private function normalizeInsuranceType(string $raw): string
  {
    if ($raw === '') {
      return '';
    }
    if (ctype_digit($raw)) {
      return $raw;
    }
    $map = [
      'musa' => '1',
      'cbhi' => '1',
      'rssb' => '2',
      'rama' => '2',
      'prive' => '3',
      'private' => '3',
      'mmi' => '4',
      'indigent' => '5',
      'prime' => '6',
      'ubf' => '7',
      'eden care' => '8',
      'eden_care' => '8',
      'ur' => '9',
      'sanlam' => '10',
      'radiant' => '11',
      'prisoner' => '12',
      'save the children' => '13',
    ];

    return $map[strtolower($raw)] ?? $raw;
  }

  /**
   * Hearts360 historically posted NCDs/OPD strings; Medisoft expects 1/2/3 care setting.
   */
  private function normalizeServiceType(string $raw): string
  {
    if ($raw === '') {
      return '';
    }
    if (in_array($raw, ['1', '2', '3'], true)) {
      return $raw;
    }
    $map = [
      'inpatient' => '1',
      'ipd' => '1',
      'outpatient' => '2',
      'opd' => '2',
      'ncds' => '2',
      'emergency' => '3',
    ];

    return $map[strtolower($raw)] ?? $raw;
  }

  /**
   * Data that blocks the HIE send if missing. Mirrors the gates in
   * EncounterController staging, RhieFullTransferPayloadBuilder and the
   * patient registry payload (GetPatientModel INNER JOINs):
   * valid UPID, same-day vitals, payload-ready diagnosis, same-day visit
   * with a service, receiving facility FOSA ID, referral reason name, and
   * complete patient demographics/address for the client registry upload
   * that runs right after the transfer.
   *
   * @param array<string, mixed> $data
   * @return list<string>
   */
  private function validateSendBlockingData($db, int $clientId, string $visitDate, array $data): array
  {
    $errors = [];

    // 1) Valid UPID (transfer subject Patient/{UPID} + UPI identifier).
    try {
      $stmt = $db->prepare(
        "SELECT upid FROM upid_patients
         WHERE patient_id = :cid
           AND upid NOT LIKE 'UP%'
           AND upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
         LIMIT 1"
      );
      $stmt->execute([':cid' => $clientId]);
      if (!$stmt->fetchColumn()) {
        $errors[] = 'Patient UPID is missing or invalid — register the patient at reception (client registry number) before transfer.';
      }
    } catch (Throwable $e) {
      $errors[] = 'Patient UPID could not be verified — register the patient at reception before transfer.';
    }

    // 2) Same-day vital signs that staging accepts (complaint id 9 alone fails).
    try {
      $stmt = $db->prepare(
        'SELECT COUNT(*) FROM vital_sign
         WHERE patient_id = :cid AND date = :visit_date
           AND vital_id IN (2, 3, 5, 11, 12, 20, 27, 29, 30)'
      );
      $stmt->execute([':cid' => $clientId, ':visit_date' => $visitDate]);
      if ((int) $stmt->fetchColumn() === 0) {
        $errors[] = 'Same-day vital signs are required before transfer (complaint alone is not enough) — record the patient vitals for this visit date.';
      }
    } catch (Throwable $ignored) {
    }

    // 3) Payload-ready diagnosis: same-day, not a referral reason, English text.
    try {
      $stmt = $db->prepare(
        "SELECT COUNT(*) FROM diag_client dc
         INNER JOIN diags d ON d.id = dc.diag_id
         WHERE dc.client_id = :cid AND dc.date = :visit_date
           AND dc.deleted = 0 AND dc.diag_id > 0
           AND dc.reference_reason IS NULL
           AND d.english IS NOT NULL AND TRIM(d.english) != ''"
      );
      $stmt->execute([':cid' => $clientId, ':visit_date' => $visitDate]);
      if ((int) $stmt->fetchColumn() === 0) {
        $errors[] = 'A same-day diagnosis is required before transfer — select a diagnostic (with English name) for this visit date.';
      }
    } catch (Throwable $ignored) {
    }

    // 4) Same-day clinic visit with a service (serviceType.display in payload).
    try {
      $stmt = $db->prepare(
        "SELECT s.service FROM clientts c
         INNER JOIN services s ON s.id = c.service_id
         WHERE c.client_id = :cid AND c.date = :visit_date AND c.deleted = 0
           AND s.service IS NOT NULL AND TRIM(s.service) != ''
         LIMIT 1"
      );
      $stmt->execute([':cid' => $clientId, ':visit_date' => $visitDate]);
      if (!$stmt->fetchColumn()) {
        $errors[] = 'A clinic visit with a service is required for this date before transfer — open/record the visit (with service) for the referral date.';
      }
    } catch (Throwable $ignored) {
    }

    // 5) Receiving facility must have a HIE FOSA ID (destination location).
    $receivingFacilityId = (int) ($data['receiving_facility_id'] ?? 0);
    if ($receivingFacilityId > 0) {
      try {
        $stmt = $db->prepare('SELECT ref_fosaid FROM reference_hospital WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $receivingFacilityId]);
        $fosaid = $stmt->fetchColumn();
        if ($fosaid === false || trim((string) $fosaid) === '') {
          $errors[] = 'Receiving facility has no FOSA ID — choose a facility registered on HIE (with ref_fosaid) before transfer.';
        }
      } catch (Throwable $ignored) {
      }
    }

    // 6) Referral reason must have a real (non-numeric) name for the payload.
    $reasonId = (int) ($data['referral_reason_id'] ?? 0);
    if ($reasonId > 0) {
      try {
        $stmt = $db->prepare('SELECT name FROM reference_reasons WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $reasonId]);
        $reasonName = trim((string) ($stmt->fetchColumn() ?: ''));
        if ($reasonName === '' || is_numeric($reasonName)) {
          $errors[] = 'Referral reason is invalid — choose a referral reason with a valid name.';
        }
      } catch (Throwable $ignored) {
      }
    }

    // 7) Patient demographics/address needed for the Client Registry upload
    //    that runs right after the transfer (GetPatientModel INNER JOINs,
    //    birthDate YYYY-MM-DD, gender male/female/other/unknown).
    try {
      $stmt = $db->prepare(
        'SELECT beneficiary, sex, age FROM patients WHERE patient_id = :cid LIMIT 1'
      );
      $stmt->execute([':cid' => $clientId]);
      $patient = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($patient === false) {
        $errors[] = 'Patient record not found — cannot send transfer.';
      } else {
        if (trim((string) ($patient['beneficiary'] ?? '')) === '') {
          $errors[] = 'Patient name is missing — complete patient registration at reception before transfer.';
        }
        $birthdate = trim((string) ($patient['age'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate) || $birthdate > date('Y-m-d')) {
          $errors[] = 'Patient birth date is missing/invalid (must be YYYY-MM-DD) — complete patient registration at reception before transfer.';
        }
        $gender = strtolower(trim((string) ($patient['sex'] ?? '')));
        if (!in_array($gender, ['1', '2', 'm', 'f', 'male', 'female', 'other', 'unknown'], true)) {
          $errors[] = 'Patient gender is missing/invalid — complete patient registration at reception before transfer.';
        }
      }

      $stmt = $db->prepare(
        'SELECT 1 FROM patients p
         INNER JOIN districts_client d ON p.district = d.district_id
         INNER JOIN provinces pr ON d.province_id = pr.province_id
         INNER JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
         INNER JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
         WHERE p.patient_id = :cid LIMIT 1'
      );
      $stmt->execute([':cid' => $clientId]);
      if (!$stmt->fetchColumn()) {
        $errors[] = 'Patient address is incomplete (province/district/sector/cell) — complete patient registration at reception before transfer.';
      }
    } catch (Throwable $ignored) {
    }

    return $errors;
  }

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
        if ($data['provider_phone'] === null || trim((string) $data['provider_phone']) === '') {
          $errors[] = 'Provider phone is required for private ambulance transport';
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