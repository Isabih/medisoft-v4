<?php

require_once dirname(__DIR__) . '/lib/RhieEnv.php';

RhieEnv::load();

$projectRoot = realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
$rhieRoot = dirname(__DIR__);

// Prefer rhie-local/logs; if root-owned / unwritable (common on laptop after sudo),
// fall back to rhie-local/runtime so Upload Manager + daemons can still operate.
$preferredLogDir = getenv('RHIE_LOG_DIR') ?: ($rhieRoot . '/logs');
if (!is_dir($preferredLogDir)) {
    @mkdir($preferredLogDir, 0775, true);
}
$logDir = (is_dir($preferredLogDir) && is_writable($preferredLogDir))
    ? $preferredLogDir
    : ($rhieRoot . '/runtime/logs');
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}

$usingRuntimeFallback = realpath($logDir) !== realpath($preferredLogDir)
    && str_contains(str_replace('\\', '/', $logDir), '/runtime/');
$runtimeRoot = $rhieRoot . '/runtime';
$stateDir = $usingRuntimeFallback ? ($runtimeRoot . '/service_state') : ($logDir . '/service_state');
$cacheDir = $usingRuntimeFallback ? ($runtimeRoot . '/cache') : ($logDir . '/cache');
$lockDir = getenv('RHIE_LOCK_DIR')
    ?: ($usingRuntimeFallback ? ($runtimeRoot . '/locks') : ($logDir . '/locks'));

