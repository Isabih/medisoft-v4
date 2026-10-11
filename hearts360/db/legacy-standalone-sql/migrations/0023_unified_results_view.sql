-- 0023 Unified read view over BOTH result sources so "all of a patient's tests"
-- can be queried in one place, each tagged 'lab' or 'poc'. Pure read layer:
-- the underlying tables (lab_results via the order pipeline, rapid_tests for
-- point-of-care) are unchanged, so every existing write path keeps working.
--
--   source        'lab' | 'poc'
--   status        lab order-test status, or 'completed' for POC (always final)
--   result_numeric parsed number for trends (POC parsed on the fly)
--   specimen      lab specimen name; NULL for POC (recorded at point of care)
--   lab_order_id / order_test_id / priority / derived_from_id  → lab only (NULL for POC)
CREATE OR REPLACE VIEW v_all_test_results AS
SELECT
    'lab'                              AS source,
    lr.patient_id                      AS patient_id,
    lo.encounter_id                    AS encounter_id,
    lr.test_id                         AS test_id,
    t.name                             AS test_name,
    lr.result_value                    AS result_value,
    lr.result_numeric                  AS result_numeric,
    COALESCE(lr.result_unit, t.unit)   AS result_unit,
    lr.result_flag                     AS result_flag,
    sp.name                            AS specimen,
    lot.status                         AS status,
    lr.resulted_at                     AS observed_at,
    lr.resulted_by                     AS performed_by,
    lo.priority                        AS priority,
    lo.id                              AS lab_order_id,
    lr.lab_order_test_id               AS order_test_id,
    lr.derived_from_id                 AS derived_from_id
FROM lab_results lr
JOIN lab_order_tests lot ON lot.id = lr.lab_order_test_id
JOIN lab_orders      lo  ON lo.id  = lot.lab_order_id
JOIN lab_test_catalog t  ON t.id   = lr.test_id
LEFT JOIN specimen_type sp ON sp.id = lot.specimen_id

UNION ALL

SELECT
    'poc'                              AS source,
    r.patient_id                       AS patient_id,
    r.encounter_id                     AS encounter_id,
    r.test_id                          AS test_id,
    t.name                             AS test_name,
    r.result_value                     AS result_value,
    CASE WHEN r.result_value REGEXP '^-?[0-9]+([.][0-9]+)?$'
         THEN CAST(r.result_value AS DECIMAL(12,3)) ELSE NULL END AS result_numeric,
    r.result_unit                      AS result_unit,
    r.result_flag                      AS result_flag,
    NULL                               AS specimen,
    'completed'                        AS status,
    r.performed_at                     AS observed_at,
    r.performed_by                     AS performed_by,
    NULL                               AS priority,
    NULL                               AS lab_order_id,
    NULL                               AS order_test_id,
    NULL                               AS derived_from_id
FROM rapid_tests r
LEFT JOIN lab_test_catalog t ON t.id = r.test_id;
