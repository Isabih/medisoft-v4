#!/usr/bin/env php
<?php
/**
 * ONE-TIME migration: populate reference_hospital.ref_fosaid from HIE hospitals JSON.
 *
 * Intended for a single run per environment. Safe to re-run (skips already-correct
 * rows; dry-run never writes), but not part of ongoing application flow.
 *
 * Usage:
 *   php migrate_reference_hospital_fosaid.php --dry-run
 *   php migrate_reference_hospital_fosaid.php
 */

declare(strict_types=1);

define('APP_ROOT', realpath(__DIR__ . '/../..'));
define('HOSPITALS_JSON', __DIR__ . '/../json/hospitals_with_type.json');

require_once APP_ROOT . '/link2.php';

// ---------------------------------------------------------------------------
// Name normalization / matching helpers
// ---------------------------------------------------------------------------

/**
 * Facility-type phrases stripped (longest first) to obtain a core name.
 *
 * @var list<string>
 */
const FACILITY_TYPE_PHRASES = [
    'district hospital',
    'referral hospital',
    'provincial hospital',
    'specialised hospital',
    'specialized hospital',
    'private hospital',
    'health center',
    'health centre',
    'hospital',
];

/**
 * Whole-word abbreviation expansions (applied before type stripping).
 *
 * @var array<string, string>
 */
const ABBREVIATION_MAP = [
    'hc'   => 'health center',
    'dh'   => 'district hospital',
    'rh'   => 'referral hospital',
    'ph'   => 'provincial hospital',
    'hnr'  => 'hospital',
    'l2th' => 'Level Two Teaching Hospital',
];

/**
 * Basic textual cleanup shared by all matching keys.
 */
function normalizeHospitalName(string $name): string
{
    $s = mb_strtolower(trim($name), 'UTF-8');

    // Normalize hyphens / underscores to spaces
    $s = str_replace(['-', '_', '/', '\\'], ' ', $s);

    // Drop bracket characters but keep inner text: "Foo (Bar)" -> "Foo Bar"
    $s = str_replace(['(', ')', '[', ']', '{', '}'], ' ', $s);

    // Ignore remaining punctuation
    $s = preg_replace("/[^\p{L}\p{N}\s]+/u", ' ', $s) ?? $s;

    // Collapse whitespace
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;

    return trim($s);
}

/**
 * Expand known facility abbreviations to their long forms.
 */
function expandAbbreviations(string $normalized): string
{
    $tokens = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $out = [];

    foreach ($tokens as $token) {
        if (isset(ABBREVIATION_MAP[$token])) {
            $out[] = ABBREVIATION_MAP[$token];
        } else {
            $out[] = $token;
        }
    }

    $expanded = implode(' ', $out);
    $expanded = preg_replace('/\s+/u', ' ', $expanded) ?? $expanded;

    return trim($expanded);
}

/**
 * Remove trailing facility-type phrases (and collapse duplicate "hospital").
 */
function stripFacilityType(string $expanded): string
{
    $s = $expanded;

    // Collapse repeated "hospital" introduced by HNR/L2TH expansion
    // e.g. "king faisal hospital hospital" -> "king faisal hospital"
    $s = preg_replace('/\b(hospital)(?:\s+\1)+\b/u', '$1', $s) ?? $s;

    $changed = true;
    while ($changed) {
        $changed = false;
        foreach (FACILITY_TYPE_PHRASES as $phrase) {
            $pattern = '/\s+' . preg_quote($phrase, '/') . '$/u';
            $next = preg_replace($pattern, '', $s);
            if ($next !== null && $next !== $s) {
                $s = trim($next);
                $changed = true;
                break;
            }
        }
    }

    return trim($s);
}

/**
 * Canonical core name used for intelligent matching.
 */
function hospitalCoreName(string $name): string
{
    return stripFacilityType(expandAbbreviations(normalizeHospitalName($name)));
}

/**
 * Fully expanded normalized name (abbreviations resolved, types kept).
 */
function hospitalExpandedName(string $name): string
{
    $expanded = expandAbbreviations(normalizeHospitalName($name));
    return preg_replace('/\b(hospital)(?:\s+\1)+\b/u', '$1', $expanded) ?? $expanded;
}

