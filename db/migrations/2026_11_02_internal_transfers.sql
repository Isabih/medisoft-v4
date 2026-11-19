-- 2026-11-02 internal_transfers: the log of "Internal Orientation" (patient moved from one service to another
-- inside the facility). Until now the table existed only in db/gisenyi_198.sql, so a fresh install did not have it.
-- Idempotent (CREATE TABLE IF NOT EXISTS). The foreign keys the old dump has (to services and users) are left out
-- on purpose: they made the statement fail on databases whose users/services tables differ, and the code checks
-- the service itself (APIs/opd/internal_transfer_lib.php). An existing table is not touched.
CREATE TABLE IF NOT EXISTS `internal_transfers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` varchar(50) NOT NULL,
  `from_service_id` int DEFAULT NULL,
  `to_service_id` int NOT NULL,
  `transfer_date` date NOT NULL,
  `transfer_reason` text NOT NULL,
  `transferred_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_client_date` (`client_id`,`transfer_date`),
  KEY `idx_service` (`to_service_id`),
  KEY `from_service_id` (`from_service_id`),
  KEY `transferred_by` (`transferred_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
