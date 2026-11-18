<?php
/**
 * 002 - Add hivcare_clients_extra bridge table
 *
 * This table links HIV Care patients to Medisoft clients for integration.
 * It stores OpenMRS patient identifiers alongside Medisoft client IDs.
 */
declare(strict_types=1);

$creates = [
    'CREATE TABLE IF NOT EXISTS `hivcare_clients_extra` (
      `client_id` bigint unsigned NOT NULL,
      `patient_id` bigint unsigned DEFAULT NULL,
      `patient_code` varchar(100) DEFAULT NULL,
      `national_id` varchar(50) DEFAULT NULL,
      `upid` varchar(50) DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`client_id`),
      KEY `idx_patient_id` (`patient_id`),
      KEY `idx_patient_code` (`patient_code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];

try {
    require_once __DIR__ . '/../../includes/db_link.php';
    $pdo = hiv_pdo();

    // Check if already applied
    $applied = $pdo->query("SELECT 1 FROM hiv_schema_migrations WHERE version = '002'")->fetchColumn();
    if ($applied) {
        echo "Migration 002 already applied.\n";
        return;
    }

    // Create tables
    foreach ($creates as $sql) {
        $pdo->exec($sql);
    }

    // Record migration
    $pdo->prepare("INSERT INTO hiv_schema_migrations (version, applied_at) VALUES ('002', NOW())")->execute();

    echo "Migration 002 completed successfully.\n";
} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
} catch (Throwable $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
