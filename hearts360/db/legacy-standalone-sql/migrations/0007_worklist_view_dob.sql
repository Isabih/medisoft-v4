-- 0007 Add date_of_birth to v_worklist so the worklist can show patient age.
CREATE OR REPLACE VIEW v_worklist AS
SELECT
  a.appointment_date AS visit_date,
  a.appointment_time AS scheduled_at,
  a.status AS appointment_status,
  a.visit_type,
  p.id AS patient_id,
  p.patient_code,
  p.full_name,
  p.sex,
  p.date_of_birth,
  p.phone,
  p.care_status,
  p.control_status,
  v.systolic_bp,
  v.diastolic_bp,
  v.fbs_mg_dl,
  v.rbs_mg_dl
FROM appointments a
JOIN patients p ON p.id = a.patient_id
LEFT JOIN vitals v ON v.id = (
  SELECT v2.id FROM vitals v2 WHERE v2.patient_id = p.id ORDER BY v2.measured_at DESC LIMIT 1
);
