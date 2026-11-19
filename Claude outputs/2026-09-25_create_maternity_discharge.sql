-- Migration: dedicated maternity discharge marker, so the "discharged = read only"
-- lock fires ONLY on an explicit Discharge, not when a visit is merely Completed
-- (both currently set clientts.token_end, which is a host table we must not extend).
--
-- Module-owned table, keyed per visit (client_id + date), like the queue. No host
-- table is touched. Review before running; run once in phpMyAdmin.
--
-- Written by app/api/maternity/discharge_update.php on the Discharge button;
-- read by maternity/maternity-hearts.php to lock the maternity record forms.

CREATE TABLE IF NOT EXISTS `maternity_discharge` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`     INT NOT NULL,
  `date`          DATE NOT NULL,
  `discharged_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `discharged_by` INT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_maternity_discharge_visit` (`client_id`, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
