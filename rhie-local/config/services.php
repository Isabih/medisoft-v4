<?php

require_once dirname(__DIR__) . '/lib/RhieEnv.php';

RhieEnv::load();

$projectRoot = realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
$rhieRoot = dirname(__DIR__);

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
    'log_dir' => $rhieRoot . '/logs',
    'state_dir' => $rhieRoot . '/logs/service_state',
    'cache_dir' => $rhieRoot . '/logs/cache',
    // Prefer project logs/locks — /tmp locks break with exit 66 when owned by another user
    'lock_dir' => getenv('RHIE_LOCK_DIR') ?: ($rhieRoot . '/logs/locks'),
    'alerts_file' => $rhieRoot . '/logs/alerts.json',
    'hie_pause_flag' => $rhieRoot . '/logs/service_state/hie_pause.flag',
    'dashboard_cache_file' => $rhieRoot . '/logs/cache/dashboard_snapshot.json',
    'live_execution_file' => $rhieRoot . '/logs/service_state/live_execution.json',
    'live_workers_file' => $rhieRoot . '/logs/service_state/live_workers.json',
    'live_poll_interval_seconds' => max(2, (int) (getenv('RHIE_LIVE_POLL_INTERVAL') ?: 3)),

    // Service identity
    'service_user' => getenv('RHIE_SERVICE_USER') ?: 'www-data',
    'service_group' => getenv('RHIE_SERVICE_GROUP') ?: 'www-data',

    // Dashboard HTTP (optional built-in server when Apache is not used)
    'dashboard_serve' => filter_var(getenv('RHIE_DASHBOARD_SERVE') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'dashboard_host' => getenv('RHIE_DASHBOARD_HOST') ?: '127.0.0.1',
    'dashboard_port' => max(1024, (int) (getenv('RHIE_DASHBOARD_PORT') ?: 8765)),

    // Sync pipeline — batch scripts relative to project root (invoked as separate CLI processes)
    // Order matters: patients → generate(hot) → visit → transfer → clinical → generate(backfill).
    // Transfer is never independent: getPendingFullTransfers requires VISIT_ENCOUNTER uploaded.
    'sync_pipeline' => [
        ['name' => 'patient_registry', 'label' => 'Patient Registry', 'resource_type' => 'Patient', 'script' => 'rhie-local/batches/client_registry_batch.php', 'lock' => 'client_registry_batch', 'limit' => true, 'jsonl' => 'patient_registry'],
        ['name' => 'generate_encounters', 'label' => 'Generate Encounters (today)', 'resource_type' => 'Encounter (staging)', 'script' => 'rhie-local/batches/generate_encounters_batch.php', 'lock' => 'generate_encounters_batch', 'limit' => false, 'args' => ['--scope=hot']],
        ['name' => 'visit_encounter', 'label' => 'Visit Encounter', 'resource_type' => 'Visit Encounter', 'script' => 'rhie-local/batches/upload_visit_encounters_batch.php', 'lock' => 'upload_visit_encounters_batch', 'limit' => true, 'jsonl' => 'visit_encounter'],
        // ASAP: today's ready transfers first (receiving hospital must see them). Still requires visit uploaded.
        ['name' => 'full_transfer_hot', 'label' => 'Transfer Encounter (today ASAP)', 'resource_type' => 'Encounter', 'script' => 'rhie-local/batches/upload_full_transfer_encounters_batch.php', 'lock' => 'upload_full_transfer_encounters_batch', 'optional' => false, 'limit' => true, 'jsonl' => 'full_transfer_encounter', 'args' => ['--hot-only']],
        ['name' => 'referral_summary', 'label' => 'Referral Clinical Summary', 'resource_type' => 'Referral Summary Observation', 'script' => 'rhie-local/batches/upload_referral_summary_observations_batch.php', 'lock' => 'upload_referral_summary_observations_batch', 'optional' => true, 'limit' => true, 'jsonl' => 'referral_summary_observation'],
        // ['name' => 'transfer_encounter', 'label' => 'Transfer Encounter', 'resource_type' => 'Transfer Encounter', 'script' => 'rhie-local/batches/upload_transfer_encounters_batch.php', 'lock' => 'upload_transfer_encounters_batch', 'optional' => true, 'limit' => true, 'jsonl' => 'transfer_encounter'],
        ['name' => 'complaint', 'label' => 'Complaint', 'resource_type' => 'Complaint Observation', 'script' => 'rhie-local/batches/upload_complaint_observations_batch.php', 'lock' => 'upload_complaint_observations_batch', 'limit' => true, 'jsonl' => 'complaint_observation'],
        ['name' => 'vital_signs', 'label' => 'Vital Signs', 'resource_type' => 'Vital Sign Observation', 'script' => 'rhie-local/batches/upload_vital_sign_observations_batch.php', 'lock' => 'upload_vital_sign_observations_batch', 'limit' => true, 'jsonl' => 'vital_sign_observation'],
        ['name' => 'diagnosis', 'label' => 'Diagnosis', 'resource_type' => 'Condition', 'script' => 'rhie-local/batches/upload_diagnosis_conditions_batch.php', 'lock' => 'upload_diagnosis_conditions_batch', 'limit' => true, 'jsonl' => 'diagnosis_condition'],
        ['name' => 'lab_request', 'label' => 'Laboratory Request', 'resource_type' => 'Lab ServiceRequest', 'script' => 'rhie-local/batches/upload_lab_service_requests_batch.php', 'lock' => 'upload_lab_service_requests_batch', 'limit' => true, 'jsonl' => 'lab_service_request'],
        ['name' => 'lab_result', 'label' => 'Laboratory Result', 'resource_type' => 'Lab Observation', 'script' => 'rhie-local/batches/upload_lab_result_observations_batch.php', 'lock' => 'upload_lab_result_observations_batch', 'limit' => true, 'jsonl' => 'lab_result_observation'],
        ['name' => 'medication', 'label' => 'Medication', 'resource_type' => 'MedicationRequest', 'script' => 'rhie-local/batches/upload_medications_batch.php', 'lock' => 'upload_medications_batch', 'limit' => true, 'jsonl' => 'medication'],
        ['name' => 'generate_encounters_backfill', 'label' => 'Generate Encounters (backfill)', 'resource_type' => 'Encounter (staging)', 'script' => 'rhie-local/batches/generate_encounters_batch.php', 'lock' => 'generate_encounters_batch', 'limit' => false, 'args' => ['--scope=backfill']],
        // Backlog transfers (older than hot window) — normal pace after clinical + backfill staging
        ['name' => 'full_transfer_encounter', 'label' => 'Transfer Encounter (backfill)', 'resource_type' => 'Encounter', 'script' => 'rhie-local/batches/upload_full_transfer_encounters_batch.php', 'lock' => 'upload_full_transfer_encounters_batch', 'optional' => false, 'limit' => true, 'jsonl' => 'full_transfer_encounter'],
    ],

    'hot_days' => max(1, min(30, (int) (getenv('RHIE_HOT_DAYS') ?: 1))),
    // When today's ready transfers are waiting, sync sleeps this long instead of full interval
    'hot_sync_interval_seconds' => max(60, (int) (getenv('RHIE_HOT_SYNC_INTERVAL_SECONDS') ?: 120)),
    'enable_transfer_encounter' => filter_var(getenv('RHIE_ENABLE_TRANSFER_ENCOUNTER') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'subprocess_timeout_seconds' => max(60, (int) (getenv('RHIE_SUBPROCESS_TIMEOUT') ?: 600)),
    'restart_backoff_seconds' => max(5, (int) (getenv('RHIE_RESTART_BACKOFF') ?: 10)),
];
