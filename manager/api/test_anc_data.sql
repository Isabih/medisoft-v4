-- ============================================================
-- ANC HMIS REPORT - TEST DATA
-- Uses real patients: 3,10,14,15,17,18,21,24,25,27
-- Date range: last 30 days from today (covers today's date)
-- Run this on rukumberi_new database
-- ============================================================

SET @today   = CURDATE();
SET @d1      = DATE_SUB(CURDATE(), INTERVAL 5  DAY);
SET @d2      = DATE_SUB(CURDATE(), INTERVAL 10 DAY);
SET @d3      = DATE_SUB(CURDATE(), INTERVAL 15 DAY);
SET @d4      = DATE_SUB(CURDATE(), INTERVAL 20 DAY);
SET @d5      = DATE_SUB(CURDATE(), INTERVAL 25 DAY);

-- ============================================================
-- 1. anc_consultation (needed as FK for all other tables)
--    patient 10 already has consultation_id=195
--    Insert for the rest
-- ============================================================
INSERT INTO anc_consultation (patient_id, visit_date, catchment_area, is_risky) VALUES
(3,  @today, '', 0),   -- will get auto id, call it C3
(14, @d1,    '', 0),
(15, @d2,    '', 1),   -- risky → indicator 8
(17, @d3,    '', 0),
(18, @d4,    '', 0),
(21, @d5,    '', 0),
(24, @today, '', 0),
(25, @d1,    '', 0),
(27, @d2,    '', 0);

-- Capture the inserted consultation IDs
-- We'll use a temp table to map patient→consultation
CREATE TEMPORARY TABLE tmp_cons AS
SELECT anc_consultation_id AS cid, patient_id AS pid
FROM anc_consultation
WHERE patient_id IN (3,10,14,15,17,18,21,24,25,27)
ORDER BY anc_consultation_id;

-- ============================================================
-- 2. anc_followup  (core of all indicators)
-- ============================================================
-- patient 3  → First Visit, Standard (age 2005 = ~19 yrs → indicator 4)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit', @today, 'No'
FROM tmp_cons WHERE pid = 3;

-- patient 10 → First Visit, Standard (age 2001 = ~23 yrs)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
VALUES (10, 195, 'Routine ANC Checkup (Standard)', 'First Visit', @d1, 'No');

-- patient 14 → First Visit, Standard (age 1993 = ~31 yrs)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit', @d1, 'No'
FROM tmp_cons WHERE pid = 14;

-- patient 15 → First Visit, Standard (age 2000 = ~24 yrs) — RISKY
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit', @d2, 'Yes'
FROM tmp_cons WHERE pid = 15;

-- patient 17 → 4 standard visits (indicators 6)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit',   @d3, 'No' FROM tmp_cons WHERE pid = 17;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Second Visit',  @d2, 'No' FROM tmp_cons WHERE pid = 17;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Third Visit',   @d1, 'No' FROM tmp_cons WHERE pid = 17;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Fourth Visit',  @today, 'No' FROM tmp_cons WHERE pid = 17;

-- patient 18 → 8 standard visits (indicators 6 & 7)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit',   @d5, 'No' FROM tmp_cons WHERE pid = 18;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Second Visit',  @d4, 'No' FROM tmp_cons WHERE pid = 18;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Third Visit',   @d3, 'No' FROM tmp_cons WHERE pid = 18;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Fourth Visit',  @d2, 'No' FROM tmp_cons WHERE pid = 18;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Fifth Visit',   @d1, 'No' FROM tmp_cons WHERE pid = 18;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Sixth Visit',   @today, 'No' FROM tmp_cons WHERE pid = 18;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Seventh Visit', @today, 'No' FROM tmp_cons WHERE pid = 18;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Eighth Visit',  @today, 'No' FROM tmp_cons WHERE pid = 18;

-- patient 21 → Non-standard visit (should NOT count in indicator 1)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Visit Due to Health Concern (Non-standard)', NULL, @d5, 'No' FROM tmp_cons WHERE pid = 21;

-- patient 24 → First Visit, Standard + Fourth Visit (for indicator 30 partner)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit',  @today, 'No' FROM tmp_cons WHERE pid = 24;
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'Fourth Visit', @today, 'No' FROM tmp_cons WHERE pid = 24;

-- patient 25 → First Visit, Standard
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit', @d1, 'No' FROM tmp_cons WHERE pid = 25;

-- patient 27 → First Visit, Standard (age 2006 = ~18 yrs → indicator 4)
INSERT INTO anc_followup (patient_id, consultation_id, visit_type, visit_label, followup_date, is_risky)
SELECT pid, cid, 'Routine ANC Checkup (Standard)', 'First Visit', @d2, 'No' FROM tmp_cons WHERE pid = 27;

-- ============================================================
-- 3. anc_ultrasound — pregnancy weeks for indicators 5, 21, 31
-- ============================================================
-- patients 3,10,14,24,25 → within 12 weeks (indicator 5)
-- patient 15 → 20 weeks (not within 12)
INSERT INTO anc_ultrasound (patient_id, consultation_id, pregnancy_weeks, ultrasound)
SELECT f.patient_id, f.consultation_id, '10.3', 'Yes'
FROM anc_followup f JOIN tmp_cons c ON f.patient_id = c.pid
WHERE f.patient_id IN (3,10,14,24,25) AND f.visit_label = 'First Visit';

INSERT INTO anc_ultrasound (patient_id, consultation_id, pregnancy_weeks, ultrasound)
SELECT f.patient_id, f.consultation_id, '20.0', 'No'
FROM anc_followup f JOIN tmp_cons c ON f.patient_id = c.pid
WHERE f.patient_id = 15 AND f.visit_label = 'First Visit';

-- ============================================================
-- 4. anc_vitals — MUAC for indicators 15, 16
-- ============================================================
-- patient 3  → MUAC 19 (malnourished < 21)
-- patient 10 → MUAC 23 (normal)
-- patient 14 → MUAC 20 (malnourished)
-- patient 25 → MUAC 22 (normal)
INSERT INTO anc_vitals (patient_id, consultation_id, temperature, height_cm, weight_kg, bmi, muac_cm, rr, hr, bp, fundal_height_cm, fetal_presentation, fetal_heartbeat_bpm, fetal_movement)
SELECT f.patient_id, f.consultation_id,
  36.6, 160.0, 60.0, 23.4,
  CASE f.patient_id WHEN 3 THEN 19.0 WHEN 10 THEN 23.0 WHEN 14 THEN 20.0 WHEN 25 THEN 22.0 END,
  18, 80, '120/80', 28.0, 'Cephalic', 140, 'Yes'
FROM anc_followup f JOIN tmp_cons c ON f.patient_id = c.pid
WHERE f.patient_id IN (3,10,14,25) AND f.visit_label = 'First Visit';

-- ============================================================
-- 5. anc_lab_panel — hemoglobin, RPR, hepatitis_b for indicators 17–23
-- ============================================================
-- patient 3  → Hgb 8.5 (anemia), RPR Positive, HBV Positive
-- patient 10 → Hgb 11.0 (normal), RPR Negative, HBV Negative
-- patient 14 → Hgb 6.5 (severe anemia), RPR Negative, HBV Positive
-- patient 25 → Hgb 12.0 (normal), RPR Negative, HBV Negative
INSERT INTO anc_lab_panel (patient_id, consultation_id, hemoglobin, rpr_mother, hepatitis_b)
SELECT f.patient_id, f.consultation_id,
  CASE f.patient_id WHEN 3 THEN '8.5' WHEN 10 THEN '11.0' WHEN 14 THEN '6.5' WHEN 25 THEN '12.0' END,
  CASE f.patient_id WHEN 3 THEN 'Positive' ELSE 'Negative' END,
  CASE f.patient_id WHEN 3 THEN 'Positive' WHEN 14 THEN 'Positive' ELSE 'Negative' END
FROM anc_followup f JOIN tmp_cons c ON f.patient_id = c.pid
WHERE f.patient_id IN (3,10,14,25) AND f.visit_label = 'First Visit';

-- ============================================================
-- 6. anc_prevention_education — iron_folic, mosquito_net, mms for 13,14,32
-- ============================================================
INSERT INTO anc_prevention_education (patient_id, consultation_id, iron_folic, mosquito_net, mms)
SELECT f.patient_id, f.consultation_id,
  CASE f.patient_id WHEN 21 THEN 'No' ELSE 'Yes' END,  -- iron_folic
  CASE f.patient_id WHEN 21 THEN 'No' ELSE 'Yes' END,  -- mosquito_net (first visit)
  CASE f.patient_id WHEN 3 THEN 'Yes' WHEN 10 THEN 'Yes' ELSE 'No' END  -- mms
FROM anc_followup f JOIN tmp_cons c ON f.patient_id = c.pid
WHERE f.visit_label = 'First Visit' AND f.patient_id IN (3,10,14,15,24,25,27);

-- ============================================================
-- 7. anc_vaccinations — TD1, TD2-5, Full for indicators 10,11,12
-- ============================================================
INSERT INTO anc_vaccinations (patient_id, consultation_id, vaccine, dosage, taken_on)
SELECT pid, cid, 'Tetanus Toxoid', 'TD1', @today FROM tmp_cons WHERE pid = 3;

INSERT INTO anc_vaccinations (patient_id, consultation_id, vaccine, dosage, taken_on)
SELECT pid, cid, 'Tetanus Toxoid', 'TD2', @d1 FROM tmp_cons WHERE pid = 10;

INSERT INTO anc_vaccinations (patient_id, consultation_id, vaccine, dosage, taken_on)
SELECT pid, cid, 'Tetanus Toxoid', 'TD3', @d2 FROM tmp_cons WHERE pid = 14;

INSERT INTO anc_vaccinations (patient_id, consultation_id, vaccine, dosage, taken_on)
SELECT pid, cid, 'Tetanus Toxoid', 'Full completed', @d3 FROM tmp_cons WHERE pid = 15;

INSERT INTO anc_vaccinations (patient_id, consultation_id, vaccine, dosage, taken_on)
SELECT pid, cid, 'Tetanus Toxoid', 'Full completed', @d4 FROM tmp_cons WHERE pid = 17;

-- ============================================================
-- 8. anc_general_info — surgical scar for indicator 9
-- ============================================================
INSERT INTO anc_general_info (patient_id, consultation_id, surgical_cervical_trauma)
SELECT pid, cid, 'Yes' FROM tmp_cons WHERE pid IN (3, 14);

-- ============================================================
-- 9. anc_patient_details — accompanied_by_partner for 30, 31
-- ============================================================
-- patient 24 came with partner (has both First and Fourth visit)
INSERT INTO anc_patient_details (patient_id, accompanied_by_partner, visit_date)
VALUES (24, 1, @today);

-- ============================================================
-- 10. patients — set disability=1 for indicator 33
-- ============================================================
UPDATE patients SET disability = 1 WHERE patient_id = 27;

-- ============================================================
-- VERIFY: Quick count check
-- ============================================================
SELECT 'anc_followup'             AS tbl, COUNT(*) AS cnt FROM anc_followup
UNION ALL SELECT 'anc_ultrasound',           COUNT(*) FROM anc_ultrasound
UNION ALL SELECT 'anc_vitals',               COUNT(*) FROM anc_vitals
UNION ALL SELECT 'anc_lab_panel',            COUNT(*) FROM anc_lab_panel
UNION ALL SELECT 'anc_prevention_education', COUNT(*) FROM anc_prevention_education
UNION ALL SELECT 'anc_vaccinations',         COUNT(*) FROM anc_vaccinations
UNION ALL SELECT 'anc_general_info',         COUNT(*) FROM anc_general_info
UNION ALL SELECT 'anc_patient_details',      COUNT(*) FROM anc_patient_details;

DROP TEMPORARY TABLE IF EXISTS tmp_cons;
