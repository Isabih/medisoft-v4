-- 2026-11-01  Irembo settings of this facility (one row, id = 1).
-- Read by app/config/irembo_settings.php, edited in Settings > Irembo (settings/irembo.php).
-- Idempotent: CREATE TABLE IF NOT EXISTS. Applied by db/auto_migrate.php on the first request after deploy.
-- The secret is never stored in clear text: secret_ciphertext = base64(iv | tag | AES-256-GCM data).
CREATE TABLE IF NOT EXISTS `local_irembo_settings` (
  `id` tinyint unsigned NOT NULL,
  `fosa_id` varchar(20) NOT NULL,
  `payment_account_identifier` varchar(150) NOT NULL,
  `item_code` varchar(150) NOT NULL,
  `public_key` varchar(500) NOT NULL,
  `secret_ciphertext` text NOT NULL,
  `callback_url` varchar(500) DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `local_irembo_settings_chk_1` CHECK ((`id` = 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
