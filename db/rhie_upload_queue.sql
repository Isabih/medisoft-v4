-- Per-facility retry queue for failed HIE uploads (run on each facility database).

CREATE TABLE IF NOT EXISTS `rhie_upload_queue` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `client_id` INT NOT NULL,
  `referral_id` INT DEFAULT NULL,
  `encounter_date` DATE NOT NULL,
  `upload_type` VARCHAR(40) NOT NULL DEFAULT 'transfer',
  `attempts` INT NOT NULL DEFAULT 0,
  `max_attempts` INT NOT NULL DEFAULT 8,
  `last_error` TEXT DEFAULT NULL,
  `next_retry_at` DATETIME NOT NULL,
  `status` ENUM('pending','processing','failed','done') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_queue_status_retry` (`status`, `next_retry_at`),
  KEY `idx_queue_client_date` (`client_id`, `encounter_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
