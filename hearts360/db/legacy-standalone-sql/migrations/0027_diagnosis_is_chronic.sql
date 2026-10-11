-- 0027 Flag chronic (NCD) diagnoses so they recur on the patient's problem list,
-- distinct from acute / one-off diagnoses that belong only to their visit.
-- Chronic-by-default is derived from the NCD catalog (condition_id), but the
-- clinician can override per diagnosis; this column stores the final decision.
ALTER TABLE encounter_diagnoses
  ADD COLUMN is_chronic TINYINT(1) NOT NULL DEFAULT 0 AFTER diagnosis_status;

-- Backfill: anything already linked to the NCD catalog is chronic.
UPDATE encounter_diagnoses SET is_chronic = 1 WHERE condition_id IS NOT NULL;
