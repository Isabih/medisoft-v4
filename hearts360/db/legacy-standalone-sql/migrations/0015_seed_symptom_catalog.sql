-- 0015 Make every complaint resolve to symptom_catalog (consistent symptom_id).
--   1. unique index on symptom_catalog.name (controlled vocabulary, race-safe upserts)
--   2. seed the full UI symptom / red-flag / chief-complaint vocabulary
--   3. backfill existing free-text rows (other_text) to a catalog symptom_id
-- The API also auto-promotes any new typed term on save (see complaints.php).

-- 1. Unique name (only if there are no existing duplicate names and no index yet).
SET @dupes  := (SELECT COUNT(*) FROM (SELECT name FROM symptom_catalog GROUP BY name HAVING COUNT(*) > 1) d);
SET @hasidx := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='symptom_catalog' AND INDEX_NAME='uq_symptom_name');
SET @ddl := IF(@dupes = 0 AND @hasidx = 0, 'ALTER TABLE symptom_catalog ADD UNIQUE KEY uq_symptom_name (name)', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. Seed vocabulary (insert only terms not already present).
INSERT INTO symptom_catalog (name, is_red_flag, is_active)
SELECT t.name, t.rf, 1 FROM (
            SELECT 'Headache' AS name, 0 AS rf
  UNION ALL SELECT 'Dizziness', 0
  UNION ALL SELECT 'Blurred vision', 0
  UNION ALL SELECT 'Fatigue', 0
  UNION ALL SELECT 'Medication side effects', 0
  UNION ALL SELECT 'Poor adherence', 0
  UNION ALL SELECT 'Excessive thirst', 0
  UNION ALL SELECT 'Frequent urination', 0
  UNION ALL SELECT 'Chest discomfort', 0
  UNION ALL SELECT 'Palpitations', 0
  UNION ALL SELECT 'Swollen legs', 0
  UNION ALL SELECT 'Numbness/tingling feet', 0
  UNION ALL SELECT 'Foot wound', 0
  UNION ALL SELECT 'Hypoglycemia symptoms', 0
  UNION ALL SELECT 'Shortness of breath', 0
  UNION ALL SELECT 'Orthopnea', 0
  UNION ALL SELECT 'Rapid weight gain', 0
  UNION ALL SELECT 'Wheezing', 0
  UNION ALL SELECT 'Cough', 0
  UNION ALL SELECT 'Breathlessness', 0
  UNION ALL SELECT 'Speech difficulty', 0
  UNION ALL SELECT 'New confusion', 0
  UNION ALL SELECT 'Routine follow-up', 0
  UNION ALL SELECT 'Medication refill', 0
  UNION ALL SELECT 'Lab result review', 0
  UNION ALL SELECT 'Weakness on one side', 1
  UNION ALL SELECT 'Chest pain', 1
  UNION ALL SELECT 'Severe shortness of breath', 1
  UNION ALL SELECT 'Confusion / altered consciousness', 1
  UNION ALL SELECT 'Severe headache with very high BP', 1
  UNION ALL SELECT 'Repeated vomiting', 1
  UNION ALL SELECT 'Severe hypoglycemia signs', 1
  UNION ALL SELECT 'Foot wound with infection signs', 1
) t
LEFT JOIN symptom_catalog sc ON sc.name = t.name
WHERE sc.id IS NULL;

-- 3. Backfill existing free-text complaints to their catalog entry.
UPDATE encounter_symptoms es
  JOIN symptom_catalog sc ON sc.name = es.other_text
SET es.symptom_id = sc.id, es.other_text = NULL
WHERE es.symptom_id IS NULL AND es.other_text IS NOT NULL;
