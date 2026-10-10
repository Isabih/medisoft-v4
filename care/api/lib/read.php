<?php
/**
 * care/api/lib/read.php — reading Medisoft's loosely typed columns (7 Oct 2026, code quality pass phase 1).
 *
 * The host stores numbers as text ("64 kg", "9,5"), yes/no as Yes/Oui/1/true/positive, dates as
 * '0000-00-00' or with a time, and blood pressure as one "120/80" string — sometimes written
 * diastolic/systolic. These readers turn all of that into clean PHP values, the same way everywhere.
 * Before this file they existed three times under three prefixes (ad_* in anc_dashboard, mr_* in
 * maternity_register, num/yes/d in anc_register); the bodies were identical.
 *
 * Called by: anc_dashboard.php, maternity_register.php, anc_followup.php (and any new reader).
 * Reads/writes: nothing — pure functions.
 */
declare(strict_types=1);

/**
 * A number out of "64", "64 kg", "  12 " — null when there is none.
 * Deliberately the historic behaviour: a decimal comma is stripped ("9,5" reads 95). Changing that would
 * move Hb / weight values on the dashboards, so it stays until Festus decides (noted in the phase-1 report).
 */
function rd_num($x): ?float
{
    if ($x === null) return null;
    $s = preg_replace('/[^0-9.\-]/', '', (string) $x);
    return ($s === '' || !is_numeric($s)) ? null : (float) $s;
}

/** True for the host's spellings of "yes" / "positive" (Yes, Oui, 1, true, positive, positif, pos, +). */
function rd_yes($x): bool
{
    return in_array(strtolower(trim((string) $x)), ['yes', 'oui', '1', 'true', 'positive', 'positif', 'pos', '+'], true);
}

/** rd_yes() plus the serology spellings "reactive / réactif" — for test results (RPR, HIV, HBsAg). */
function rd_positive($x): bool
{
    return rd_yes($x) || in_array(strtolower(trim((string) $x)), ['reactive', 'reactif', 'réactif'], true);
}

/** True when a free-text result field actually holds a result (not blank, not a placeholder). */
function rd_filled($x): bool
{
    $v = strtolower(trim((string) $x));
    return $v !== '' && !in_array($v, ['0', 'null', '-', '--', 'n/a', 'na', 'not done', 'non fait', 'select', '... select ...'], true);
}

/** 'YYYY-MM-DD' or null — a datetime is cut to its date; '0000-00-00' is null. */
function rd_date($s): ?string
{
    $s = substr((string) $s, 0, 10);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && $s !== '0000-00-00' ? $s : null;
}

/** The full 'YYYY-MM-DD HH:MM:SS' string when it is a real datetime, else null. */
function rd_datetime($s): ?string
{
    $s = (string) $s;
    return (preg_match('/^\d{4}-\d{2}-\d{2}/', $s) && substr($s, 0, 10) !== '0000-00-00') ? $s : null;
}

/** Date of birth through the host's own parser (hz_clinical.php), null when unreadable. */
function rd_dob($v): ?string
{
    return function_exists('hz_parse_dob') ? (hz_parse_dob($v) ?: null) : rd_date($v);
}

/** "?,?,?" for an IN (...) clause with as many markers as $ids. */
function rd_in(array $ids): string
{
    return $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL';
}

/**
 * Split "120/80" into systolic / diastolic. The host has historic rows written the other way round
 * ("80/120"); the larger value is always the systolic. Returns false when the string is not a pair.
 */
function rd_bp($s, &$sbp, &$dbp): bool
{
    if (!preg_match('/(\d{2,3})\s*\/\s*(\d{2,3})/', (string) $s, $m)) return false;
    $sbp = (int) $m[1]; $dbp = (int) $m[2];
    if ($sbp < $dbp) { $t = $sbp; $sbp = $dbp; $dbp = $t; }
    return true;
}

/** Whole days from $a to $b ('YYYY-MM-DD' strings); negative when $b is earlier. */
function rd_days_between(string $a, string $b): int
{
    return (int) round((strtotime($b) - strtotime($a)) / 86400);
}
