<?php

require_once __DIR__ . '/../models/EncounterModel.php';
require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieReferralValidity.php';
require_once __DIR__ . '/../lib/RhieReferralVisitMatcher.php';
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

  public function generateEncountersVisit($startDate)
  {
    $referralJoin = RhieReferralScope::joinReferral('c.client_id');
    $sql = "SELECT c.date, c.time, c.client_id, u.upid
            FROM clientts c
            INNER JOIN upid_patients u ON c.client_id = u.patient_id
            {$referralJoin}
            WHERE c.rhie_status = 0 AND c.date BETWEEN ? AND CURRENT_DATE() AND c.deleted = 0
            AND u.upid NOT LIKE 'UP%'
            ORDER BY c.date, c.client_id, c.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $visits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($visits as $visit) {
      $key = $visit['client_id'] . '_' . $visit['date'];
      $grouped[$key][] = $visit;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = rhieSanitizeUpid($first['upid']);
      $date = $first['date'];
      $time = $first['time'];

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date, 'VISIT_ENCOUNTER')) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'VISIT_ENCOUNTER',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markMainEncounterVisitAsUploaded($client_id);
      }

      echo "✔️ Inserted encounter for VISIT ID {$visit['source_id']},date: {$visit['source_date']}" . PHP_EOL;

    }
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
   * Stage one FULL_E_TRANSFER per referral, dated on the matched Visit Encounter.
   *
   * Uses RhieReferralVisitMatcher (same visit link as referral staging / partOf).
   * Does NOT create a transfer for every visit of a referred patient.
   *
   * @return array{processed:int, inserted:int, already_exists:int, skipped_no_visit:int}
   */
  public function generateEncountersFullTransfer($startDate)
  {
    $effectiveStart = RhieReferralScope::clampStartDate((string) $startDate);
    $minDateSql = RhieReferralScope::andReferralDateOnOrAfterBound('r.referral_date', '?');

    $sql = "SELECT
              u.upid,
              r.client_id,
              r.id AS referral_id,
              r.referral_date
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

    foreach ($referrals as $referral) {
      $processed++;
      $clientId = (int) $referral['client_id'];
      $referralId = (int) $referral['referral_id'];
      $upid = rhieSanitizeUpid($referral['upid']);

      $visit = RhieReferralVisitMatcher::resolveVisitForReferral(
        $this->db,
        $clientId,
        (string) $referral['referral_date']
      );

      if ($visit === null) {
        $skippedNoVisit++;
        echo "⏭️ Skipped FULL_E_TRANSFER for referral {$referralId} — no Visit Encounter within validity window "
          . RhieReferralValidity::startDate((string) $referral['referral_date'])
          . ' → ' . RhieReferralValidity::endDate((string) $referral['referral_date']) . PHP_EOL;
        continue;
      }

      $date = $visit['visit_date'];
      $time = $this->resolveVisitTimeForClientDate($clientId, $date);

      if ($this->model->checkMainEncounterExists($upid, $clientId, $date, 'FULL_E_TRANSFER')) {
        $alreadyExists++;
        echo "ℹ️ FULL_E_TRANSFER already exists for referral {$referralId} → visit {$date}" . PHP_EOL;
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

      echo "✔️ FULL_E_TRANSFER referral {$referralId} (issued {$referral['referral_date']}) → Visit {$date}" . PHP_EOL;
    }

    echo "✅ FULL_E_TRANSFER staging: {$inserted} inserted, {$alreadyExists} already present, "
      . "{$skippedNoVisit} deferred (awaiting visit in validity window), {$processed} referrals processed"
      . PHP_EOL;

    return [
      'processed' => $processed,
      'inserted' => $inserted,
      'already_exists' => $alreadyExists,
      'skipped_no_visit' => $skippedNoVisit,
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
        AND vs.rhie_status = 0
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
    WHERE vs.vital_id IN (1,2,3,8,9,11,12,20,27,28,29,30) AND vs.rhie_status = 0 AND vs.date BETWEEN ? AND CURRENT_DATE()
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
    WHERE dc.rhie_status = 0 AND reference_reason IS NULL AND dc.date BETWEEN ? AND CURRENT_DATE()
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
            WHERE o.rhie_status = 0 AND o.date BETWEEN ? AND CURRENT_DATE() AND o.deleted = 0 AND o.type = 'laboratoire'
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
            WHERE l.rhie_status = 0 AND l.date BETWEEN ? AND CURRENT_DATE()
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
            WHERE o.type = ? AND o.rhie_status = 0 AND o.date BETWEEN ? AND CURRENT_DATE() AND o.deleted = 0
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
    WHERE nc.vitael_id IN (1,2,3,5,11,12,13,15,17,20,21) AND nc.rhie_status = 0 AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE()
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
    WHERE nc.vitael_id =18 AND nc.rhie_status = 0 AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE()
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
    WHERE nc.vitael_id =19 AND nc.rhie_status = 0 AND DATE(nc.date) BETWEEN ? AND CURRENT_DATE()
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
    WHERE dc.rhie_status = 0 AND dc.referral_reason_id IS NOT NULL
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

    $referralJoin = RhieReferralScope::joinReferral('c.client_id');
    $sql = "SELECT c.date, c.time, c.client_id, u.upid
            FROM clientts c
            JOIN upid_patients u
              ON (c.client_id = u.patient_id OR c.client_id = u.client_id)
            {$referralJoin}
            WHERE c.client_id = ?
              AND c.date = ?
              {$deletedFilter}
              AND u.upid NOT LIKE 'UP%'
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientId, $date]);
    $visit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$visit) {
      return [
        'ok' => false,
        'created' => false,
        'reason' => "No referred visit record in clientts for client {$clientId} on {$date}.",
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
    $this->model->markVisitAsUploaded($clientId);

    return ['ok' => true, 'created' => true, 'reason' => null];
  }

  private function clienttsHasDeletedColumn(): bool
  {
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM information_schema.columns
       WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute(['clientts', 'deleted']);

    return (int) $stmt->fetchColumn() > 0;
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
      $referral['referral_date']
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
}