foreach ([$stateDir, $cacheDir, $lockDir] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

return [
    'project_root' => $projectRoot,
    'rhie_root' => $rhieRoot,
    'php_binary' => getenv('RHIE_PHP_BINARY') ?: (PHP_BINARY ?: 'php'),

    // Operational settings (env overrides)
    'process_start_date' => getenv('RHIE_PROCESSING_START_DATE') ?: getenv('PROCESS_START_DATE') ?: null,
    'sync_interval_seconds' => max(60, (int) (getenv('RHIE_SYNC_INTERVAL_SECONDS') ?: getenv('SYNC_INTERVAL_SECONDS') ?: 900)),
    'max_batch_size' => max(1, (int) (getenv('RHIE_MAX_BATCH_SIZE') ?: getenv('MAX_BATCH_SIZE') ?: 25)),
    'max_retries' => max(0, (int) (getenv('RHIE_MAX_RETRIES') ?: getenv('MAX_RETRIES') ?: 3)),
    'api_timeout' => max(10, (int) (getenv('RHIE_API_TIMEOUT') ?: getenv('API_TIMEOUT') ?: 60)),
    'health_check_interval' => max(15, (int) (getenv('RHIE_HEALTH_CHECK_INTERVAL') ?: getenv('HEALTH_CHECK_INTERVAL') ?: 60)),
    'monitor_interval' => max(30, (int) (getenv('RHIE_MONITOR_INTERVAL') ?: 120)),
    'dashboard_refresh_interval' => max(10, (int) (getenv('RHIE_DASHBOARD_REFRESH_INTERVAL') ?: getenv('DASHBOARD_REFRESH_INTERVAL') ?: 30)),
    'enable_realtime' => filter_var(getenv('RHIE_ENABLE_REALTIME') ?: getenv('ENABLE_REALTIME') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'log_level' => strtolower((string) (getenv('RHIE_LOG_LEVEL') ?: getenv('LOG_LEVEL') ?: 'info')),

    // Paths
    'log_dir' => $logDir,
    'state_dir' => $stateDir,
    'cache_dir' => $cacheDir,
    // Prefer project locks/ — systemd PrivateTmp often blocks flock on /tmp (exit 66).
    'lock_dir' => $lockDir,
    'alerts_file' => $logDir . '/alerts.json',
    'hie_pause_flag' => $stateDir . '/hie_pause.flag',
    'dashboard_cache_file' => $cacheDir . '/dashboard_snapshot.json',
    'live_execution_file' => $stateDir . '/live_execution.json',
    'live_workers_file' => $stateDir . '/live_workers.json',
    'live_poll_interval_seconds' => max(2, (int) (getenv('RHIE_LIVE_POLL_INTERVAL') ?: 3)),

    // Service identity (XAMPP macOS uses daemon, not www-data)
    'service_user' => getenv('RHIE_SERVICE_USER') ?: 'www-data',
    'service_group' => getenv('RHIE_SERVICE_GROUP') ?: 'www-data',

    // Dashboard HTTP (optional built-in server when Apache is not used)
    'dashboard_serve' => filter_var(getenv('RHIE_DASHBOARD_SERVE') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'dashboard_host' => getenv('RHIE_DASHBOARD_HOST') ?: '127.0.0.1',
    'dashboard_port' => max(1024, (int) (getenv('RHIE_DASHBOARD_PORT') ?: 8765)),

    // Sync pipeline — batch scripts relative to project root (invoked as separate CLI processes)
    'sync_pipeline' => [
        ['name' => 'patient_registry', 'label' => 'Patient Registry', 'resource_type' => 'Patient', 'script' => 'rhie-local/batches/client_registry_batch.php', 'lock' => 'client_registry_batch', 'limit' => true, 'jsonl' => 'patient_registry'],
        ['name' => 'generate_encounters', 'label' => 'Generate Encounters', 'resource_type' => 'Encounter (staging)', 'script' => 'rhie-local/batches/generate_encounters_batch.php', 'lock' => 'generate_encounters_batch', 'limit' => false],
        ['name' => 'visit_encounter', 'label' => 'Visit Encounter', 'resource_type' => 'Visit Encounter', 'script' => 'rhie-local/batches/upload_visit_encounters_batch.php', 'lock' => 'upload_visit_encounters_batch', 'limit' => true, 'jsonl' => 'visit_encounter'],
        ['name' => 'referral_summary', 'label' => 'Referral Clinical Summary', 'resource_type' => 'Referral Summary Observation', 'script' => 'rhie-local/batches/upload_referral_summary_observations_batch.php', 'lock' => 'upload_referral_summary_observations_batch', 'optional' => true, 'limit' => true, 'jsonl' => 'referral_summary_observation'],
        // ['name' => 'transfer_encounter', 'label' => 'Transfer Encounter', 'resource_type' => 'Transfer Encounter', 'script' => 'rhie-local/batches/upload_transfer_encounters_batch.php', 'lock' => 'upload_transfer_encounters_batch', 'optional' => true, 'limit' => true, 'jsonl' => 'transfer_encounter'],
        ['name' => 'full_transfer_encounter', 'label' => 'Transfer Encounter', 'resource_type' => 'Encounter', 'script' => 'rhie-local/batches/upload_full_transfer_encounters_batch.php', 'lock' => 'upload_full_transfer_encounters_batch', 'optional' => true, 'limit' => true, 'jsonl' => 'full_transfer_encounter'],
        ['name' => 'complaint', 'label' => 'Complaint', 'resource_type' => 'Complaint Observation', 'script' => 'rhie-local/batches/upload_complaint_observations_batch.php', 'lock' => 'upload_complaint_observations_batch', 'limit' => true, 'jsonl' => 'complaint_observation'],
        ['name' => 'vital_signs', 'label' => 'Vital Signs', 'resource_type' => 'Vital Sign Observation', 'script' => 'rhie-local/batches/upload_vital_sign_observations_batch.php', 'lock' => 'upload_vital_sign_observations_batch', 'limit' => true, 'jsonl' => 'vital_sign_observation'],
        ['name' => 'diagnosis', 'label' => 'Diagnosis', 'resource_type' => 'Condition', 'script' => 'rhie-local/batches/upload_diagnosis_conditions_batch.php', 'lock' => 'upload_diagnosis_conditions_batch', 'limit' => true, 'jsonl' => 'diagnosis_condition'],
        ['name' => 'lab_request', 'label' => 'Laboratory Request', 'resource_type' => 'Lab ServiceRequest', 'script' => 'rhie-local/batches/upload_lab_service_requests_batch.php', 'lock' => 'upload_lab_service_requests_batch', 'limit' => true, 'jsonl' => 'lab_service_request'],
        ['name' => 'lab_result', 'label' => 'Laboratory Result', 'resource_type' => 'Lab Observation', 'script' => 'rhie-local/batches/upload_lab_result_observations_batch.php', 'lock' => 'upload_lab_result_observations_batch', 'limit' => true, 'jsonl' => 'lab_result_observation'],
        ['name' => 'medication', 'label' => 'Medication', 'resource_type' => 'MedicationRequest', 'script' => 'rhie-local/batches/upload_medications_batch.php', 'lock' => 'upload_medications_batch', 'limit' => true, 'jsonl' => 'medication'],
    ],

    'enable_transfer_encounter' => filter_var(getenv('RHIE_ENABLE_TRANSFER_ENCOUNTER') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'subprocess_timeout_seconds' => max(60, (int) (getenv('RHIE_SUBPROCESS_TIMEOUT') ?: 600)),
    'restart_backoff_seconds' => max(5, (int) (getenv('RHIE_RESTART_BACKOFF') ?: 10)),
];
