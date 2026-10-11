-- 0028 Per-visit diagnosis assessment (1:1 with encounter): the clinician's
-- free-text "clinical impression / assessment" on the Diagnosis tab.
CREATE TABLE IF NOT EXISTS encounter_diagnosis_assessment (
  encounter_id    BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  impression_note TEXT NULL,
  updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_eda_enc FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE
) ENGINE=InnoDB;
