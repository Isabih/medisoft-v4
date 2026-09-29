-- 0009 Point-of-care blood sugar on the vitals row.
-- The vitals API and the v_worklist view already reference fbs_mg_dl / rbs_mg_dl,
-- so the columns are added here to keep the schema, API and views consistent.
ALTER TABLE vitals
  ADD COLUMN fbs_mg_dl DECIMAL(6,2) NULL AFTER spo2,
  ADD COLUMN rbs_mg_dl DECIMAL(6,2) NULL AFTER fbs_mg_dl;
