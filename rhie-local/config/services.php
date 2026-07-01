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
    'lock_dir' => getenv('RHIE_LOCK_DIR') ?: sys_get_temp_dir(),
    'alerts_file' => $rhieRoot . '/logs/alerts.json',
    'hie_pause_flag' => $rhieRoot . '/logs/service_state/hie_pause.flag',
    'dashboard_cache_file' => $rhieRoot . '/logs/cache/dashboard_snapshot.json',

    // Service identity
    'service_user' => getenv('RHIE_SERVICE_USER') ?: 'www-data',
    'service_group' => getenv('RHIE_SERVICE_GROUP') ?: 'www-data',

    // Dashboard HTTP (optional built-in server when Apache is not used)
    'dashboard_serve' => filter_var(getenv('RHIE_DASHBOARD_SERVE') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'dashboard_host' => getenv('RHIE_DASHBOARD_HOST') ?: '127.0.0.1',
    'dashboard_port' => max(1024, (int) (getenv('RHIE_DASHBOARD_PORT') ?: 8765)),

    // Sync pipeline — batch scripts relative to project root (invoked as separate CLI processes)
    'sync_pipeline' => [
        ['name' => 'patient_registry', 'script' => 'rhie-local/batches/client_registry_batch.php', 'lock' => 'client_registry_batch', 'limit' => true],
        ['name' => 'generate_encounters', 'script' => 'rhie-local/batches/generate_encounters_batch.php', 'lock' => 'generate_encounters_batch', 'limit' => false],
        ['name' => 'visit_encounter', 'script' => 'rhie-local/batches/upload_visit_encounters_batch.php', 'lock' => 'upload_visit_encounters_batch', 'limit' => true],
        ['name' => 'transfer_encounter', 'script' => 'rhie-local/batches/upload_transfer_encounters_batch.php', 'lock' => 'upload_transfer_encounters_batch', 'optional' => true, 'limit' => true],
        ['name' => 'complaint', 'script' => 'rhie-local/batches/upload_complaint_observations_batch.php', 'lock' => 'upload_complaint_observations_batch', 'limit' => true],
        ['name' => 'vital_signs', 'script' => 'rhie-local/batches/upload_vital_sign_observations_batch.php', 'lock' => 'upload_vital_sign_observations_batch', 'limit' => true],
        ['name' => 'diagnosis', 'script' => 'rhie-local/batches/upload_diagnosis_conditions_batch.php', 'lock' => 'upload_diagnosis_conditions_batch', 'limit' => true],
        ['name' => 'lab_request', 'script' => 'rhie-local/batches/upload_lab_service_requests_batch.php', 'lock' => 'upload_lab_service_requests_batch', 'limit' => true],
        ['name' => 'lab_result', 'script' => 'rhie-local/batches/upload_lab_result_observations_batch.php', 'lock' => 'upload_lab_result_observations_batch', 'limit' => true],
        ['name' => 'medication', 'script' => 'rhie-local/batches/upload_medications_batch.php', 'lock' => 'upload_medications_batch', 'limit' => true],
    ],

    'enable_transfer_encounter' => filter_var(getenv('RHIE_ENABLE_TRANSFER_ENCOUNTER') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'subprocess_timeout_seconds' => max(60, (int) (getenv('RHIE_SUBPROCESS_TIMEOUT') ?: 600)),
    'restart_backoff_seconds' => max(5, (int) (getenv('RHIE_RESTART_BACKOFF') ?: 10)),
];
