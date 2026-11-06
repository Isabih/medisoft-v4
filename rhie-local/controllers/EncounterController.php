<?php

require_once __DIR__ . '/../models/EncounterModel.php';
require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieReferralValidity.php';
require_once __DIR__ . '/../lib/RhieReferralVisitMatcher.php';
require_once __DIR__ . '/../lib/RhieTransferUploadPolicy.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
class EncounterController
{
  private $db;
  private $model;

  public function __construct(PDO $db)
  {
    $this->db = $db;

    $this->model = new EncounterModel($this->db);
  }


  private function generateUuid()
  {
    return sprintf(
      '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0x0fff) | 0x4000,
      mt_rand(0, 0x3fff) | 0x8000,
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff)
    );
  }

  /**
   * Stage one VISIT_ENCOUNTER per referral when a same-day clientts visit exists.
   *
   * Business rule: DATE(clientts.date) = DATE(referral.referral_date).
   * Dedup via encounter_main — does NOT require clientts.rhie_status = 0
   * (so rebuild after truncate can regenerate legitimate visits).
   *
   * @return array{
   *   processed:int,
   *   inserted:int,
   *   already_exists:int,
   *   skipped_no_visit:int,
   *   skipped:list<array{referral_id:int, client_id:int, reason:string, detail?:string}>
   * }
   */
  public function generateEncountersVisit($startDate)
  {
    $effectiveStart = RhieReferralScope::clampStartDate((string) $startDate);
    $minDateSql = RhieReferralScope::andReferralDateOnOrAfterBound('r.referral_date', '?');
    $deletedFilter = $this->clienttsHasDeletedColumn() ? ' AND c.deleted = 0' : '';

    $sql = "SELECT
              r.id AS referral_id,
              DATE(r.referral_date) AS clinical_date,
              r.client_id,
              u.upid,
              c.date AS visit_date,
              c.time,
              c.mouvement_id
            FROM referral r
            INNER JOIN upid_patients u ON r.client_id = u.patient_id
            LEFT JOIN clientts c
              ON c.client_id = r.client_id
             AND DATE(c.date) = DATE(r.referral_date)
             {$deletedFilter}
            WHERE r.deleted = 0
              AND r.referral_reason_id IS NOT NULL
              AND TRIM(r.referral_reason_id) != ''
              AND DATE(r.referral_date) BETWEEN ? AND CURRENT_DATE()
              {$minDateSql}
              AND u.upid NOT LIKE 'UP%'
            ORDER BY r.referral_date, r.client_id, r.id, c.mouvement_id ASC";

    $stmt = $this->db->prepare($sql);
    $params = [$effectiveStart];
    $minReferralDate = RhieReferralScope::minReferralDate();
    if ($minReferralDate !== null) {
      $params[] = $minReferralDate;
    }
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // One decision per referral (first same-day clientts mouvement when present).
    $byReferral = [];
    foreach ($rows as $row) {
      $rid = (int) $row['referral_id'];
      if (!isset($byReferral[$rid])) {
        $byReferral[$rid] = $row;
      }
    }

    $processed = 0;
    $inserted = 0;
    $alreadyExists = 0;
    $skippedNoVisit = 0;
    $skipped = [];

    foreach ($byReferral as $row) {
      $processed++;
      $clientId = (int) $row['client_id'];
      $referralId = (int) $row['referral_id'];
      $upid = rhieSanitizeUpid($row['upid']);
      $date = (string) $row['clinical_date'];

      if ($row['visit_date'] === null || $row['visit_date'] === '') {
        $skippedNoVisit++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'no_same_day_clientts',
          'detail' => "expected DATE(clientts.date)={$date}",
        ];
        echo "⏭️ Skipped VISIT for referral {$referralId} — no same-day clientts on {$date}" . PHP_EOL;
        continue;
      }

      if ($date !== (string) $row['visit_date']) {
        $skippedNoVisit++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'date_mismatch_clientts',
          'detail' => "referral={$date} clientts={$row['visit_date']}",
        ];
        echo "⚠️ Skipped VISIT for referral {$referralId} — date integrity mismatch "
          . "referral_day={$date} clientts.date={$row['visit_date']}" . PHP_EOL;
        continue;
      }

      if ($this->model->checkMainEncounterExists($upid, $clientId, $date, 'VISIT_ENCOUNTER')) {
        $alreadyExists++;
        echo "ℹ️ VISIT_ENCOUNTER already exists for referral {$referralId} → {$date}" . PHP_EOL;
        continue;
      }

      $this->model->insertMainEncounter([
        $this->generateUuid(),
        'VISIT_ENCOUNTER',
        $upid,
        $clientId,
        $date,
        (string) $row['time'],
        2,
        date('Y-m-d H:i:s'),
      ]);
      $this->model->markMainEncounterVisitAsUploaded($clientId, $date);
      $inserted++;

      echo "✔️ VISIT_ENCOUNTER referral {$referralId} → {$date}" . PHP_EOL;
    }

    echo "✅ VISIT staging: {$inserted} inserted, {$alreadyExists} already present, "
      . "{$skippedNoVisit} skipped (no same-day visit / integrity), {$processed} referrals processed"
      . PHP_EOL;

    return [
      'processed' => $processed,
      'inserted' => $inserted,
      'already_exists' => $alreadyExists,
      'skipped_no_visit' => $skippedNoVisit,
      'skipped' => $skipped,
    ];
  }

  // public function generateEncountersTransfer($startDate)
  // {
  //   $referralJoin = RhieReferralScope::joinReferral('c.client_id');
  //   $sql = "SELECT c.date, c.time, c.client_id, u.upid
  //   FROM clientts c
  //   JOIN upid_patients u ON c.client_id = u.patient_id
  //   {$referralJoin}
  //   WHERE c.rhie_status = 1 AND c.date BETWEEN ? AND CURRENT_DATE() AND c.deleted = 0
  //   AND u.upid NOT LIKE 'UP%'
  //   ORDER BY c.date, c.client_id, c.time";
  //   $stmt = $this->db->prepare($sql);
  //   $stmt->execute([$startDate]);
  //   $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);

  //   $grouped = [];
  //   foreach ($transfers as $transfer) {
  //     $key = $transfer['client_id'] . '_' . $transfer['date'];
  //     $grouped[$key][] = $transfer;
  //   }

  //   foreach ($grouped as $group) {
  //     $first = $group[0];
  //     $client_id = $first['client_id'];
  //     $upid = rhieSanitizeUpid($first['upid']);
  //     $date = $first['date'];
  //     $time = $first['time'];

  //     if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'E_TRANSFER')) {
  //       $this->model->insertMainEncounter([
  //         $this->generateUuid(),
  //         'E_TRANSFER',
  //         $upid,
  //         $client_id,
  //         $date,
  //         $time,
  //         2,
  //         date('Y-m-d H:i:s')
  //       ]);
  //       $this->model->markETransferAsUploaded($client_id);
  //     }

  //     echo "✔️ Inserted encounter for E-Transfer ID {$transfer['source_id']},date: {$transfer['source_date']}" . PHP_EOL;

  //   }
  // }

  /**
   * Stage one FULL_E_TRANSFER per referral when the same-day clinical episode is complete.
   *
   * Required same calendar date:
   *   DATE(referral.referral_date) = DATE(clientts.date)
   *     = DATE(diag_client.date) = DATE(vital_sign.date)
   *     = VISIT_ENCOUNTER.date = FULL_E_TRANSFER.date
   *
   * @return array{
   *   processed:int,
   *   inserted:int,
   *   already_exists:int,
   *   skipped_no_visit:int,
   *   skipped_no_diagnosis:int,
   *   skipped_no_vitals:int,
   *   skipped_date_mismatch:int,
   *   skipped:list<array{referral_id:int, client_id:int, reason:string, detail?:string}>
   * }
   */
  public function generateEncountersFullTransfer($startDate)
  {
    $effectiveStart = RhieReferralScope::clampStartDate((string) $startDate);
    $minDateSql = RhieReferralScope::andReferralDateOnOrAfterBound('r.referral_date', '?');

    $sql = "SELECT
              u.upid,
              r.client_id,
              r.id AS referral_id,
              r.referral_date,
              DATE(r.referral_date) AS clinical_date
            FROM referral r
            JOIN upid_patients u ON r.client_id = u.patient_id
            WHERE r.deleted = 0
              AND r.referral_reason_id IS NOT NULL
              AND TRIM(r.referral_reason_id) != ''
              AND DATE(r.referral_date) BETWEEN ? AND CURRENT_DATE()
              {$minDateSql}
              AND u.upid NOT LIKE 'UP%'
            ORDER BY r.referral_date, r.client_id, r.id";

    $stmt = $this->db->prepare($sql);
    $params = [$effectiveStart];
    $minReferralDate = RhieReferralScope::minReferralDate();
    if ($minReferralDate !== null) {
      $params[] = $minReferralDate;
    }
    $stmt->execute($params);
    $referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $processed = 0;
    $inserted = 0;
    $alreadyExists = 0;
    $skippedNoVisit = 0;
    $skippedNoDiagnosis = 0;
    $skippedNoVitals = 0;
    $skippedDateMismatch = 0;
    $skipped = [];

    foreach ($referrals as $referral) {
      $processed++;
      $clientId = (int) $referral['client_id'];
      $referralId = (int) $referral['referral_id'];
      $upid = rhieSanitizeUpid($referral['upid']);
      $clinicalDate = (string) $referral['clinical_date'];

      $clienttsDate = $this->resolveSameDayClienttsDate($clientId, $clinicalDate);
      if ($clienttsDate === null) {
        $skippedNoVisit++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'no_same_day_clientts',
          'detail' => "expected DATE(clientts.date)={$clinicalDate}",
        ];
        echo "⏭️ Skipped FULL_E_TRANSFER for referral {$referralId} — no same-day clientts visit on {$clinicalDate}" . PHP_EOL;
        continue;
      }

      if ($clienttsDate !== $clinicalDate) {
        $skippedDateMismatch++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'date_mismatch_clientts',
          'detail' => "referral={$clinicalDate} clientts={$clienttsDate}",
        ];
        echo "⚠️ DATA INTEGRITY referral {$referralId}: referral_date={$clinicalDate} ≠ clientts.date={$clienttsDate}" . PHP_EOL;
        continue;
      }

      $visitEncounter = $this->resolveVisitEncounterOnDate($clientId, $clinicalDate);
      if ($visitEncounter === null) {
        $skippedNoVisit++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'no_visit_encounter',
          'detail' => "VISIT_ENCOUNTER missing on {$clinicalDate}",
        ];
        echo "⏭️ Skipped FULL_E_TRANSFER for referral {$referralId} — VISIT_ENCOUNTER missing on {$clinicalDate}" . PHP_EOL;
        continue;
      }

      if ((string) $visitEncounter['visit_date'] !== $clinicalDate) {
        $skippedDateMismatch++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'date_mismatch_visit_encounter',
          'detail' => "referral={$clinicalDate} visit={$visitEncounter['visit_date']}",
        ];
        echo "⚠️ DATA INTEGRITY referral {$referralId}: referral_date={$clinicalDate} ≠ VISIT_ENCOUNTER.date={$visitEncounter['visit_date']}" . PHP_EOL;
        continue;
      }

      $diagDate = $this->resolveSameDayDiagnosisDate($clientId, $clinicalDate);
      if ($diagDate === null) {
        $skippedNoDiagnosis++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'no_same_day_diagnosis',
          'detail' => "expected DATE(diag_client.date)={$clinicalDate}",
        ];
        echo "⏭️ Skipped FULL_E_TRANSFER for referral {$referralId} — no same-day diagnosis on {$clinicalDate}" . PHP_EOL;
        continue;
      }

      if ($diagDate !== $clinicalDate) {
        $skippedDateMismatch++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'date_mismatch_diagnosis',
          'detail' => "referral={$clinicalDate} diagnosis={$diagDate}",
        ];
        echo "⚠️ DATA INTEGRITY referral {$referralId}: referral_date={$clinicalDate} ≠ diag_client.date={$diagDate}" . PHP_EOL;
        continue;
      }

      $vitalDate = $this->resolveSameDayVitalDate($clientId, $clinicalDate);
      if ($vitalDate === null) {
        $skippedNoVitals++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'no_same_day_vitals',
          'detail' => "expected DATE(vital_sign.date)={$clinicalDate}",
        ];
        echo "⏭️ Skipped FULL_E_TRANSFER for referral {$referralId} — no same-day vital signs on {$clinicalDate}" . PHP_EOL;
        continue;
      }

      if ($vitalDate !== $clinicalDate) {
        $skippedDateMismatch++;
        $skipped[] = [
          'referral_id' => $referralId,
          'client_id' => $clientId,
          'reason' => 'date_mismatch_vitals',
          'detail' => "referral={$clinicalDate} vitals={$vitalDate}",
        ];
        echo "⚠️ DATA INTEGRITY referral {$referralId}: referral_date={$clinicalDate} ≠ vital_sign.date={$vitalDate}" . PHP_EOL;
        continue;
      }

      $date = $clinicalDate;
      $time = $this->resolveVisitTimeForClientDate($clientId, $date);

      if ($this->model->checkMainEncounterExists($upid, $clientId, $date, 'FULL_E_TRANSFER')) {
        $alreadyExists++;
        echo "ℹ️ FULL_E_TRANSFER already exists for referral {$referralId} → {$date} (visit {$visitEncounter['encount_id']})" . PHP_EOL;
        continue;
      }

      $this->model->insertMainEncounter([
        $this->generateUuid(),
        'FULL_E_TRANSFER',
        $upid,
        $clientId,
        $date,
        $time,
        2,
        date('Y-m-d H:i:s'),
      ]);
      $inserted++;

      echo "✔️ FULL_E_TRANSFER referral {$referralId} → {$date} (partOf VISIT {$visitEncounter['encount_id']})" . PHP_EOL;
    }

    echo "✅ FULL_E_TRANSFER staging: {$inserted} inserted, {$alreadyExists} already present, "
      . "{$skippedNoVisit} no visit, {$skippedNoDiagnosis} no diagnosis, {$skippedNoVitals} no vitals, "
      . "{$skippedDateMismatch} date integrity, {$processed} referrals processed"
      . PHP_EOL;

    return [
      'processed' => $processed,
      'inserted' => $inserted,
      'already_exists' => $alreadyExists,
      'skipped_no_visit' => $skippedNoVisit,
      'skipped_no_diagnosis' => $skippedNoDiagnosis,
      'skipped_no_vitals' => $skippedNoVitals,
      'skipped_date_mismatch' => $skippedDateMismatch,
      'skipped' => $skipped,
    ];
  }

  /**
   * Visit time from clientts for the matched encounter date (first mouvement).
   */
  private function resolveVisitTimeForClientDate(int $clientId, string $date): string
  {
    $deletedFilter = $this->clienttsHasDeletedColumn()
      ? ' AND deleted = 0'
      : '';

    $sql = "SELECT time
            FROM clientts
            WHERE client_id = ?
              AND date = ?
              {$deletedFilter}
            ORDER BY mouvement_id ASC
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $date]);
    $time = $stmt->fetchColumn();

    return $time !== false && $time !== null && $time !== ''
      ? (string) $time
      : date('Y-m-d H:i:s');
  }

  /** @return string|null YYYY-MM-DD */
  private function resolveSameDayClienttsDate(int $clientId, string $clinicalDate): ?string
  {
    $deletedFilter = $this->clienttsHasDeletedColumn() ? ' AND deleted = 0' : '';
    $sql = "SELECT DATE(date) AS d
            FROM clientts
            WHERE client_id = ?
              AND DATE(date) = ?
              {$deletedFilter}
            ORDER BY mouvement_id ASC
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $clinicalDate]);
    $d = $stmt->fetchColumn();

    return $d !== false && $d !== null && $d !== '' ? (string) $d : null;
  }

  /** @return array{visit_date:string, encount_id:string}|null */
  private function resolveVisitEncounterOnDate(int $clientId, string $clinicalDate): ?array
  {
    $sql = "SELECT em.date AS visit_date, em.encount_id
            FROM encounter_main em
            WHERE em.client_id = ?
              AND em.type = 'VISIT_ENCOUNTER'
              AND em.date = ?
            ORDER BY em.id ASC
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $clinicalDate]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
  }

  /** @return string|null YYYY-MM-DD — clinical diagnosis (non-referral marker rows). */
  private function resolveSameDayDiagnosisDate(int $clientId, string $clinicalDate): ?string
  {
    $sql = "SELECT DATE(dc.date) AS d
            FROM diag_client dc
            INNER JOIN diags d ON d.id = dc.diag_id
            WHERE dc.client_id = ?
              AND DATE(dc.date) = ?
              AND dc.deleted = 0
              AND dc.reference_reason IS NULL
              AND d.english IS NOT NULL
              AND TRIM(d.english) != ''
            ORDER BY dc.id ASC
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $clinicalDate]);
    $d = $stmt->fetchColumn();

    return $d !== false && $d !== null && $d !== '' ? (string) $d : null;
  }

  /**
   * Same vital set as GetFullTransferEncounterModel::VITAL_IDS.
   *
   * @return string|null YYYY-MM-DD
   */
  private function resolveSameDayVitalDate(int $clientId, string $clinicalDate): ?string
  {
    $sql = "SELECT DATE(vs.date) AS d
            FROM vital_sign vs
            WHERE vs.patient_id = ?
              AND DATE(vs.date) = ?
              AND vs.vital_id IN (2, 3, 5, 11, 12, 20, 27, 29, 30)
            ORDER BY vs.vital_sign_id ASC
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $clinicalDate]);
    $d = $stmt->fetchColumn();

    return $d !== false && $d !== null && $d !== '' ? (string) $d : null;
  }

  public function generateComplaintEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('vs.patient_id');
    $sql = "SELECT 
          upid,
          patient_id,
          vital_sign_id AS source_id,
          date AS source_date
    FROM (
        SELECT 
          u.upid,
          vs.patient_id,
          vs.vital_sign_id,
          vs.date,

          ROW_NUMBER() OVER (
            PARTITION BY u.upid 
            ORDER BY vs.date ASC, vs.vital_sign_id ASC
          ) AS rn

        FROM vital_sign vs

        JOIN upid_patients u ON vs.patient_id = u.patient_id
        {$referralJoin}
        WHERE vs.vital_id = 9
        {$this->andPendingRhieStatus('vs', 'vital_sign')}
        AND vs.date BETWEEN ? AND CURRENT_DATE()
        AND u.upid NOT LIKE 'UP%'

    ) AS filtered

    WHERE rn = 1
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $plaintes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($plaintes as $plainte) {
      $key = $plainte['patient_id'] . '_' . $plainte['source_date'];
      $grouped[$key][] = $plainte;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['patient_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      foreach ($group as $plainte) {
        if ($this->model->encounterPatientSourceExists($client_id, 'complaint', (int) $plainte['source_id'], $plainte['source_date'])) {
          continue;
        }
        $this->model->insertEncounter([
          $this->generateUuid(),
          'complaint',
          $upid,
          $client_id,
          $plainte['source_id'],
          'vital_sign',
          $plainte['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      echo "✔️ Inserted encounter for Complainte ID {$plainte['source_id']},date: {$plainte['source_date']}" . PHP_EOL;
    }
  }


  public function generateVitalSignEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('vs.patient_id');
    $sql = "SELECT u.upid, vs.patient_id, vs.vital_sign_id AS source_id, vs.date AS source_date
    FROM vital_sign vs 
    JOIN upid_patients u ON vs.patient_id = u.patient_id 
    {$referralJoin}
    WHERE vs.vital_id IN (1,2,3,8,9,11,12,20,27,28,29,30)
    {$this->andPendingRhieStatus('vs', 'vital_sign')}
    AND vs.date BETWEEN ? AND CURRENT_DATE()
    AND u.upid NOT LIKE 'UP%'
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['patient_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['patient_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encountervital')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounter_vital',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $vital_sign) {
        if ($this->model->encounterPatientSourceExists($client_id, 'vital_sign', (int) $vital_sign['source_id'], $vital_sign['source_date'])) {
          continue;
        }
        $this->model->insertEncounter([
          $this->generateUuid(),
          'vital_sign',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'vital_sign',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      echo "✔️ Inserted encounter for Vital Sign ID {$vital_sign['source_id']},date: {$vital_sign['source_date']}" . PHP_EOL;
    }
  }

  public function generateDiagEncounters($startDate)
  {
    $sql = "WITH ranked_diags AS ( 
    SELECT 
      u.upid, 
      dc.client_id, 
      dc.id AS source_id, 
      dc.date AS source_date, 
      d.english AS diagnosis,
      LENGTH(COALESCE(d.english, '')) AS diag_length, 
      ROW_NUMBER() OVER (
          PARTITION BY dc.client_id 
          ORDER BY LENGTH(COALESCE(d.english, '')) DESC
      ) AS rn
    FROM diag_client dc 
    JOIN upid_patients u ON dc.client_id = u.patient_id 
    INNER JOIN diags d ON dc.diag_id = d.id 
    " . RhieReferralScope::joinReferral('dc.client_id') . "
    WHERE reference_reason IS NULL
    " . $this->andPendingRhieStatus('dc', 'diag_client') . "
    AND dc.date BETWEEN ? AND CURRENT_DATE()
    AND u.upid NOT LIKE 'UP%'
    ) 
    SELECT upid, client_id, source_id, source_date, diagnosis
    FROM ranked_diags 
    WHERE rn = 1;
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $diags = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($diags as $diag) {
      $key = $diag['client_id'] . '_' . $diag['source_date'];
      $grouped[$key][] = $diag;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'consultation')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'consultation',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $diag) {
        if ($this->model->encounterPatientSourceExists($client_id, 'diagnostic', (int) $diag['source_id'], $diag['source_date'])) {
          continue;
        }
        $this->model->insertEncounter([
          $this->generateUuid(),
          'diagnostic',
          $upid,
          $client_id,
          $diag['source_id'],
          'diag_client',
          $diag['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      echo "✔️ Inserted encounter for Diagnostic ID {$diag['source_id']},date: {$diag['source_date']}" . PHP_EOL;
    }
  }

  public function generateLabRequestEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('o.client_id');
    $sql = "SELECT o.order_id, o.date, o.time, o.client_id, u.upid, a.act
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            JOIN upid_patients u ON o.client_id = u.patient_id
            {$referralJoin}
            WHERE o.date BETWEEN ? AND CURRENT_DATE() AND o.deleted = 0 AND o.type = 'laboratoire'
            {$this->andPendingRhieStatus('o', 'orders')}
            AND u.upid NOT LIKE 'UP%'
            ORDER BY o.date, o.client_id, o.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $lab_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($lab_requests as $lab_request) {
      $key = $lab_request['client_id'] . '_' . $lab_request['date'];
      $grouped[$key][] = $lab_request;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['date'];
      $time = $first['time'];

      foreach ($group as $lab_request) {
        if ($this->model->encounterPatientSourceExists($client_id, 'lab_request', (int) $lab_request['order_id'], $lab_request['date'])) {
          continue;
        }
        $this->model->insertEncounter([
          $this->generateUuid(),
          'lab_request',
          $upid,
          $client_id,
          $lab_request['order_id'],
          'orders',
          $lab_request['date'],
          $lab_request['time'],
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      echo "✔️ Inserted encounter for lab request ID {$lab_request['order_id']},date: {$lab_request['date']}" . PHP_EOL;
    }
  }

  public function generateLabEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('l.client_id');
    $sql = "SELECT l.test_id, l.date, l.time, l.client_id, u.upid
            FROM lab_results l
            JOIN upid_patients u ON l.client_id = u.patient_id
            {$referralJoin}
            WHERE l.date BETWEEN ? AND CURRENT_DATE()
            {$this->andPendingRhieStatus('l', 'lab_results')}
            AND u.upid NOT LIKE 'UP%'
            ORDER BY l.date, l.client_id, l.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($labs as $lab) {
      $key = $lab['client_id'] . '_' . $lab['date'];
      $grouped[$key][] = $lab;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['date'];
      $time = $first['time'];

      foreach ($group as $lab) {
        if ($this->model->encounterPatientSourceExists($client_id, 'lab', (int) $lab['test_id'], $lab['date'])) {
          continue;
        }
        $this->model->insertEncounter([
          $this->generateUuid(),
          'lab',
          $upid,
          $client_id,
          $lab['test_id'],
          'lab_results',
          $lab['date'],
          $lab['time'],
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      echo "✔️ Inserted encounter for lab result ID {$lab['test_id']},date: {$lab['date']}" . PHP_EOL;
    }
  }

  public function generateEncountersFromOrders($startDate, $type, $type_display)
  {
    $referralJoin = RhieReferralScope::joinReferral('o.client_id');
    $sql = "SELECT o.order_id, o.date, o.time, o.client_id, u.upid
            FROM orders o
            JOIN upid_patients u ON o.client_id = u.client_id
            {$referralJoin}
            WHERE o.type = ? AND o.date BETWEEN ? AND CURRENT_DATE() AND o.deleted = 0
            {$this->andPendingRhieStatus('o', 'orders')}
            AND u.upid NOT LIKE 'UP%'
            ORDER BY o.date, o.client_id, o.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$type, $startDate]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($orders as $order) {
      $key = $order['client_id'] . '_' . $order['date'];
      $grouped[$key][] = $order;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['date'];
      $time = $first['time'];

      foreach ($group as $order) {
        if ($this->model->encounterPatientSourceExists($client_id, $type_display, (int) $order['order_id'], $order['date'])) {
          continue;
        }
        $this->model->insertEncounter([
          $this->generateUuid(),
          $type_display,
          $upid,
          $client_id,
          $order['order_id'],
          'orders',
          $order['date'],
          $order['time'],
          2,
          date('Y-m-d H:i:s')
        ]);
      }
    }

    echo "✔️ Inserted encounter for Medicine ID {$orders['order_id']},date: {$orders['date']}" . PHP_EOL;
  }

  public function generateVitalNCDsEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('nc.client_id');
    $sql = "SELECT u.upid, nc.client_id, nc.id AS source_id, DATE(nc.date) AS source_date
    FROM ncds nc 
    JOIN upid_patients u ON nc.client_id = u.client_id 
    {$referralJoin}
    WHERE nc.vitael_id IN (1,2,3,5,11,12,13,15,17,20,21)
    {$this->andPendingRhieStatus('nc', 'ncds')}
    AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE()
    AND u.upid NOT LIKE 'UP%'
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['client_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encounterNCDsvital')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounterNCDsvital',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $vital_sign) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'vital_ncds',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'ncds',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markVitalNCDsAsUploaded($client_id, $date);
      }

      echo "✔️ Inserted encounter for Vital Sign NCDs ID {$vital_sign['source_id']},date: {$vital_sign['source_date']}" . PHP_EOL;
    }
  }

  public function generatePlaintesNCDsEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('nc.client_id');
    $sql = "SELECT u.upid, nc.client_id, nc.id AS source_id, DATE(nc.date) AS source_date
    FROM ncds nc 
    JOIN upid_patients u ON nc.client_id = u.client_id 
    {$referralJoin}
    WHERE nc.vitael_id =18
    {$this->andPendingRhieStatus('nc', 'ncds')}
    AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE()
    AND u.upid NOT LIKE 'UP%'
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['client_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encounterNCDsPlaintes')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounterNCDsPlaintes',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $vital_sign) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'plainte_ncds',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'ncds',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markPlainteNCDsAsUploaded($client_id, $date);
      }

      echo "✔️ Inserted encounter for Plaintes NCDs ID {$vital_sign['source_id']},date: {$vital_sign['source_date']}" . PHP_EOL;
    }
  }

  public function generateDiagnosticNCDsEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('nc.client_id');
    $sql = "SELECT u.upid, nc.client_id, nc.id AS source_id, DATE(nc.date) AS source_date
    FROM ncds nc 
    JOIN upid_patients u ON nc.client_id = u.client_id 
    {$referralJoin}
    WHERE nc.vitael_id =19
    {$this->andPendingRhieStatus('nc', 'ncds')}
    AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE()
    AND u.upid NOT LIKE 'UP%'
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $vital_signs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($vital_signs as $vital_sign) {
      $key = $vital_sign['client_id'] . '_' . $vital_sign['source_date'];
      $grouped[$key][] = $vital_sign;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['source_date'];
      $time = date('Y-m-d H:i:s');

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'encounterNCDsDiagnostic')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounterNCDsDiagnostic',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $vital_sign) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'diagnostic_ncds',
          $upid,
          $client_id,
          $vital_sign['source_id'],
          'ncds',
          $vital_sign['source_date'],
          date('Y-m-d H:i:s'),
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markDiagnosticNCDsAsUploaded($client_id, $date);
      }

      echo "✔️ Inserted encounter for Diagnostic NCDs ID {$vital_sign['source_id']},date: {$vital_sign['source_date']}" . PHP_EOL;
    }
  }

  public function generateReferralEncounters($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('dc.client_id');
    $effectiveStart = RhieReferralScope::clampStartDate((string) $startDate);
    $minDateSql = RhieReferralScope::andReferralDateOnOrAfterBound('dc.referral_date', '?');
    $sql = "SELECT 
      u.upid, 
      dc.client_id, 
      dc.id AS source_id, 
      dc.referral_date AS source_date 
    FROM referral dc 
    JOIN upid_patients u ON dc.client_id = u.patient_id
    {$referralJoin}
    WHERE dc.referral_reason_id IS NOT NULL
    {$this->andPendingRhieStatus('dc', 'referral')}
      AND DATE(dc.referral_date) BETWEEN ? AND CURRENT_DATE()
      AND dc.deleted = 0
      {$minDateSql}
    AND u.upid NOT LIKE 'UP%'
    ORDER BY dc.referral_date, dc.client_id, dc.id";
    $stmt = $this->db->prepare($sql);
    $params = [$effectiveStart];
    $minReferralDate = RhieReferralScope::minReferralDate();
    if ($minReferralDate !== null) {
      $params[] = $minReferralDate;
    }
    $stmt->execute($params);
    $referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $inserted = 0;
    $skippedNoVisit = 0;

    foreach ($referrals as $referral) {
      $client_id = (int) $referral['client_id'];
      $sourceId = (int) $referral['source_id'];
      $upid = rhieSanitizeUpid($referral['upid']);

      if ($this->model->encounterReferralSourceExists($sourceId)) {
        continue;
      }

      $visit = RhieReferralVisitMatcher::resolveVisitForReferral(
        $this->db,
        $client_id,
        $referral['source_date']
      );

      if (!$visit) {
        $skippedNoVisit++;
        echo "⏭️ Skipped referral {$sourceId} — no Visit Encounter within validity window "
          . RhieReferralValidity::startDate($referral['source_date'])
          . ' → ' . RhieReferralValidity::endDate($referral['source_date']) . PHP_EOL;
        continue;
      }

      $linkedVisitDate = $visit['visit_date'];

      $this->model->insertEncounter([
        $this->generateUuid(),
        'referral',
        $upid,
        $client_id,
        $sourceId,
        'referral',
        $linkedVisitDate,
        date('Y-m-d H:i:s'),
        2,
        date('Y-m-d H:i:s'),
      ]);
      $inserted++;

      echo "✔️ Referral {$sourceId} (issued {$referral['source_date']}) → Visit {$linkedVisitDate}" . PHP_EOL;
    }

    echo "✅ Referral staging: {$inserted} inserted, {$skippedNoVisit} deferred (awaiting visit in validity window)" . PHP_EOL;
  }

  public function ensureVisitEncounterForClient(int $clientId, string $date): array
  {
    $deletedFilter = $this->clienttsHasDeletedColumn()
      ? ' AND c.deleted = 0'
      : '';
    $minDateSql = RhieReferralScope::andReferralDateOnOrAfterBound('r.referral_date', '?');

    // Same-day referral episode: DATE(referral) = DATE(clientts).
    $sql = "SELECT c.date, c.time, c.client_id, u.upid, r.id AS referral_id
            FROM clientts c
            JOIN upid_patients u
              ON (c.client_id = u.patient_id OR c.client_id = u.client_id)
            INNER JOIN referral r
              ON r.client_id = c.client_id
             AND r.deleted = 0
             AND DATE(r.referral_date) = DATE(c.date)
             AND r.referral_reason_id IS NOT NULL
             AND TRIM(r.referral_reason_id) != ''
             {$minDateSql}
            WHERE c.client_id = ?
              AND c.date = ?
              {$deletedFilter}
              AND u.upid NOT LIKE 'UP%'
            ORDER BY r.id DESC, c.mouvement_id ASC
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $params = [];
    $minReferralDate = RhieReferralScope::minReferralDate();
    if ($minReferralDate !== null) {
      $params[] = $minReferralDate;
    }
    $params[] = $clientId;
    $params[] = $date;
    $stmt->execute($params);
    $visit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$visit) {
      return [
        'ok' => false,
        'created' => false,
        'reason' => "No same-day referral+clientts episode for client {$clientId} on {$date}.",
      ];
    }

    $upid = rhieSanitizeUpid($visit['upid']);

    if (rhieUpidIsExcluded($upid)) {
      return [
        'ok' => false,
        'created' => false,
        'reason' => 'Patient UPID is excluded from HIE upload.',
      ];
    }

    if ($this->model->checkMainEncounterExists($upid, $clientId, $date, 'VISIT_ENCOUNTER')) {
      return ['ok' => true, 'created' => false, 'reason' => null];
    }

    $this->model->insertMainEncounter([
      $this->generateUuid(),
      'VISIT_ENCOUNTER',
      $upid,
      $clientId,
      $date,
      $visit['time'],
      2,
      date('Y-m-d H:i:s'),
    ]);
    $this->model->markVisitAsUploaded($clientId, $date);

    return ['ok' => true, 'created' => true, 'reason' => null];
  }

  private function columnExists(string $table, string $column): bool
  {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
      return $cache[$key];
    }

    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM information_schema.columns
       WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $column]);
    $cache[$key] = (int) $stmt->fetchColumn() > 0;

    return $cache[$key];
  }

  private function clienttsHasDeletedColumn(): bool
  {
    return $this->columnExists('clientts', 'deleted');
  }

  /**
   * Optional pending filter for legacy clinical source tables.
   * Older site schemas may lack rhie_status on vital_sign / diag_client / etc.
   * Dedup still happens via encounter_patients checks.
   */
  private function andPendingRhieStatus(string $alias, string $table): string
  {
    if (!$this->columnExists($table, 'rhie_status')) {
      return '';
    }

    return " AND {$alias}.rhie_status = 0";
  }

  public function ensureReferralEncounterForClient(int $clientId, string $date, ?int $referralId = null): array
  {
    $minDateSql = RhieReferralScope::andReferralDateOnOrAfterBound('r.referral_date', '?');
    $minDate = RhieReferralScope::minReferralDate();

    if ($referralId > 0) {
      $sql = "SELECT r.id AS source_id, u.upid, DATE(r.referral_date) AS source_date
              FROM referral r
              JOIN upid_patients u ON (r.client_id = u.patient_id OR r.client_id = u.client_id)
              WHERE r.id = ?
                AND r.client_id = ?
                AND r.referral_reason_id IS NOT NULL
                AND r.deleted = 0
                {$minDateSql}
                AND u.upid NOT LIKE 'UP%'
              LIMIT 1";
      $stmt = $this->db->prepare($sql);
      $params = [$referralId, $clientId];
      if ($minDate !== null) {
        $params[] = $minDate;
      }
      $stmt->execute($params);
    } else {
      $sql = "SELECT r.id AS source_id, u.upid, DATE(r.referral_date) AS source_date
              FROM referral r
              JOIN upid_patients u
                ON (r.client_id = u.patient_id OR r.client_id = u.client_id)
              WHERE r.client_id = ?
                AND DATE(r.referral_date) = ?
                AND r.referral_reason_id IS NOT NULL
                AND r.deleted = 0
                {$minDateSql}
                AND u.upid NOT LIKE 'UP%'
              ORDER BY r.id DESC
              LIMIT 1";
      $stmt = $this->db->prepare($sql);
      $params = [$clientId, $date];
      if ($minDate !== null) {
        $params[] = $minDate;
      }
      $stmt->execute($params);
    }

    $referral = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$referral) {
      return [
        'ok' => false,
        'created' => false,
        'reason' => 'Referral record not found for HIE encounter generation.',
      ];
    }

    $upid = rhieSanitizeUpid($referral['upid']);
    $sourceId = (int) $referral['source_id'];

    if ($this->model->encounterReferralSourceExists($sourceId)) {
      return ['ok' => true, 'created' => false, 'reason' => null];
    }

    $visit = RhieReferralVisitMatcher::resolveVisitForReferral(
      $this->db,
      $clientId,
      $referral['source_date']
    );

    if (!$visit) {
      return [
        'ok' => false,
        'created' => false,
        'reason' => 'No Visit Encounter within referral validity window yet. Referral saved; staging deferred.',
      ];
    }

    $this->model->insertEncounter([
      $this->generateUuid(),
      'referral',
      $upid,
      $clientId,
      $sourceId,
      'referral',
      $visit['visit_date'],
      date('Y-m-d H:i:s'),
      2,
      date('Y-m-d H:i:s'),
    ]);

    return ['ok' => true, 'created' => true, 'reason' => null];
  }

  /**
   * Ensure a local VISIT_ENCOUNTER UUID exists for FULL_E_TRANSFER partOf.
   * Used in independent upload mode when the MoH payload still includes partOf.
   *
   * @return array{ok:bool,created:bool,reason:?string,encount_id:?string}
   */
  public function ensureVisitEncounterForPartOf(int $clientId, string $date): array
  {
    $date = date('Y-m-d', strtotime($date));
    $existingId = $this->findMainEncounterId($clientId, $date, 'VISIT_ENCOUNTER');
    if ($existingId !== null) {
      return ['ok' => true, 'created' => false, 'reason' => null, 'encount_id' => $existingId];
    }

    $matched = RhieReferralVisitMatcher::resolveVisitForReferral($this->db, $clientId, $date);
    if ($matched !== null && trim((string) ($matched['encount_id'] ?? '')) !== '') {
      return [
        'ok' => true,
        'created' => false,
        'reason' => null,
        'encount_id' => (string) $matched['encount_id'],
        'visit_date' => (string) ($matched['visit_date'] ?? ''),
      ];
    }

    $fromClientts = $this->ensureVisitEncounterForClient($clientId, $date);
    if (!empty($fromClientts['ok'])) {
      $encountId = $fromClientts['encount_id']
        ?? $this->findMainEncounterId($clientId, $date, 'VISIT_ENCOUNTER');

      return [
        'ok' => $encountId !== null,
        'created' => !empty($fromClientts['created']),
        'reason' => $encountId !== null ? null : 'VISIT_ENCOUNTER staged but id not found',
        'encount_id' => $encountId,
      ];
    }

    $sql = "SELECT u.upid, r.id AS referral_id
            FROM referral r
            JOIN upid_patients u ON u.patient_id = r.client_id
            WHERE r.client_id = ?
              AND DATE(r.referral_date) = ?
              AND r.deleted = 0
              AND r.referral_reason_id IS NOT NULL
              AND TRIM(r.referral_reason_id) != ''
              AND u.upid NOT LIKE 'UP%'
            ORDER BY r.id DESC
            LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
      return [
        'ok' => false,
        'created' => false,
        'reason' => $fromClientts['reason'] ?? 'No visit or referral available to build partOf parent UUID.',
        'encount_id' => null,
      ];
    }

    $upid = rhieSanitizeUpid($row['upid'] ?? null);
    if ($upid === null || rhieUpidIsExcluded($upid)) {
      return [
        'ok' => false,
        'created' => false,
        'reason' => 'Patient UPID is excluded from HIE upload.',
        'encount_id' => null,
      ];
    }

    if ($this->model->checkMainEncounterExists($upid, $clientId, $date, 'VISIT_ENCOUNTER')) {
      return [
        'ok' => true,
        'created' => false,
        'reason' => null,
        'encount_id' => $this->findMainEncounterId($clientId, $date, 'VISIT_ENCOUNTER'),
      ];
    }

    $time = $this->resolveVisitTimeForClientDate($clientId, $date);
    $this->model->insertMainEncounter([
      $this->generateUuid(),
      'VISIT_ENCOUNTER',
      $upid,
      $clientId,
      $date,
      $time,
      RhieStatus::PENDING,
      date('Y-m-d H:i:s'),
    ]);

    return [
      'ok' => true,
      'created' => true,
      'reason' => null,
      'encount_id' => $this->findMainEncounterId($clientId, $date, 'VISIT_ENCOUNTER'),
      'note' => 'referral_only_visit_for_partof',
    ];
  }

  /**
   * Stage FULL_E_TRANSFER for one client/date when diagnosis and vitals exist.
   *
   * @return array{ok:bool,created:bool,ready:bool,reason:?string,encount_id:?string}
   */
  public function ensureFullTransferEncounterForClient(int $clientId, string $date, ?int $referralId = null): array
  {
    $date = date('Y-m-d', strtotime($date));
    $minDateSql = RhieReferralScope::andReferralDateOnOrAfterBound('r.referral_date', '?');
    $minDate = RhieReferralScope::minReferralDate();

    if ($referralId !== null && $referralId > 0) {
      $sql = "SELECT u.upid, r.client_id, r.id AS referral_id, DATE(r.referral_date) AS clinical_date
              FROM referral r
              JOIN upid_patients u ON r.client_id = u.patient_id
              WHERE r.id = ?
                AND r.client_id = ?
                AND r.deleted = 0
                AND r.referral_reason_id IS NOT NULL
                AND TRIM(r.referral_reason_id) != ''
                {$minDateSql}
                AND u.upid NOT LIKE 'UP%'
              LIMIT 1";
      $params = [$referralId, $clientId];
      if ($minDate !== null) {
        $params[] = $minDate;
      }
    } else {
      $sql = "SELECT u.upid, r.client_id, r.id AS referral_id, DATE(r.referral_date) AS clinical_date
              FROM referral r
              JOIN upid_patients u ON r.client_id = u.patient_id
              WHERE r.client_id = ?
                AND DATE(r.referral_date) = ?
                AND r.deleted = 0
                AND r.referral_reason_id IS NOT NULL
                AND TRIM(r.referral_reason_id) != ''
                {$minDateSql}
                AND u.upid NOT LIKE 'UP%'
              ORDER BY r.id DESC
              LIMIT 1";
      $params = [$clientId, $date];
      if ($minDate !== null) {
        $params[] = $minDate;
      }
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    $referral = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$referral) {
      return [
        'ok' => false,
        'created' => false,
        'ready' => false,
        'reason' => 'No eligible referral for FULL_E_TRANSFER staging.',
        'encount_id' => null,
      ];
    }

    $upid = rhieSanitizeUpid($referral['upid']);
    $clinicalDate = (string) $referral['clinical_date'];
    $rid = (int) $referral['referral_id'];

    if ($clinicalDate !== $date) {
      return [
        'ok' => false,
        'created' => false,
        'ready' => false,
        'reason' => "Referral clinical date {$clinicalDate} ≠ requested {$date}.",
        'encount_id' => null,
      ];
    }

    $existing = $this->model->checkMainEncounterExists($upid, $clientId, $date, 'FULL_E_TRANSFER');
    if ($existing) {
      return [
        'ok' => true,
        'created' => false,
        'ready' => true,
        'reason' => null,
        'encount_id' => $this->findMainEncounterId($clientId, $date, 'FULL_E_TRANSFER'),
      ];
    }

    $requireVisit = RhieTransferUploadPolicy::requireVisitForUpload();
    $clienttsDate = $this->resolveSameDayClienttsDate($clientId, $clinicalDate);
    if ($requireVisit && ($clienttsDate === null || $clienttsDate !== $clinicalDate)) {
      return [
        'ok' => false,
        'created' => false,
        'ready' => false,
        'reason' => 'Same-day visit (clientts) required before transfer can go to HIE.',
        'encount_id' => null,
      ];
    }

    $visitEncounter = $this->resolveVisitEncounterOnDate($clientId, $clinicalDate);
    if ($requireVisit && $visitEncounter === null) {
      return [
        'ok' => false,
        'created' => false,
        'ready' => false,
        'reason' => 'VISIT_ENCOUNTER missing — stage visit first.',
        'encount_id' => null,
      ];
    }

    $episodeDates = array_values(array_unique(array_filter([
      $clinicalDate,
      (string) ($visitEncounter['visit_date'] ?? ''),
    ])));

    if (!$this->hasDiagnosisOnAnyDate($clientId, $episodeDates)) {
      return [
        'ok' => false,
        'created' => false,
        'ready' => false,
        'reason' => 'Same-day diagnosis required before transfer can go to HIE.',
        'encount_id' => null,
      ];
    }

    if (!$this->hasVitalsOnAnyDate($clientId, $episodeDates)) {
      return [
        'ok' => false,
        'created' => false,
        'ready' => false,
        'reason' => 'Same-day vital signs (or complaint) required before transfer can go to HIE.',
        'encount_id' => null,
      ];
    }

    $time = $this->resolveVisitTimeForClientDate($clientId, $date);
    $this->model->insertMainEncounter([
      $this->generateUuid(),
      'FULL_E_TRANSFER',
      $upid,
      $clientId,
      $date,
      $time,
      RhieStatus::PENDING,
      date('Y-m-d H:i:s'),
    ]);

    return [
      'ok' => true,
      'created' => true,
      'ready' => true,
      'reason' => null,
      'encount_id' => $this->findMainEncounterId($clientId, $date, 'FULL_E_TRANSFER'),
      'referral_id' => $rid,
    ];
  }

  /**
   * @param list<string> $dates
   */
  private function hasDiagnosisOnAnyDate(int $clientId, array $dates): bool
  {
    foreach ($dates as $d) {
      $d = trim((string) $d);
      if ($d !== '' && $this->resolveSameDayDiagnosisDate($clientId, $d) !== null) {
        return true;
      }
    }

    return false;
  }

  /**
   * @param list<string> $dates
   */
  private function hasVitalsOnAnyDate(int $clientId, array $dates): bool
  {
    foreach ($dates as $d) {
      $d = trim((string) $d);
      if ($d !== '' && $this->resolveSameDayVitalDate($clientId, $d) !== null) {
        return true;
      }
    }

    return false;
  }

  private function findMainEncounterId(int $clientId, string $date, string $type): ?string
  {
    $stmt = $this->db->prepare(
      'SELECT encount_id FROM encounter_main
       WHERE client_id = ? AND date = ? AND type = ?
       ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$clientId, $date, $type]);
    $id = $stmt->fetchColumn();

    return $id === false ? null : (string) $id;
  }
}