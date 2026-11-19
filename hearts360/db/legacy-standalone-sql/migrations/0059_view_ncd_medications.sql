-- 0059_view_ncd_medications.sql
-- Hearts360 view for current NCD medications by patient.
-- Supports both schemas:
--   1) Newer schema using prescriptions + medication_catalog.name
--   2) Older schema using medication_orders + medication_catalog.medication_name

SET @sql = (
    SELECT IF(
        EXISTS(
            SELECT 1
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
              AND table_name = 'prescriptions'
        ),
        'CREATE OR REPLACE VIEW view_ncd_medications AS
         SELECT
             p.id AS patient_id,
             p.patient_code,
             p.full_name AS patient_name,
             GROUP_CONCAT(
                 DISTINCT COALESCE(mc.name, rx.drug_name)
                 ORDER BY COALESCE(mc.name, rx.drug_name) ASC
                 SEPARATOR '', ''
             ) AS current_medications,
             MAX(rx.ordered_at) AS recent_medication_date
         FROM prescriptions rx
         JOIN patients p ON p.id = rx.patient_id
         LEFT JOIN medication_catalog mc ON mc.id = rx.medication_id
         LEFT JOIN program_enrollments pe
                ON pe.patient_id = p.id
               AND pe.program = ''ncd''
               AND pe.is_active = 1
         WHERE (p.deleted_at IS NULL OR p.deleted_at = ''0000-00-00 00:00:00'')
           AND p.is_active = 1
           AND rx.voided_at IS NULL
           AND rx.status IN (''pending_dispensing'', ''dispensed'', ''partially_dispensed'')
           AND (
                 pe.id IS NOT NULL
                 OR EXISTS (
                     SELECT 1
                       FROM patient_conditions pc
                      WHERE pc.patient_id = p.id
                        AND pc.status = ''active''
                 )
               )
         GROUP BY p.id, p.patient_code, p.full_name',
        'CREATE OR REPLACE VIEW view_ncd_medications AS
         SELECT
             p.id AS patient_id,
             p.patient_code,
             p.full_name AS patient_name,
             GROUP_CONCAT(
                 DISTINCT mc.medication_name
                 ORDER BY mc.medication_name ASC
                 SEPARATOR '', ''
             ) AS current_medications,
             MAX(mo.ordered_at) AS recent_medication_date
         FROM medication_orders mo
         JOIN patients p ON p.id = mo.patient_id
         LEFT JOIN medication_catalog mc ON mc.id = mo.medication_id
         WHERE mo.order_status IN (''pending_dispensing'', ''dispensed'')
           AND (
                 p.is_active = 1
                 OR p.is_active IS NULL
               )
         GROUP BY p.id, p.patient_code, p.full_name'
    )
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;