/**
 * Load JSON and build reverse indexes: key -> list of [fosaid, organization_name].
 *
 * @return array{by_core: array<string, list<array{fosaid:int, organization_name:string}>>, by_expanded: array<string, list<array{fosaid:int, organization_name:string}>>, count: int}
 */
function loadHospitalLookup(string $jsonPath): array
{
    if (!is_readable($jsonPath)) {
        throw new RuntimeException("Cannot read hospitals JSON: {$jsonPath}");
    }

    $raw = file_get_contents($jsonPath);
    if ($raw === false) {
        throw new RuntimeException("Failed to read hospitals JSON: {$jsonPath}");
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('Invalid hospitals JSON (expected array).');
    }

    $byCore = [];
    $byExpanded = [];

    foreach ($data as $row) {
        if (!is_array($row)) {
            continue;
        }

        $orgName = trim((string) ($row['organization_name'] ?? ''));
        $fosaidRaw = $row['fosaid'] ?? null;

        if ($orgName === '' || $fosaidRaw === null || $fosaidRaw === '') {
            continue;
        }

        $fosaid = (int) $fosaidRaw;
        $entry = [
            'fosaid' => $fosaid,
            'organization_name' => $orgName,
        ];

        $core = hospitalCoreName($orgName);
        $expanded = hospitalExpandedName($orgName);

        if ($core !== '') {
            $byCore[$core][] = $entry;
        }
        if ($expanded !== '') {
            $byExpanded[$expanded][] = $entry;
        }
    }

    return [
        'by_core' => $byCore,
        'by_expanded' => $byExpanded,
        'count' => count($data),
    ];
}

/**
 * Deduplicate candidate entries by fosaid.
 *
 * @param list<array{fosaid:int, organization_name:string}> $entries
 * @return list<array{fosaid:int, organization_name:string}>
 */
function uniqueByFosaid(array $entries): array
{
    $seen = [];
    $unique = [];

    foreach ($entries as $entry) {
        $id = $entry['fosaid'];
        if (isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $unique[] = $entry;
    }

    return $unique;
}

/**
 * Find matching JSON hospital(s) for a DB hospital name.
 *
 * @param array{by_core: array<string, list<array{fosaid:int, organization_name:string}>>, by_expanded: array<string, list<array{fosaid:int, organization_name:string}>>} $lookup
 * @return list<array{fosaid:int, organization_name:string}>
 */
function findMatches(string $dbName, array $lookup): array
{
    $expanded = hospitalExpandedName($dbName);
    $core = hospitalCoreName($dbName);
    $candidates = [];

    if ($expanded !== '' && isset($lookup['by_expanded'][$expanded])) {
        foreach ($lookup['by_expanded'][$expanded] as $entry) {
            $candidates[] = $entry;
        }
    }

    if ($core !== '' && isset($lookup['by_core'][$core])) {
        foreach ($lookup['by_core'][$core] as $entry) {
            $candidates[] = $entry;
        }
    }

    return uniqueByFosaid($candidates);
}

/**
 * @return list<string>
 */
function tableColumns(PDO $db, string $table): array
{
    $stmt = $db->query('SHOW COLUMNS FROM `' . str_replace('`', '``', $table) . '`');
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return array_map('strval', $cols ?: []);
}

/**
 * Rename district_id -> ref_fosaid when needed. Returns true if ALTER ran.
 */
function ensureRefFosaidColumn(PDO $db, bool $dryRun): bool
{
    $columns = tableColumns($db, 'reference_hospital');

    if (in_array('ref_fosaid', $columns, true)) {
        fwrite(STDOUT, "Schema: column ref_fosaid already present (ALTER skipped).\n");
        return false;
    }

    if (!in_array('district_id', $columns, true)) {
        throw new RuntimeException(
            'reference_hospital has neither district_id nor ref_fosaid; cannot migrate.'
        );
    }

    if ($dryRun) {
        fwrite(STDOUT, "Schema: would rename district_id -> ref_fosaid (skipped in --dry-run).\n");
        return false;
    }

    // ALTER TABLE causes an implicit commit in MySQL; run outside the data transaction.
    $db->exec('ALTER TABLE `reference_hospital` CHANGE `district_id` `ref_fosaid` INT NOT NULL');
    fwrite(STDOUT, "Schema: renamed district_id -> ref_fosaid.\n");

    return true;
}

/**
 * @return list<array{id:int, name:string, ref_fosaid:int}>
 */
function fetchReferenceHospitals(PDO $db): array
{
    $columns = tableColumns($db, 'reference_hospital');

    if (in_array('ref_fosaid', $columns, true)) {
        $fosaCol = 'ref_fosaid';
    } elseif (in_array('district_id', $columns, true)) {
        $fosaCol = 'district_id';
    } else {
        throw new RuntimeException('reference_hospital missing district_id/ref_fosaid.');
    }

    $sql = "SELECT `id`, `name`, `{$fosaCol}` AS `ref_fosaid` FROM `reference_hospital` ORDER BY `id`";
    $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'ref_fosaid' => (int) $row['ref_fosaid'],
        ];
    }

    return $out;
}

