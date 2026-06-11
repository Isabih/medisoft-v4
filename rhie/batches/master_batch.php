<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(0);

$php = PHP_BINARY;

$batches = [
  __DIR__ . '/client_registry_batch.php',
  __DIR__ . '/generate_encounters_batch.php',
  __DIR__ . '/upload_visit_encounters_batch.php',
  __DIR__ . '/upload_visit_ref_encounters_batch.php',
  __DIR__ . '/upload_encounters_batch.php'
];

foreach ($batches as $batch) {

  echo "\n=====================================\n";
  echo "Running: " . basename($batch) . "\n";
  echo "Started : " . date('Y-m-d H:i:s') . "\n";
  echo "=====================================\n";

  $command = "$php $batch";

  exec($command . " 2>&1", $output, $returnCode);

  echo implode("\n", $output);

  echo "\nFinished : " . date('Y-m-d H:i:s') . "\n";
  echo "Exit Code: $returnCode\n";

  if ($returnCode !== 0) {
    echo "\nERROR: Stopping execution.\n";
    exit($returnCode);
  }

  $output = [];
}

echo "\nAll batches completed successfully.\n";
