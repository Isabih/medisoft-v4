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

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

foreach ($creates as $sql) {
    $pdo->exec($sql);
}
