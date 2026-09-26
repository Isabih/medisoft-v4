<?php
/**
 * Minimal forward-only migration runner.
 *
 * Usage:
 *   php sql/migrate.php            Apply all pending migrations.
 *   php sql/migrate.php status     Show applied vs pending without changes.
 *
 * Baseline: load sql/schema.sql ONCE first (creates the database + core tables),
 * then run this to apply sql/migrations/*.sql in filename order. Each file is
 * recorded in schema_migrations so it is never applied twice.
 */
declare(strict_types=1);

$dbConfig = require __DIR__ . '/../config/database.php';

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $dbConfig['host'],
    $dbConfig['port'],
    $dbConfig['database'],
    $dbConfig['charset']
);

try {
    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => true, // allow multi-statement SQL files
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, "Cannot connect to database: " . $e->getMessage() . "\n");
    fwrite(STDERR, "Load sql/schema.sql first and check config/database.php.\n");
    exit(1);
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (' .
    ' migration VARCHAR(191) PRIMARY KEY,' .
    ' applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP' .
    ') ENGINE=InnoDB'
);

$applied = $pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$applied = array_flip($applied);

$dir = __DIR__ . '/migrations';
$files = glob($dir . '/*.sql') ?: [];
sort($files, SORT_STRING);

$mode = $argv[1] ?? 'migrate';

if ($mode === 'status') {
    echo "Migration status:\n";
    foreach ($files as $file) {
        $name = basename($file);
        echo (isset($applied[$name]) ? '  [applied] ' : '  [pending] ') . $name . "\n";
    }
    exit(0);
}

$ran = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (isset($applied[$name])) {
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false || trim($sql) === '') {
        echo "Skipping empty migration: $name\n";
    } else {
        echo "Applying $name ... ";
        try {
            $pdo->beginTransaction();
            $pdo->exec($sql);
            // DDL auto-commits in MySQL, so commit may be a no-op; guard it.
            if ($pdo->inTransaction()) {
                $pdo->commit();
            }
            echo "done\n";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            fwrite(STDERR, "FAILED: " . $e->getMessage() . "\n");
            exit(1);
        }
    }

    $stmt = $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (:m)');
    $stmt->execute(['m' => $name]);
    $ran++;
}

echo $ran === 0 ? "Nothing to migrate. Database is up to date.\n" : "Applied $ran migration(s).\n";
