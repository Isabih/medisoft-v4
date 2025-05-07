#!/usr/bin/php
<?php

// Master batch runner

file_put_contents(__DIR__ . '/batch_log.txt', "Starting batches...\n", FILE_APPEND);

// Absolute or relative paths depending on how it's run
require_once __DIR__ . '/generate_upid_batch.php';
require_once __DIR__ . '/client_registry_batch.php';
require_once __DIR__ . '/generate_encounters_batch.php';
require_once __DIR__ . '/upload_encounters_batch.php';

// Add more as needed
file_put_contents(__DIR__ . '/batch_log.txt', "Batches done at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
