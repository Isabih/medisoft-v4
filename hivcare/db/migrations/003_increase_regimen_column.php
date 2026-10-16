<?php
/**
 * 003 - Increase regimen column size to accommodate longer regimen strings
 * 
 * This migration increases the regimen column from varchar(100) to varchar(255)
 * to handle longer regimen descriptions from clinical data imports.
 */
declare(strict_types=1);

try {
    require_once __DIR__ . '/../../includes/db_link.php';
    $pdo = hiv_pdo();
    
    // Check current column size first
    $stmt = $pdo->query("SHOW COLUMNS FROM hiv_patients LIKE 'regimen'");
    $columnInfo = $stmt->fetch();
    echo "Current regimen column type: " . ($columnInfo['Type'] ?? 'NOT FOUND') . "\n";
    
    // Force alter regardless of migration tracking
    $pdo->exec("ALTER TABLE hiv_patients MODIFY COLUMN regimen varchar(255) DEFAULT NULL");
    echo "Updated hiv_patients.regimen to varchar(255)\n";
    
    $pdo->exec("ALTER TABLE hiv_program_enrollments MODIFY COLUMN regimen varchar(255) DEFAULT NULL");
    echo "Updated hiv_program_enrollments.regimen to varchar(255)\n";
    
    $pdo->exec("ALTER TABLE hiv_drug_refills MODIFY COLUMN regimen varchar(255) NOT NULL");
    echo "Updated hiv_drug_refills.regimen to varchar(255)\n";
    
    // Check if migration record exists, if not add it
    $applied = $pdo->query("SELECT 1 FROM hiv_schema_migrations WHERE version = '003'")->fetchColumn();
    if (!$applied) {
        $pdo->prepare("INSERT INTO hiv_schema_migrations (version, applied_at) VALUES ('003', NOW())")->execute();
        echo "Migration 003 recorded.\n";
    } else {
        echo "Migration 003 already recorded.\n";
    }
    
    echo "Migration 003 completed successfully.\n";
} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
} catch (Throwable $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
