<?php
/* =============================================================================
   fp/api/site-constants.php - the values FP takes from the seeded Medisoft base
   -----------------------------------------------------------------------------
   Every Medisoft installation starts from the same seeded base (Festus,
   2026-09-04), so `services` and `insurances` carry the same ids at every health
   centre and these constants are correct everywhere. That is why FP ships one
   set of values by git rather than a per-centre config file.

   The risk is not that a centre starts different - it is that a centre DRIFTS.
   A new insurance scheme added at one facility gets an id this map does not
   know, and fp_insurance_for_patient() then falls back to the 'td' column: every
   act for those patients is priced wrong, silently. (The same class of mistake
   already produced a 2.5x overcharge here before it was found.)

   So the assumption is checked rather than trusted: db/selftest.php asserts, on
   every run, that `services` id 4 is still PF and that no insurance actually in
   use by patients is missing from the map below. A centre that drifts fails its
   health check instead of quietly mispricing.

   This file is required by api/config.php (the API) and by db/selftest.php (the
   check). It must stay free of side effects - no session, no headers, no output.
   ============================================================================= */

/** services.id for Planification Familiale. Used for the PF queue, PF orders
 *  (orders.service) and the PF lab bridge. */
const FP_SERVICE_ID = 4;

/** Names that count as the PF service, for the drift check. */
const FP_SERVICE_NAMES = ['PF', 'PLANIFICATION FAMILIALE', 'FAMILY PLANNING'];

/**
 * insurances.id -> the price column on `acts` / `consommables`.
 * Mirrors app/models/Consult.php getPriceColumn(); change both together.
 *   ta = MUSA, tb = RSSB, tc = MMI, td = private insurers, te = cash / private.
 */
const FP_PRICE_COLUMN_MAP = [
    1  => 'ta',   /* MUSA     */
    2  => 'tc',   /* RSSB     */
    3  => 'te',   /* PRIVE    */
    4  => 'tb',   /* MMI      */
    5  => 'te',   /* INDIGENT */
    6  => 'td', 7 => 'td', 8 => 'td', 9 => 'td',
    16 => 'td', 17 => 'td', 18 => 'td', 19 => 'td',
    20 => 'td',   /* GBV - 23 Nov 2026: same column Consult.php already used for it (its default), so no price changes */
];

/** The seeded names behind those ids, so the check can report a renamed or
 *  re-numbered scheme by name rather than as a bare id. */
const FP_INSURANCE_NAMES = [
    1 => 'MUSA', 2 => 'RSSB', 3 => 'PRIVE', 4 => 'MMI', 5 => 'INDIGENT',
    6 => 'PRIME', 7 => 'UBF', 8 => 'EDEN CARE', 9 => 'UR',
    16 => 'SANLAM', 17 => 'RADIANT', 18 => 'PRISONER', 19 => 'SAVE THE CHILDREN',
    20 => 'GBV',
];
