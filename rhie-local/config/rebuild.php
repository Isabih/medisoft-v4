<?php
/**
 * RHIE rebuild configuration — single source for regeneration cutover.
 *
 * Business rule (unchanged): only patients with a row in `referral` are RHIE-eligible.
 * See RhieReferralScope for SQL helpers enforcing that rule.
 *
 * Processing start date: config/processing_baseline.php (RHIE_PROCESSING_START_DATE in .env).
 */
$processingBaseline = require __DIR__ . '/processing_baseline.php';

return [
    /** Clinical + derived data on/after this date participate in generation and upload. */
    'start_date' => $processingBaseline['start_date'],

    /** Authoritative OpenAPI spec (relative to rhie-local/). */
    'swagger_path' => __DIR__ . '/../docs/swagger.yaml',

    /**
     * encounter_main / encounter_patients status semantics (aligned with schema comments):
     * 0 = legacy/skip, 1 = uploaded to HIE, 2 = pending upload, 3 = error
     */
    'status' => [
        'legacy'  => 0,
        'uploaded'=> 1,
        'pending' => 2,
        'error'   => 3,
    ],

    /**
     * upid_patients.status semantics:
     * 0 = pending, 1 = generated/retry, 2 = uploaded to client registry, 3 = error
     */
    'upid_status' => [
        'pending'  => 0,
        'retry'    => 1,
        'uploaded' => 2,
        'error'    => 3,
    ],

    /** Log channel prefix for rebuild uploads. */
    'log_channel' => 'rhie_rebuild',

    /**
     * Referral validity window for linking to Visit Encounters.
     *
     * - Default: valid from referral_date through end of that calendar month.
     * - If referral is issued on/after month_extension_from_day, validity extends
     *   through the last day of the following month (RHIE end-of-month workflow).
     */
    'referral' => [
        'month_extension_from_day' => 25,
    ],

    /**
     * Upload / generation eligibility cutover.
     *
     * Only patients with referral.referral_date on or after min_referral_date
     * are selected for encounter generation and upload batches.
     *
     * Set min_referral_date to null (or '') to disable the filter.
     * Enforced centrally by RhieReferralScope — do not duplicate in controllers.
     */
    'upload' => [
        // Aligned to available same-day clinical episodes (referral+visit on 2026-07-20).
        // Raise again when restarting from a later cutover with empty historical staging.
        'min_referral_date' => '2026-07-20',
    ],
];
