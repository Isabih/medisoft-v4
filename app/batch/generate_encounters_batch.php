<?php
// app/batch/generate_encounters_batch.php — DEPRECATED

require_once __DIR__ . '/../../rhie-local/lib/RhiePipelineGuard.php';

RhiePipelineGuard::abortDeprecatedBatch(
    'app/batch/generate_encounters_batch.php',
    'rhie-local/batches/generate_encounters_batch.php'
);
