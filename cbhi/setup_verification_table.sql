-- Create CBHI verification notes table
CREATE TABLE IF NOT EXISTS `cbhi_verification_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` varchar(50) NOT NULL,
  `visit_date` date NOT NULL,
  `ver_status` int(1) DEFAULT 0 COMMENT '0=Pending, 1=Approved, 2=Rejected, 3=Flagged',
  `notes` text DEFAULT NULL,
  `voucher_rssb` varchar(100) DEFAULT NULL,
  `verified_by` varchar(100) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_visit` (`client_id`, `visit_date`),
  KEY `idx_client_id` (`client_id`),
  KEY `idx_visit_date` (`visit_date`),
  KEY `idx_ver_status` (`ver_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
