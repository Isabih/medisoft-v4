-- 0017 Per-visit lab assessment (1:1 with encounter): "No lab tests needed today"
-- flag + the free-text lab note. Mirrors encounter_complaint_assessment.
CREATE TABLE IF NOT EXISTS encounter_lab_assessment (
  encounter_id  BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  no_labs_today TINYINT(1) NULL DEFAULT NULL,
  lab_note      TEXT NULL,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ela_enc FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE
) ENGINE=InnoDB;