/**
 * Print the migration report.
 *
 * @param array{
 *   total:int,
 *   matched:int,
 *   updated:list<array{name:string, fosaid:int}>,
 *   already_correct:list<string>,
 *   unmatched:list<string>,
 *   ambiguous:list<array{name:string, matches:list<array{fosaid:int, organization_name:string}>}>
 * } $report
 */
function printReport(array $report, bool $dryRun): void
{
    $updatedCount = count($report['updated']);
    $alreadyCount = count($report['already_correct']);
    $unmatchedCount = count($report['unmatched']);
    $ambiguousCount = count($report['ambiguous']);

    fwrite(STDOUT, "\n");
    fwrite(STDOUT, "------------------------------------------------\n");
    fwrite(STDOUT, "Reference Hospital FOSAID Migration\n");
    if ($dryRun) {
        fwrite(STDOUT, "(DRY RUN — no database updates)\n");
    }
    fwrite(STDOUT, "------------------------------------------------\n");
    fwrite(STDOUT, "\n");
    fwrite(STDOUT, sprintf("Total hospitals ........... %d\n", $report['total']));
    fwrite(STDOUT, sprintf("Matched ................... %d\n", $report['matched']));
    fwrite(STDOUT, sprintf("Updated ................... %d\n", $updatedCount));
    fwrite(STDOUT, sprintf("Already correct ........... %d\n", $alreadyCount));
    fwrite(STDOUT, sprintf("Unmatched ................. %d\n", $unmatchedCount));
    fwrite(STDOUT, sprintf("Ambiguous matches ......... %d\n", $ambiguousCount));
    fwrite(STDOUT, "\n");

    fwrite(STDOUT, "### Updated\n");
    if ($updatedCount === 0) {
        fwrite(STDOUT, "(none)\n");
    } else {
        foreach ($report['updated'] as $row) {
            fwrite(STDOUT, sprintf("%s -> %d\n", $row['name'], $row['fosaid']));
        }
    }
    fwrite(STDOUT, "\n");

    fwrite(STDOUT, "### Already Correct\n");
    if ($alreadyCount === 0) {
        fwrite(STDOUT, "(none)\n");
    } else {
        foreach ($report['already_correct'] as $name) {
            fwrite(STDOUT, $name . "\n");
        }
    }
    fwrite(STDOUT, "\n");

    fwrite(STDOUT, "### Unmatched\n");
    if ($unmatchedCount === 0) {
        fwrite(STDOUT, "(none)\n");
    } else {
        foreach ($report['unmatched'] as $name) {
            fwrite(STDOUT, $name . "\n");
        }
    }
    fwrite(STDOUT, "\n");

    fwrite(STDOUT, "### Ambiguous\n");
    if ($ambiguousCount === 0) {
        fwrite(STDOUT, "(none)\n");
    } else {
        foreach ($report['ambiguous'] as $item) {
            fwrite(STDOUT, $item['name'] . "\n");
            fwrite(STDOUT, "Possible matches:\n");
            foreach ($item['matches'] as $match) {
                fwrite(
                    STDOUT,
                    sprintf("- %s (fosaid %d)\n", $match['organization_name'], $match['fosaid'])
                );
            }
            fwrite(STDOUT, "\n");
        }
    }
}

