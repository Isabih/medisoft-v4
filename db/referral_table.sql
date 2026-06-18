-- Referral table for transfert module (run once per facility database)
CREATE TABLE IF NOT EXISTS `referral` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `referral_type` varchar(50) DEFAULT NULL,
  `referral_date` datetime NOT NULL,
  `referral_reason_id` int DEFAULT NULL,
  `reference_hospital_id` int DEFAULT NULL,
  `referral_status` int DEFAULT NULL,
  `ambulance_call_time` datetime DEFAULT NULL,
  `departure_time` datetime DEFAULT NULL,
  `receiving_clinician_contact` varchar(255) DEFAULT NULL,
  `receiving_clinician_name` varchar(255) DEFAULT NULL,
  `receiving_clinician_title` varchar(50) DEFAULT NULL,
  `insurance_type` varchar(50) DEFAULT NULL,
  `caregiver_id` int DEFAULT NULL,
  `caregiver_contact` varchar(100) DEFAULT NULL,
  `service_type` varchar(50) DEFAULT NULL,
  `rhie_status` int NOT NULL DEFAULT 0,
  `deleted` tinyint NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_referral_client_date` (`client_id`, `referral_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- If diag_client.reference_reason is missing, run:
-- ALTER TABLE diag_client ADD reference_reason TEXT NULL DEFAULT NULL AFTER ref;
