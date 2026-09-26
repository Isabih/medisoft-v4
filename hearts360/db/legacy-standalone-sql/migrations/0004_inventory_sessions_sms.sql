-- 0004 Inventory ledger, auth sessions, and outreach/SMS log.

-- Medication stock ledger. The UI computes stock; this table backs it.
-- Each row is a stock movement (+ receipts, - dispensing/adjustments).
CREATE TABLE medication_stock (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medication_id BIGINT UNSIGNED NOT NULL,
  facility_id BIGINT UNSIGNED NULL,
  movement_type ENUM('receipt','dispense','adjustment','expiry','transfer_out','transfer_in') NOT NULL,
  quantity_change DECIMAL(12,2) NOT NULL,
  balance_after DECIMAL(12,2) NULL,
  reference_type VARCHAR(60) NULL,
  reference_id BIGINT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_stock_med_facility (medication_id, facility_id, created_at),
  INDEX idx_stock_reference (reference_type, reference_id),
  CONSTRAINT fk_stock_med FOREIGN KEY (medication_id) REFERENCES medication_catalog(id) ON DELETE CASCADE,
  CONSTRAINT fk_stock_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL,
  CONSTRAINT fk_stock_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Server-side auth sessions (used when not running stateless/JWT).
CREATE TABLE sessions (
  id CHAR(64) PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  csrf_token CHAR(64) NULL,
  payload TEXT NULL,
  last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sessions_user (user_id),
  INDEX idx_sessions_expiry (expires_at),
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Outreach / SMS / notification history beyond followup_events.
CREATE TABLE sms_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NULL,
  followup_event_id BIGINT UNSIGNED NULL,
  channel ENUM('sms','call','ussd','app','other') NOT NULL DEFAULT 'sms',
  direction ENUM('outbound','inbound') NOT NULL DEFAULT 'outbound',
  phone VARCHAR(40) NULL,
  message TEXT NULL,
  status ENUM('queued','sent','delivered','failed','received') NOT NULL DEFAULT 'queued',
  provider_reference VARCHAR(120) NULL,
  sent_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sms_patient (patient_id, created_at),
  INDEX idx_sms_status (status, created_at),
  CONSTRAINT fk_sms_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL,
  CONSTRAINT fk_sms_followup FOREIGN KEY (followup_event_id) REFERENCES followup_events(id) ON DELETE SET NULL,
  CONSTRAINT fk_sms_user FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
