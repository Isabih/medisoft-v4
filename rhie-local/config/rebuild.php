<?php
/**
 * RHIE rebuild configuration — single source for regeneration cutover.
 *
 * Business rule (unchanged): only patients with a row in `referral` are RHIE-eligible.
 * See RhieReferralScope for SQL helpers enforcing that rule.
 */
return [
    /** Clinical + derived data on/after this date participate in the clean rebuild. */
    'start_date' => '2026-06-28',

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
];
