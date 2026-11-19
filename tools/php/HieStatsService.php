<?php

/**
 * Aggregates RHIE / HIE metrics across all facilities (see docs/RHIE_BATCH_OPERATIONS.md).
 */
class HieStatsService
{
  private array $batchConfig;

  public function __construct()
  {
    $configPath = dirname(__DIR__, 2) . '/rhie/config/batch_config.php';
    $this->batchConfig = is_readable($configPath) ? require $configPath : [];
  }

  public function getDashboard(): array
  {
    ob_start();

    try {
      require_once dirname(__DIR__, 2) . '/config/hie_link.php';

      if (!defined('APP_ROOT')) {
        define('APP_ROOT', realpath(dirname(__DIR__, 2)));
      }
      if (!defined('RHIE_BATCH_DIRECT')) {
        define('RHIE_BATCH_DIRECT', true);
      }

      require_once APP_ROOT . '/rhie/batches/batch_helpers.php';

      $facilities = $this->callSilenced('getAllFacilities');
      $rows = [];
      $totals = $this->emptyTotals();

      foreach ($facilities as $facility) {
        $row = $this->getFacilityRow($facility);
        $rows[] = $row;
        $this->mergeTotals($totals, $row);
      }

      $totals['facility_count'] = count($rows);
      $totals['healthy_facilities'] = count(array_filter($rows, static fn($r) => empty($r['error'])));
      $totals['sync_rate'] = $this->syncRate(
        $totals['visits_uploaded'],
        $totals['visits_pending'] + $totals['visits_error'] + $totals['visits_old']
      );

      $result = [
        'generated_at' => date('c'),
        'generated_label' => date('l, d F Y — H:i'),
        'facilities' => $rows,
        'totals' => $totals,
        'batch' => $this->getBatchMeta(),
        'pipeline' => $this->pipelineStages($totals),
      ];

      $noise = trim(ob_get_clean());
      if ($noise !== '') {
        $result['warnings'] = $noise;
      }

      return $result;
    } catch (Throwable $e) {
      ob_end_clean();
      throw $e;
    }
  }

  /**
   * hie_link.php echoes connection errors; suppress so JSON/HTML responses stay clean.
   *
   * @template T
   * @param callable(): T $callback
   * @return T
   */
  private function callSilenced(callable $callback)
  {
    ob_start();
    try {
      return $callback();
    } finally {
      ob_end_clean();
    }
  }

