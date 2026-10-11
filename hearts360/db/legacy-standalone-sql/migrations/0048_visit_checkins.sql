-- 0048 Reception orientation / arrival check-ins.
-- Records that a patient is physically present and routed to the NCD clinic for
-- a given day. Together with same-day vitals this drives the worklist
-- "Already arrived" count:  arrived = has a check-in today OR vitals recorded today.
-- (POC payment is intentionally NOT modelled yet.)
CREATE TABLE IF NOT EXISTS visit_checkins (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id      BIGINT UNSIGNED NOT NULL,
  appointment_id  BIGINT UNSIGNED NULL,            -- set when arriving for a booked visit; NULL for walk-ins
  facility_id     BIGINT UNSIGNED NULL,
  program         ENUM('ncd') NOT NULL DEFAULT 'ncd',
  routed_to       VARCHAR(40) NOT NULL DEFAULT 'ncd',
  source          ENUM('reception','walk_in','self') NOT NULL DEFAULT 'reception',
  checkin_date    DATE NOT NULL,                   -- clinic day (one check-in per patient/program/day)
  checkin_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  oriented_by     BIGINT UNSIGNED NULL,
  note            VARCHAR(255) NULL,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_checkin_day (patient_id, program, checkin_date),
  INDEX idx_checkin_date (checkin_date),
  INDEX idx_checkin_patient (patient_id, checkin_date),
  CONSTRAINT fk_checkin_patient  FOREIGN KEY (patient_id)     REFERENCES patients(id)     ON DELETE CASCADE,
  CONSTRAINT fk_checkin_appt     FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT fk_checkin_facility FOREIGN KEY (facility_id)    REFERENCES facilities(id)   ON DELETE SET NULL,
  CONSTRAINT fk_checkin_user     FOREIGN KEY (oriented_by)    REFERENCES users(id)        ON DELETE SET NULL
) ENGINE=InnoDB;
