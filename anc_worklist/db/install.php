<?php
/**
 * ANC — installer / status page.
 *
 *   http://localhost/ANC/db/install.php              show status, do nothing
 *   http://localhost/ANC/db/install.php?action=schema  create database + tables
 *   http://localhost/ANC/db/install.php?action=seed    load the demo register
 *   php db/install.php schema                          same, from the command line
 *
 * Creating the schema DROPS the ANC tables. If the target database already
 * holds ANC data the installer refuses unless you add &force=1, so pointing
 * config at the wrong database cannot quietly destroy it.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use ANC\Config;
use ANC\Database;

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$action = PHP_SAPI === 'cli'
    ? (string) ($argv[1] ?? '')
    : (string) ($_GET['action'] ?? '');
$force = PHP_SAPI === 'cli'
    ? in_array('--force', $argv, true)
    : (($_GET['force'] ?? '') === '1');

$out = static function (string $line = ''): void {
    echo $line, PHP_EOL;
};

// Single source of truth for what this module owns. Every ANC table is
// prefixed anc_, so anything else in the database belongs to another
// application and is never read, written or dropped here.
$ANC_TABLES = ANC\Schema::TABLES;

$out('ANC — installer');
$out('===============');
$out();

/* -------------------------------------------------------------------------
 *  Environment
 * ---------------------------------------------------------------------- */

$out('PHP           : ' . PHP_VERSION . (PHP_VERSION_ID >= 80100 ? '  (ok)' : '  (needs 8.1+)'));
$out('pdo_mysql     : ' . (extension_loaded('pdo_mysql') ? 'loaded  (ok)' : 'MISSING — enable it in php.ini'));

try {
    $dbName = (string) Config::get('db.name');
    $out('Database      : ' . $dbName . ' @ ' . Config::get('db.host') . ':' . Config::get('db.port'));
    $out('Facility code : ' . Config::get('facility_code'));
} catch (Throwable $e) {
    $out();
    $out('CONFIG ERROR: ' . $e->getMessage());
    exit(1);
}
$out();

/* -------------------------------------------------------------------------
 *  Current state
 * ---------------------------------------------------------------------- */

try {
    $server = Database::serverPdo();
} catch (Throwable $e) {
    $out('Cannot reach the MySQL server: ' . $e->getMessage());
    $out('Start MySQL in the XAMPP control panel, then reload this page.');
    exit(1);
}

$exists = (bool) $server->query(
    'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '
    . $server->quote($dbName)
)->fetch();

$out('Database exists : ' . ($exists ? 'yes' : 'no'));

$present = [];
$rowCounts = [];
if ($exists) {
    $stmt = $server->prepare(
        'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = :db'
    );
    $stmt->execute(['db' => $dbName]);
    $allTables = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'TABLE_NAME');
    $present   = array_values(array_intersect($ANC_TABLES, $allTables));
    $other     = array_values(array_diff($allTables, $ANC_TABLES));

    $out('ANC tables      : ' . (count($present) ? count($present) . ' of ' . count($ANC_TABLES) : 'none'));
    if ($other !== []) {
        $out('Other tables    : ' . count($other) . ' (' . implode(', ', array_slice($other, 0, 8))
            . (count($other) > 8 ? ', …' : '') . ')');
        $out('                  Not ANC tables — never read, written or dropped by this module.');
    }

    if (in_array('anc_patients', $present, true)) {
        foreach (['anc_patients', 'anc_visits', 'anc_followup_actions'] as $t) {
            if (in_array($t, $present, true)) {
                $rowCounts[$t] = (int) $server->query("SELECT COUNT(*) FROM `{$dbName}`.`{$t}`")->fetchColumn();
            }
        }
        $out('Rows            : ' . implode(', ', array_map(
            static fn (string $t, int $c): string => "$t=$c",
            array_keys($rowCounts),
            $rowCounts
        )));
    }
}
$out();

$hasData = ($rowCounts['anc_patients'] ?? 0) > 0;

/* -------------------------------------------------------------------------
 *  Actions
 * ---------------------------------------------------------------------- */

if ($action === '') {
    $out('Nothing done. Available actions:');
    $out('  ?action=schema   create the database and the ANC tables');
    $out('  ?action=seed     fill the register with demo data');
    if ($hasData) {
        $out();
        $out('NOTE: this database already holds ' . $rowCounts['anc_patients'] . ' patients.');
        $out('      ?action=schema will DROP them. Add &force=1 to confirm.');
    }
    exit(0);
}

if ($action === 'schema') {
    if ($hasData && !$force) {
        $out('REFUSING to rebuild the schema.');
        $out();
        $out('The database "' . $dbName . '" already contains ' . $rowCounts['anc_patients'] . ' patients.');
        $out('Rebuilding drops every ANC table. If that is really what you want:');
        $out('  ?action=schema&force=1');
        exit(1);
    }

    $out('Creating database if needed…');
    $server->exec(
        'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $dbName) . '` '
        . 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );

    $file = __DIR__ . '/schema.sql';
    $sql  = file_get_contents($file);
    if ($sql === false) {
        $out('Cannot read ' . $file);
        exit(1);
    }

    // Strip line comments, then split on statement terminators. The schema
    // contains no routines, so a simple split is safe.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = array_values(array_filter(
        array_map('trim', explode(';', $sql)),
        static fn (string $s): bool => $s !== ''
    ));

    $pdo = Database::pdo();
    $done = 0;
    foreach ($statements as $statement) {
        try {
            $pdo->exec($statement);
            $done++;
        } catch (Throwable $e) {
            $out('FAILED on statement ' . ($done + 1) . ': ' . $e->getMessage());
            $out(substr($statement, 0, 200) . '…');
            exit(1);
        }
    }

    $out('Schema created — ' . $done . ' statements executed.');
    $out();
    $out('Next: ?action=seed');
    exit(0);
}

if ($action === 'seed') {
    if (!$exists || !in_array('anc_patients', $present, true)) {
        $out('The tables do not exist yet. Run ?action=schema first.');
        exit(1);
    }
    $out('Seeding…');
    $out();
    $_GET['confirm'] = '1';   // seed.php's own guard, already answered here
    require __DIR__ . '/seed.php';
    exit(0);
}

$out('Unknown action "' . $action . '". Use schema or seed.');
exit(1);
