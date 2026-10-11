-- 0002 Facility scoping + transfer destination FK
-- Adds facility_id to patients and encounters; FK-ifies transfer destinations.

ALTER TABLE patients
  ADD COLUMN facility_id BIGINT UNSIGNED NULL AFTER patient_code,
  ADD INDEX idx_patients_facility_status (facility_id, care_status),
  ADD CONSTRAINT fk_patients_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL;

ALTER TABLE encounters
  ADD COLUMN facility_id BIGINT UNSIGNED NULL AFTER patient_id,
  ADD INDEX idx_encounters_facility (facility_id, encounter_date),
  ADD CONSTRAINT fk_encounters_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL;

-- Keep the existing free-text destination_facility as a fallback for external
-- facilities not present in the facilities table, but add a real FK for known ones.
ALTER TABLE transfers
  ADD COLUMN destination_facility_id BIGINT UNSIGNED NULL AFTER destination_facility,
  ADD INDEX idx_transfers_destination (destination_facility_id),
  ADD CONSTRAINT fk_transfers_destination FOREIGN KEY (destination_facility_id) REFERENCES facilities(id) ON DELETE SET NULL;
