-- Pharmacy stock count (physical inventory checklist) staging tables (2026-09-21)
--
-- Counts are staged here, never written straight to products/stock, so a count that
-- takes hours or days across several staff never leaves the live store balance
-- (which dispensing and billing read from) in a half-finished state. Finalizing
-- (pharmacy/stock/api/stock_count.php, action=finalize) is the one step that turns
-- a session's counts into real `stock` ledger rows.
--
-- UNIQUE (session_id, prod_id) on stock_count_lines is what makes re-entering a
-- product's count an edit instead of a duplicate row; the save endpoint upserts
-- against it (INSERT ... ON DUPLICATE KEY UPDATE).

CREATE TABLE IF NOT EXISTS stock_count_sessions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  started_by  INT NOT NULL,
  started_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status      ENUM('open','closed') NOT NULL DEFAULT 'open',
  note        VARCHAR(255) NULL,
  closed_by   INT NULL,
  closed_at   DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_count_lines (
  id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  session_id                INT UNSIGNED NOT NULL,
  prod_id                   INT NOT NULL,
  counted_qty               INT NOT NULL,
  system_balance_at_count   INT NOT NULL DEFAULT 0,
  counted_by                INT NOT NULL,
  counted_at                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  applied_at                DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_session_product (session_id, prod_id),
  KEY idx_prod (prod_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
