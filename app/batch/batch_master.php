#!/usr/bin/php
<?php
// app/batch/batch_master.php — DEPRECATED

require_once __DIR__ . '/../../rhie-local/lib/RhiePipelineGuard.php';

RhiePipelineGuard::abortDeprecatedBatch(
    'app/batch/batch_master.php',
    'rhie-local/batches/master_batch.php'
);
