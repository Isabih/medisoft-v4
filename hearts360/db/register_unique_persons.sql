-- =============================================================================
-- NCD register WITHOUT duplicates (2026-10-01) - run in phpMyAdmin on the
-- facility database (MySQL 8). Read-only.
--
-- The register counts Medisoft patient IDs; one person can have 2-4 IDs when
-- reception opened a new file. Here two IDs are the same person when:
--   same name (word order, case and accents ignored)
--   AND (same phone  OR  same sex + same year of birth)
-- Dummy phones (6+ equal digits, e.g. 0780000000) never link two files.
-- Same rule as hearts360/includes/register_unique.php (api/register-unique.php).
-- =============================================================================
WITH reg AS (                      -- the 844/845 register members (one row per patient ID)
  SELECT patient_id AS pid FROM view_ncd_clients
  UNION
  SELECT client_id FROM ncds
   WHERE vitael_id = 19 AND value IN ('1','2','3','4') AND COALESCE(deleted,0) = 0
  UNION
  SELECT np.medisoft_patient_id FROM ncd_patient_conditions pc
    JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
         AND LOWER(cc.code) IN ('htn','dm','asthma','hf')
    JOIN ncd_patients np ON np.id = pc.patient_id
   WHERE pc.status = 'active'
  UNION
  SELECT patient_id FROM ncd_diagnoses
   WHERE LOWER(ncd_diagnoses) LIKE '%hypertension%' OR LOWER(ncd_diagnoses) LIKE '%diabet%'
      OR LOWER(ncd_diagnoses) LIKE '%asthma%' OR LOWER(ncd_diagnoses) LIKE '%heart failure%'
  UNION
  SELECT n.client_id FROM ncds n
    JOIN products p ON p.prod_id = CAST(n.ttt AS UNSIGNED)
   WHERE n.vitael_id = 26 AND COALESCE(n.deleted,0) = 0
     AND p.description REGEXP 'amlodipin|nifedipin|captopril|hydrochlorothiazid|atenolol|methyldopa|losartan|lisinopril'
   GROUP BY n.client_id HAVING COUNT(DISTINCT DATE(n.date)) >= 2
),
base AS (                          -- name, phone, sex, age of each ID
  SELECT r.pid,
         COALESCE(NULLIF(TRIM(mp.beneficiary), ''),
                  NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), '')) AS nm,
         RIGHT(REGEXP_REPLACE(COALESCE(mp.tel, ''), '[^0-9]', ''), 9)              AS ph,
         CASE mp.sex WHEN 1 THEN 'm' WHEN 2 THEN 'f' END                            AS sx,
         NULLIF(TRIM(mp.age), '')                                                   AS ag
    FROM reg r
    LEFT JOIN patients mp ON mp.patient_id = r.pid
   WHERE r.pid IS NOT NULL
),
k AS (                             -- matching keys
  SELECT b.pid,
         (SELECT GROUP_CONCAT(w.word ORDER BY w.word SEPARATOR ' ')
            FROM JSON_TABLE(CONCAT('["', REPLACE(TRIM(REGEXP_REPLACE(LOWER(CONVERT(b.nm USING utf8mb4)), '[^[:alpha:]]+', ' ')), ' ', '","'), '"]'),
                            '$[*]' COLUMNS (word VARCHAR(100) CHARACTER SET utf8mb4 PATH '$')) w
           WHERE w.word <> '')                                                      AS nk,
         CASE WHEN LENGTH(b.ph) = 9 AND b.ph NOT REGEXP '([0-9])\\1{5}' THEN b.ph END AS ph,
         b.sx,
         CASE WHEN b.ag REGEXP '^[0-9]{4}-'     THEN YEAR(LEFT(b.ag, 10))
              WHEN b.ag REGEXP '^[0-9]{1,3}$'   THEN YEAR(CURDATE()) - CAST(b.ag AS UNSIGNED) END AS yb
    FROM base b
),
p1 AS (SELECT k.*, MIN(pid) OVER (PARTITION BY COALESCE(CASE WHEN nk <> '' AND ph IS NOT NULL THEN CONCAT(nk,'|',ph) END COLLATE utf8mb4_0900_ai_ci, CONCAT('#',pid))) AS g FROM k),
p2 AS (SELECT p1.*, MIN(g) OVER (PARTITION BY COALESCE(CASE WHEN nk <> '' AND sx IN ('m','f') AND yb IS NOT NULL THEN CONCAT(nk,'|',sx,'|',yb) END COLLATE utf8mb4_0900_ai_ci, CONCAT('#',pid))) AS g2 FROM p1),
persons AS (SELECT pid, MIN(g2) OVER (PARTITION BY COALESCE(CASE WHEN nk <> '' AND ph IS NOT NULL THEN CONCAT(nk,'|',ph) END COLLATE utf8mb4_0900_ai_ci, CONCAT('#',pid))) AS person_id FROM p2)

SELECT COUNT(*)                             AS patient_ids,        -- what the page shows today
       COUNT(DISTINCT person_id)            AS unique_persons,     -- without duplicates
       COUNT(*) - COUNT(DISTINCT person_id) AS duplicate_records
  FROM persons;

-- To LIST the duplicates instead, replace the last SELECT with:
--   SELECT person_id, GROUP_CONCAT(pid ORDER BY pid) AS patient_ids, COUNT(*) AS files
--     FROM persons GROUP BY person_id HAVING COUNT(*) > 1 ORDER BY files DESC;
