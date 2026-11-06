<?php
/**
 * 002 - Add address fields to hiv_patients table
 *
 * Adds sector, cell, and village columns for complete address tracking
 */
declare(strict_types=1);

try {
    require_once __DIR__ . '/../../includes/db_link.php';
    $pdo = hiv_pdo();
    
    // Disable foreign key checks temporarily
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Create migration tracking table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `hiv_schema_migrations` (
      `id` bigint unsigned NOT NULL AUTO_INCREMENT,
      `version` varchar(20) NOT NULL,
      `applied_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_version` (`version`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Check if already applied
    $applied = $pdo->query("SELECT 1 FROM hiv_schema_migrations WHERE version = '002'")->fetchColumn();
    if ($applied) {
        echo "Migration 002 already applied.\n";
        return;
    }
    
    // Add address columns to hiv_patients table
    $pdo->exec("ALTER TABLE hiv_patients ADD COLUMN sector varchar(100) DEFAULT NULL AFTER district");
    $pdo->exec("ALTER TABLE hiv_patients ADD COLUMN cell varchar(100) DEFAULT NULL AFTER sector");
    $pdo->exec("ALTER TABLE hiv_patients ADD COLUMN village varchar(100) DEFAULT NULL AFTER cell");
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Record migration
    $pdo->prepare("INSERT INTO hiv_schema_migrations (version, applied_at) VALUES ('002', NOW())")->execute();
    
    echo "Migration 002 completed successfully.\n";
} catch (PDOException $e) {
    // Re-enable foreign key checks on error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (Throwable $e2) {}
    die("Migration failed: " . $e->getMessage() . "\n");
} catch (Throwable $e) {
    // Re-enable foreign key checks on error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (Throwable $e2) {}
    die("Migration failed: " . $e->getMessage() . "\n");
}
