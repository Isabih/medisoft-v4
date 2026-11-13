-- Production dumps sometimes lose AUTO_INCREMENT / PRIMARY KEY on encounter tables.
-- Without this, generate fails with: Field 'id' doesn't have a default value
-- Run once after importing a site dump:

ALTER TABLE encounter_main
  MODIFY id INT NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (id);

SET @m := (SELECT COALESCE(MAX(id),0)+1 FROM encounter_main);
SET @sql := CONCAT('ALTER TABLE encounter_main AUTO_INCREMENT=', @m);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

ALTER TABLE encounter_patients
  MODIFY id INT NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (id);

SET @m := (SELECT COALESCE(MAX(id),0)+1 FROM encounter_patients);
SET @sql := CONCAT('ALTER TABLE encounter_patients AUTO_INCREMENT=', @m);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Sync attempt log (Upload Manager) — same dump defect
ALTER TABLE rhie_upload_sync_log
  MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (id);

SET @m := (SELECT COALESCE(MAX(id),0)+1 FROM rhie_upload_sync_log);
SET @sql := CONCAT('ALTER TABLE rhie_upload_sync_log AUTO_INCREMENT=', @m);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
