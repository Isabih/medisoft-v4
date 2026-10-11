<?php
require __DIR__ . '/../includes/bootstrap.php';

safe_endpoint(function (): void {
    require_method(['GET']);

    sync_new_ncd_clients();

    // Keep the local vitals snapshot within 45 s of Medisoft (perf plan step 2).
    // Cheap: a primary-key range scan for new vital_sign rows. Never throws.
    $vitals = function_exists('ms_vitals_refresh_incremental') ? ms_vitals_refresh_incremental() : ['ran' => false];

    json_response([
        'ok' => true,
        'data' => [
            'synced' => true,
            'ts' => date('Y-m-d H:i:s'),
            'vitals_snapshot' => $vitals,
        ],
    ]);
}, 'realtime-sync');
