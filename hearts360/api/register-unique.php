<?php
/**
 * api/register-unique.php - how many REAL people are in the NCD register (2026-10-01).
 *
 * The register counts Medisoft patient IDs. Reception sometimes opens a new file for
 * a patient who already has one, so one person can carry 2-4 IDs. This endpoint
 * counts persons instead, with the rule in includes/register_unique.php:
 *   same person = same name (word order, case and accents ignored) AND
 *                 (same phone  OR  same sex + same year of birth)
 * Dummy phones (0780000000, 0788888888 ...) never link two files.
 * Read-only. Returns counts only - no names - so it is safe to call from the page.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/cohort_rules.php';
require_once __DIR__ . '/../includes/register_unique.php';

safe_endpoint(function (): void {
    $row = run_select(
        "SELECT COUNT(*) AS ids, COUNT(DISTINCT person_id) AS persons,
                COUNT(*) - COUNT(DISTINCT person_id) AS duplicates
           FROM (" . ncd_register_persons_sql() . ") z"
    )[0] ?? [];
    $groups = run_select(
        "SELECT COUNT(*) AS n FROM (SELECT person_id FROM (" . ncd_register_persons_sql() . ") z
          GROUP BY person_id HAVING COUNT(*) > 1) g"
    )[0]['n'] ?? 0;
    json_response([
        'ok' => true,
        'patient_ids' => (int) ($row['ids'] ?? 0),
        'unique_persons' => (int) ($row['persons'] ?? 0),
        'duplicate_records' => (int) ($row['duplicates'] ?? 0),
        'duplicate_groups' => (int) $groups,
    ]);
}, 'register-unique');
