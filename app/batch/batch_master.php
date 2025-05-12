#!/usr/bin/php
<?php

while (true) {
    file_put_contents(__DIR__ . '/batch_log.txt', "Starting batches...\n", FILE_APPEND);

    require_once __DIR__ . '/insert_missing_patients_batch.php '; 
    require_once __DIR__ . '/generate_upid_batch.php';
    require_once __DIR__ . '/client_registry_batch.php';
    require_once __DIR__ . '/generate_encounters_batch.php';
    require_once __DIR__ . '/upload_encounters_batch.php';

    file_put_contents(__DIR__ . '/batch_log.txt', "Batches done at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

    // Wait 5 minutes before running again
    sleep(1800);
}