// ---------------------------------------------------------------------------
// Main (only when executed directly — not when helpers are included)
// ---------------------------------------------------------------------------

function runMigration(bool $dryRun): int
{
    try {
        fwrite(STDOUT, "ONE-TIME script: migrate_reference_hospital_fosaid.php\n");
        fwrite(STDOUT, $dryRun ? "Mode: DRY RUN\n" : "Mode: LIVE\n");
        fwrite(STDOUT, 'JSON: ' . HOSPITALS_JSON . "\n");

        $db = (new Database())->connect();
        $lookup = loadHospitalLookup(HOSPITALS_JSON);
        fwrite(STDOUT, sprintf("Loaded %d hospitals from JSON.\n", $lookup['count']));

        ensureRefFosaidColumn($db, $dryRun);

        $hospitals = fetchReferenceHospitals($db);

        $report = [
            'total' => count($hospitals),
            'matched' => 0,
            'updated' => [],
            'already_correct' => [],
            'unmatched' => [],
            'ambiguous' => [],
        ];

        /** @var list<array{id:int, fosaid:int, name:string}> $pendingUpdates */
        $pendingUpdates = [];

        foreach ($hospitals as $hospital) {
            $matches = findMatches($hospital['name'], $lookup);

            if (count($matches) === 0) {
                $report['unmatched'][] = $hospital['name'];
                continue;
            }

            if (count($matches) > 1) {
                $report['ambiguous'][] = [
                    'name' => $hospital['name'],
                    'matches' => $matches,
                ];
                continue;
            }

            $report['matched']++;
            $fosaid = $matches[0]['fosaid'];

            if ((int) $hospital['ref_fosaid'] === $fosaid) {
                $report['already_correct'][] = $hospital['name'];
                continue;
            }

            $pendingUpdates[] = [
                'id' => $hospital['id'],
                'fosaid' => $fosaid,
                'name' => $hospital['name'],
            ];
            $report['updated'][] = [
                'name' => $hospital['name'],
                'fosaid' => $fosaid,
            ];
        }

        if (!$dryRun && $pendingUpdates !== []) {
            $db->beginTransaction();
            try {
                $stmt = $db->prepare(
                    'UPDATE `reference_hospital` SET `ref_fosaid` = :fosaid WHERE `id` = :id'
                );

                foreach ($pendingUpdates as $update) {
                    $stmt->execute([
                        ':fosaid' => $update['fosaid'],
                        ':id' => $update['id'],
                    ]);
                }

                $db->commit();
                fwrite(STDOUT, sprintf("Committed %d update(s).\n", count($pendingUpdates)));
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }
        } elseif ($dryRun && $pendingUpdates !== []) {
            fwrite(STDOUT, sprintf("Dry-run: would update %d row(s).\n", count($pendingUpdates)));
        } else {
            fwrite(STDOUT, "No rows require updating.\n");
        }

        printReport($report, $dryRun);
        return 0;
    } catch (Throwable $e) {
        fwrite(STDERR, 'ERROR: ' . $e->getMessage() . "\n");
        fwrite(STDERR, $e->getFile() . ':' . $e->getLine() . "\n");
        return 1;
    }
}

$executedDirectly = PHP_SAPI === 'cli'
    && isset($_SERVER['SCRIPT_FILENAME'])
    && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__;

if ($executedDirectly) {
    $dryRun = in_array('--dry-run', $argv ?? [], true);

    if (in_array('--help', $argv ?? [], true) || in_array('-h', $argv ?? [], true)) {
        fwrite(STDOUT, "ONE-TIME migration: reference_hospital.district_id -> ref_fosaid\n\n");
        fwrite(STDOUT, "Usage:\n");
        fwrite(STDOUT, "  php migrate_reference_hospital_fosaid.php --dry-run\n");
        fwrite(STDOUT, "  php migrate_reference_hospital_fosaid.php\n");
        exit(0);
    }

    exit(runMigration($dryRun));
}
