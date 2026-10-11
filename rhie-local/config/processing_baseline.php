<?php

/**
 * HC pull / processing baseline — single source for RHIE processing start date.
 *
 * Set RHIE_PROCESSING_START_DATE in the project-root .env (YYYY-MM-DD).
 * Optional override: config/processing_start_date.local.php (return date string; gitignored).
 *
 * Records before this date are excluded from generation and upload batches.
 */
require_once __DIR__ . '/../lib/RhieEnv.php';

RhieEnv::load();

$date = getenv('RHIE_PROCESSING_START_DATE');

if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $localFile = __DIR__ . '/processing_start_date.local.php';
    if (is_readable($localFile)) {
        $local = include $localFile;
        if (is_string($local) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $local)) {
            $date = $local;
        }
    }
}

if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    throw new RuntimeException(
        'RHIE processing start date is not configured. '
        . 'Set RHIE_PROCESSING_START_DATE=YYYY-MM-DD in the project .env file '
        . '(date of the Health Center database pull).'
    );
}

return [
    'start_date' => $date,
];
