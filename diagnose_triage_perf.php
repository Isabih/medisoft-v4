<?php
/**
 * ONE-OFF, READ-ONLY performance diagnostic for the Triage page
 * (vitals/triage-consult.php) slowness - checks whether the columns the
 * triage queries filter on (clientts.service_id, clientts.time,
 * vital_sign.patient_id, vital_sign.date/created_at, patients.patient_id)
 * actually have indexes, and shows what MySQL's query planner does with
 * the real queries via EXPLAIN.
 *
 * Runs no INSERT/UPDATE/DELETE/ALTER - safe to open as many times as you
 * like. Delete this file once you're done with it; it isn't part of the
 * app.
 *
 *   http://localhost/hie/medisoft/diagnose_triage_perf.php
 */

declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/link2.php';

$out = static function (string $line = ''): void {
    echo $line, PHP_EOL;
};

$db = (new Database())->connect();

$out('Triage performance diagnostic');
$out('==============================');
$out();

/* -------------------------------------------------------------------------
 *  Indexes on the columns the triage queries filter/join on
 * ---------------------------------------------------------------------- */

function showIndexes(PDO $db, callable $out, string $table): void
{
    $out("Indexes on `$table`:");
    try {
        $stmt = $db->query("SHOW INDEX FROM `$table`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $out('  (no indexes at all - not even a primary key)');
        }
        foreach ($rows as $row) {
            $out(sprintf(
                '  %-20s col=%-15s unique=%s seq_in_index=%s',
                $row['Key_name'],
                $row['Column_name'],
                $row['Non_unique'] === '0' ? 'yes' : 'no',
                $row['Seq_in_index']
            ));
        }
    } catch (Throwable $e) {
        $out('  ERROR: ' . $e->getMessage());
    }
    $out();
}

foreach (['clientts', 'vital_sign', 'patients'] as $table) {
    showIndexes($db, $out, $table);
}

/* -------------------------------------------------------------------------
 *  Row counts, so a slow EXPLAIN below is read in context
 * ---------------------------------------------------------------------- */

foreach (['clientts', 'vital_sign', 'patients'] as $table) {
    try {
        $count = (int) $db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        $out("Row count `$table`: " . number_format($count));
    } catch (Throwable $e) {
        $out("Row count `$table`: ERROR - " . $e->getMessage());
    }
}
$out();

/* -------------------------------------------------------------------------
 *  EXPLAIN the two real triage queries (current, already-fixed SQL - see
 *  app/models/vitals/NcdsClientModel.php)
 * ---------------------------------------------------------------------- */

$out('EXPLAIN: getTodayServiceClients() (left-side patient list)');
$out('------------------------------------------------------------');
try {
    $sql = "EXPLAIN SELECT
            c.client_id AS code,
            p.beneficiary,
            c.time,
            EXISTS (
                SELECT 1 FROM vital_sign v
                WHERE v.patient_id = c.client_id
                  AND (
                        (v.date >= CURDATE() AND v.date < CURDATE() + INTERVAL 1 DAY)
                     OR (v.created_at >= CURDATE() AND v.created_at < CURDATE() + INTERVAL 1 DAY)
                      )
            ) AS has_vitals
        FROM clientts c
        INNER JOIN patients p ON p.patient_id = c.client_id
        WHERE c.service_id = 1
          AND c.time >= CURDATE() AND c.time < CURDATE() + INTERVAL 1 DAY
        ORDER BY has_vitals ASC, c.time ASC";
    $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $out(json_encode($row));
    }
} catch (Throwable $e) {
    $out('ERROR: ' . $e->getMessage());
}
$out();

$out('EXPLAIN: searchClientsAnyDate() (the search box, term="a")');
$out('------------------------------------------------------------');
try {
    $sql = "EXPLAIN SELECT
            c.client_id AS code,
            p.beneficiary,
            MAX(c.time) AS time
        FROM clientts c
        INNER JOIN patients p ON p.patient_id = c.client_id
        WHERE (c.client_id LIKE '%a%' OR p.beneficiary LIKE '%a%')
        GROUP BY c.client_id, p.beneficiary, p.age
        ORDER BY MAX(c.time) DESC
        LIMIT 50";
    $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $out(json_encode($row));
    }
} catch (Throwable $e) {
    $out('ERROR: ' . $e->getMessage());
}
$out();

$out('Done. Paste this whole output back - it shows exactly which of these');
$out('columns MySQL has an index on ("key" column in the EXPLAIN rows: a');
$out('real index name means it is used; "NULL" means a table scan), and how');
$out('many rows each query has to look at ("rows" column).');
