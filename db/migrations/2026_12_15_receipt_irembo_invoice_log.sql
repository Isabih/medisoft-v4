-- =============================================================================
-- 2026_12_15_receipt_irembo_invoice_log.sql - Cashier > Invoice finder (15 Dec 2026). Idempotent; Windows and Ubuntu alike.
-- -----------------------------------------------------------------------------
-- The Invoice finder can now set or correct the Irembo invoice number of a receipt ("Irembo invoice" button).
-- Every change is kept here: which receipt, the number before and after, who changed it and when.
-- =============================================================================
CREATE TABLE IF NOT EXISTS `receipt_irembo_invoice_log` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `receipt_id`  INT NOT NULL,
  `old_invoice` VARCHAR(100) DEFAULT NULL,
  `new_invoice` VARCHAR(100) DEFAULT NULL,
  `old_status`  TINYINT(1) DEFAULT NULL,
  `new_status`  TINYINT(1) DEFAULT NULL,
  `changed_by`  VARCHAR(150) DEFAULT NULL,
  `changed_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rii_receipt` (`receipt_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