  private function getFacilityRow(array $facility): array
  {
    $facilityId = (int) ($facility['id'] ?? 0);
    $label = $facility['fosaid'] ?? ('Facility ' . $facilityId);

    $row = [
      'id' => $facilityId,
      'fosaid' => $label,
      'db_name' => $facility['db_name'] ?? '',
      'error' => null,
      'visits_uploaded' => 0,
      'visits_pending' => 0,
      'visits_error' => 0,
      'visits_old' => 0,
      'visits_today' => 0,
      'visits_yesterday' => 0,
      'visits_week' => 0,
      'visits_month' => 0,
      'obs_uploaded' => 0,
      'obs_pending' => 0,
      'obs_error' => 0,
      'transfers_uploaded' => 0,
      'transfers_pending' => 0,
      'invalid_upids' => 0,
      'patients_pending' => 0,
      'retry_queue' => 0,
      'backlog' => [],
      'sync_rate' => 0,
    ];

    try {
      ob_start();
      $pdo = getFacilityPDOConnection($facilityId);
      $connMsg = trim(ob_get_clean());

      if (!$pdo) {
        $row['error'] = $connMsg !== '' ? $connMsg : 'Could not connect to facility database.';
        return $row;
      }

      $visitStats = $pdo->query(
        "SELECT
          SUM(CASE WHEN rhie_status = 1 THEN 1 ELSE 0 END) AS uploaded,
          SUM(CASE WHEN rhie_status = 2 THEN 1 ELSE 0 END) AS pending,
          SUM(CASE WHEN rhie_status = 3 THEN 1 ELSE 0 END) AS errors,
          SUM(CASE WHEN rhie_status = 0 THEN 1 ELSE 0 END) AS old_data,
          SUM(CASE WHEN rhie_status = 1 AND DATE(date) = CURDATE() THEN 1 ELSE 0 END) AS today,
          SUM(CASE WHEN rhie_status = 1 AND DATE(date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) AS yesterday,
          SUM(CASE WHEN rhie_status = 1 AND YEARWEEK(date, 1) = YEARWEEK(CURDATE(), 1) THEN 1 ELSE 0 END) AS week,
          SUM(CASE WHEN rhie_status = 1 AND YEAR(date) = YEAR(CURDATE()) AND MONTH(date) = MONTH(CURDATE()) THEN 1 ELSE 0 END) AS month
        FROM encounter_main
        WHERE type = 'VISIT_ENCOUNTER'"
      )->fetch(PDO::FETCH_ASSOC) ?: [];

      $row['visits_uploaded'] = (int) ($visitStats['uploaded'] ?? 0);
      $row['visits_pending'] = (int) ($visitStats['pending'] ?? 0);
      $row['visits_error'] = (int) ($visitStats['errors'] ?? 0);
      $row['visits_old'] = (int) ($visitStats['old_data'] ?? 0);
      $row['visits_today'] = (int) ($visitStats['today'] ?? 0);
      $row['visits_yesterday'] = (int) ($visitStats['yesterday'] ?? 0);
      $row['visits_week'] = (int) ($visitStats['week'] ?? 0);
      $row['visits_month'] = (int) ($visitStats['month'] ?? 0);

      $obsStats = $pdo->query(
        "SELECT
          SUM(CASE WHEN rhie_status = 1 THEN 1 ELSE 0 END) AS uploaded,
          SUM(CASE WHEN rhie_status = 2 THEN 1 ELSE 0 END) AS pending,
          SUM(CASE WHEN rhie_status = 3 THEN 1 ELSE 0 END) AS errors
        FROM encounter_patients"
      )->fetch(PDO::FETCH_ASSOC) ?: [];

      $row['obs_uploaded'] = (int) ($obsStats['uploaded'] ?? 0);
      $row['obs_pending'] = (int) ($obsStats['pending'] ?? 0);
      $row['obs_error'] = (int) ($obsStats['errors'] ?? 0);

      $transferStats = $pdo->query(
        "SELECT
          SUM(CASE WHEN rhie_status = 1 THEN 1 ELSE 0 END) AS uploaded,
          SUM(CASE WHEN rhie_status IN (0, 2, 3) THEN 1 ELSE 0 END) AS pending
        FROM encounter_main
        WHERE type IN ('E_TRANSFER', 'TRANSFER_ENCOUNTER')"
      )->fetch(PDO::FETCH_ASSOC) ?: [];

      $row['transfers_uploaded'] = (int) ($transferStats['uploaded'] ?? 0);
      $row['transfers_pending'] = (int) ($transferStats['pending'] ?? 0);

      $row['invalid_upids'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM upid_patients
         WHERE upid LIKE 'UP%'
            OR upid REGEXP '[[:space:]]'
            OR upid != TRIM(upid)"
      )->fetchColumn();

      $backlog = rhieBatchCollectBacklog($pdo, $facilityId);
      $row['backlog'] = $backlog;
      $row['patients_pending'] = (int) ($backlog['patients_pending'] ?? 0);
      $row['retry_queue'] = (int) ($backlog['retry_queue_pending'] ?? 0);

      if (!empty($backlog['error'])) {
        $row['error'] = $backlog['error'];
      }

      $row['sync_rate'] = $this->syncRate(
        $row['visits_uploaded'],
        $row['visits_pending'] + $row['visits_error'] + $row['visits_old']
      );
    } catch (Throwable $e) {
      $row['error'] = $e->getMessage();
    }

    return $row;
  }

  private function emptyTotals(): array
  {
    return [
      'visits_uploaded' => 0,
      'visits_pending' => 0,
      'visits_error' => 0,
      'visits_old' => 0,
      'visits_today' => 0,
      'visits_yesterday' => 0,
      'visits_week' => 0,
      'visits_month' => 0,
      'obs_uploaded' => 0,
      'obs_pending' => 0,
      'obs_error' => 0,
      'transfers_uploaded' => 0,
      'transfers_pending' => 0,
      'invalid_upids' => 0,
      'patients_pending' => 0,
      'retry_queue' => 0,
      'pipeline_visits' => 0,
      'pipeline_observations' => 0,
      'pipeline_referrals' => 0,
      'pipeline_transfers' => 0,
    ];
  }

  private function mergeTotals(array &$totals, array $row): void
  {
    foreach ([
      'visits_uploaded', 'visits_pending', 'visits_error', 'visits_old',
      'visits_today', 'visits_yesterday', 'visits_week', 'visits_month',
      'obs_uploaded', 'obs_pending', 'obs_error',
      'transfers_uploaded', 'transfers_pending',
      'invalid_upids', 'patients_pending', 'retry_queue',
    ] as $key) {
      $totals[$key] += (int) ($row[$key] ?? 0);
    }

    $backlog = $row['backlog'] ?? [];
    $totals['pipeline_visits'] += (int) ($backlog['visits_pending'] ?? 0);
    $totals['pipeline_observations'] += (int) ($backlog['observations_pending'] ?? 0);
    $totals['pipeline_referrals'] += (int) ($backlog['referrals_pending'] ?? 0);
    $totals['pipeline_transfers'] += (int) ($backlog['transfers_pending'] ?? 0);
  }

  private function syncRate(int $uploaded, int $remaining): int
  {
    $total = $uploaded + $remaining;
    if ($total <= 0) {
      return 100;
    }

    return (int) round(($uploaded / $total) * 100);
  }

  private function getBatchMeta(): array
  {
    $statusFile = $this->batchConfig['status_file'] ?? '';
    $lastRuns = [];

    if ($statusFile && is_readable($statusFile)) {
      $lastRuns = json_decode((string) file_get_contents($statusFile), true) ?: [];
    }

    return [
      'recommended_cron_minutes' => (int) ($this->batchConfig['recommended_cron_minutes'] ?? 15),
      'max_facilities_per_run' => (int) ($this->batchConfig['max_facilities_per_run'] ?? 2),
      'max_records_per_batch' => (int) ($this->batchConfig['max_records_per_batch'] ?? 25),
      'transfer_batch_enabled' => (bool) ($this->batchConfig['enable_transfer_batch'] ?? false),
      'last_runs' => $lastRuns,
    ];
  }

  private function pipelineStages(array $totals): array
  {
    return [
      [
        'key' => 'registry',
        'label' => 'Client registry',
        'description' => 'Patients pending HIE registration',
        'count' => (int) ($totals['patients_pending'] ?? 0),
        'icon' => 'users',
      ],
      [
        'key' => 'generate',
        'label' => 'Encounter generation',
        'description' => 'Local records staged (rhie_status = 2)',
        'count' => (int) ($totals['visits_pending'] ?? 0) + (int) ($totals['obs_pending'] ?? 0),
        'icon' => 'layers',
      ],
      [
        'key' => 'upload_visits',
        'label' => 'Visit upload',
        'description' => 'VISIT_ENCOUNTER ready for HIE',
        'count' => (int) ($totals['pipeline_visits'] ?? 0),
        'icon' => 'upload',
      ],
      [
        'key' => 'upload_obs',
        'label' => 'Observations upload',
        'description' => 'Labs, vitals, meds, diagnostics',
        'count' => (int) ($totals['pipeline_observations'] ?? 0),
        'icon' => 'activity',
      ],
      [
        'key' => 'referrals',
        'label' => 'Referrals',
        'description' => 'Realtime + staged referral encounters',
        'count' => (int) ($totals['pipeline_referrals'] ?? 0),
        'icon' => 'share',
      ],
      [
        'key' => 'retry',
        'label' => 'Retry queue',
        'description' => 'Failed uploads awaiting retry',
        'count' => (int) ($totals['retry_queue'] ?? 0),
        'icon' => 'refresh',
      ],
    ];
  }
}
