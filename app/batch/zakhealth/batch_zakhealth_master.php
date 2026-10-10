<?php
// app/batch/zakhealth/batch_zakhealth_master.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Africa/Kigali');

// Global lock to prevent overlapping master runs
$lock = fopen('/tmp/zakhealth_master.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Master batch already running\n");
}

echo "====================================\n";
echo " ZAKHEALTH MASTER BATCH STARTED\n";
echo " Time: " . date('Y-m-d H:i:s') . "\n";
echo "====================================\n";

// Paths
$php = '/usr/bin/php';
$base = '/opt/lampp/htdocs/hie/medisoft/app/batch/zakhealth';

$ancBatch   = "$php $base/upload_anc_patients.php";
$vitalBatch = "$php $base/sync_vital_sign_online.php";

// Run both in parallel (background)
exec("$ancBatch > /tmp/anc_upload.log 2>&1 &");
exec("$vitalBatch > /tmp/vital_sync.log 2>&1 &");

echo "[OK] ANC upload triggered\n";
echo "[OK] Vital sign sync triggered\n";

echo "====================================\n";
echo " ZAKHEALTH MASTER BATCH DISPATCHED\n";
echo "====================================\n";
