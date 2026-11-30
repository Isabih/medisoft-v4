-- =============================================================================
-- FP billing bridge - method -> Medisoft medical acts
-- -----------------------------------------------------------------------------
-- Two fp_ tables. Nothing here alters a host table. The host `acts` table
-- (Tarification > ACTS MEDICAL) and the host `orders` table (the invoice
-- lines every Medisoft service bills through) stay exactly as they are.
--
--   fp_method_acts  the suggestion rules: which act(s) a chosen method, a
--                   previous method or a consultation type should propose.
--                   act_id references host acts.act_id (no FK - host table).
--   fp_billed_acts  audit trail of every order line the FP module wrote to
--                   `orders`, so a consultation can be linked to its bill and
--                   a line is never posted twice for the same visit.
--
-- Loaded by db/install.php (fresh install) and db/install-billing.php
-- (adds the bridge to an existing FP install). Both are idempotent here.
-- =============================================================================

CREATE TABLE IF NOT EXISTS fp_method_acts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role         ENUM('chosen','previous','type') NOT NULL DEFAULT 'chosen',
  item_kind    ENUM('act','consumable','med') NOT NULL DEFAULT 'act',   -- what act_id points at (acts / consommables / products)
                 -- chosen   : matches the method the client chose today
                 -- previous : matches the method the client is CURRENTLY on
                 --            (fp_enrollments.current_method) - removals on
                 --            switch / removal visits
                 -- type     : matches the consultation type alone
  matrix_key   VARCHAR(10)  NULL,   -- eligibility-matrix key: pc, pp, inj, imp, cu, lng, mao, mama, col, bar, ccv
  method_key   VARCHAR(20)  NULL,   -- canonical fp_methods key: pill, inject, implant, iud, condom, natural, perm
  consult_type VARCHAR(40)  NULL,   -- reference.php consultationTypes value; NULL = any type
  act_id       INT UNSIGNED NOT NULL,   -- host acts.act_id, or consommables.id when item_kind='consumable'
  default_qty  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  auto_select  TINYINT(1)   NOT NULL DEFAULT 1,   -- 1 = pre-ticked, 0 = offered unticked
  sort_order   TINYINT UNSIGNED NOT NULL DEFAULT 10,
  active       TINYINT(1)   NOT NULL DEFAULT 1,
  note         VARCHAR(160) NULL,
  INDEX fp_idx_ma_lookup (role, matrix_key, method_key, consult_type, active),
  INDEX fp_idx_ma_act (act_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fp_billed_acts (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id      INT UNSIGNED NOT NULL,          -- host patients.patient_id
  consultation_id INT UNSIGNED NULL,              -- fp_consultations.id once the consultation is saved
  order_id        INT UNSIGNED NOT NULL,          -- host orders.order_id
  item_kind       ENUM('act','consumable','med') NOT NULL DEFAULT 'act',
  act_id          INT UNSIGNED NOT NULL,          -- host acts.act_id, or consommables.id
  act_label       VARCHAR(160) NOT NULL,          -- acts.act at the time of billing
  quantity        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  unit_price      DECIMAL(10,2) NOT NULL DEFAULT 0,
  price_column    CHAR(2) NOT NULL,               -- ta/tb/tc/td/te actually used
  insurance_id    INT UNSIGNED NULL,              -- host insurances.id at billing time
  bill_date       DATE NOT NULL,                  -- orders.date (the visit date)
  source          ENUM('suggested','manual') NOT NULL DEFAULT 'suggested',
  outcome         ENUM('created','updated','restored') NOT NULL DEFAULT 'created',
  billed_by       INT NULL,                       -- Medisoft users.id from the session
  billed_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX fp_idx_ba_patient_date (patient_id, bill_date),
  INDEX fp_idx_ba_consult (consultation_id),
  INDEX fp_idx_ba_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Seed rules. Acts are resolved BY NAME against the host acts table at install
-- time, so the same seed works on any facility's tarification. A rule whose
-- act does not exist in `acts` is simply not inserted (the installer reports
-- it). Re-running is safe: a rule is only added when no identical rule exists.
-- Only acts that already exist in the tarification are mapped (decision
-- 2026-09-02): injectables, pills, condoms, natural and permanent methods have
-- no act today, so they suggest nothing until Tarification gets one.
-- -----------------------------------------------------------------------------

-- Implant: insertion on initiation / switch, removal on removal visits
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','imp','implant','New initiation', a.act_id, 1, 10, 'implant insertion'
FROM acts a WHERE a.act = 'Insertion of subdermal contraceptive implant'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='imp' AND m.consult_type='New initiation' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','imp','implant','Method switch', a.act_id, 1, 10, 'implant insertion'
FROM acts a WHERE a.act = 'Insertion of subdermal contraceptive implant'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='imp' AND m.consult_type='Method switch' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','imp','implant','Removal', a.act_id, 1, 10, 'implant removal'
FROM acts a WHERE a.act = 'Removal of subdermal contraceptive implant'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='imp' AND m.consult_type='Removal' AND m.act_id=a.act_id);

-- Copper IUD
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','cu','iud','New initiation', a.act_id, 1, 10, 'IUD insertion'
FROM acts a WHERE a.act = 'Insertion of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='cu' AND m.consult_type='New initiation' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','cu','iud','Method switch', a.act_id, 1, 10, 'IUD insertion'
FROM acts a WHERE a.act = 'Insertion of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='cu' AND m.consult_type='Method switch' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','cu','iud','Removal', a.act_id, 1, 10, 'IUD removal'
FROM acts a WHERE a.act = 'Removal of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='cu' AND m.consult_type='Removal' AND m.act_id=a.act_id);

-- Hormonal IUD (LNG) - same acts
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','lng','iud','New initiation', a.act_id, 1, 10, 'IUD insertion'
FROM acts a WHERE a.act = 'Insertion of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='lng' AND m.consult_type='New initiation' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','lng','iud','Method switch', a.act_id, 1, 10, 'IUD insertion'
FROM acts a WHERE a.act = 'Insertion of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='lng' AND m.consult_type='Method switch' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'chosen','lng','iud','Removal', a.act_id, 1, 10, 'IUD removal'
FROM acts a WHERE a.act = 'Removal of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='chosen' AND m.matrix_key='lng' AND m.consult_type='Removal' AND m.act_id=a.act_id);

-- Switching away from / removing the method the client is currently on
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'previous',NULL,'implant','Method switch', a.act_id, 1, 5, 'remove current implant before the new method'
FROM acts a WHERE a.act = 'Removal of subdermal contraceptive implant'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='previous' AND m.method_key='implant' AND m.consult_type='Method switch' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'previous',NULL,'implant','Removal', a.act_id, 1, 5, 'remove current implant'
FROM acts a WHERE a.act = 'Removal of subdermal contraceptive implant'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='previous' AND m.method_key='implant' AND m.consult_type='Removal' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'previous',NULL,'iud','Method switch', a.act_id, 1, 5, 'remove current IUD before the new method'
FROM acts a WHERE a.act = 'Removal of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='previous' AND m.method_key='iud' AND m.consult_type='Method switch' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'previous',NULL,'iud','Removal', a.act_id, 1, 5, 'remove current IUD'
FROM acts a WHERE a.act = 'Removal of intrauterine contraceptive device'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='previous' AND m.method_key='iud' AND m.consult_type='Removal' AND m.act_id=a.act_id);

-- Consultation-type rules (independent of the method)
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'type',NULL,NULL,'Counseling only', a.act_id, 1, 20, 'counselling visit'
FROM acts a WHERE a.act = 'Individual counseling/therapy session'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='type' AND m.consult_type='Counseling only' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'type',NULL,NULL,'New initiation', a.act_id, 0, 30, 'optional - rule out pregnancy before starting a method'
FROM acts a WHERE a.act = 'Pregnancy test'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='type' AND m.consult_type='New initiation' AND m.act_id=a.act_id);
INSERT INTO fp_method_acts (role, matrix_key, method_key, consult_type, act_id, auto_select, sort_order, note)
SELECT 'type',NULL,NULL,'Method switch', a.act_id, 0, 30, 'optional - rule out pregnancy before starting a method'
FROM acts a WHERE a.act = 'Pregnancy test'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.role='type' AND m.consult_type='Method switch' AND m.act_id=a.act_id);

-- -----------------------------------------------------------------------------
-- v2 (2026-09-03): billable CONSUMABLES alongside acts.
-- item_kind says which host table act_id points at: 'act' -> acts.act_id,
-- 'consumable' -> consommables.id. A consumable is billed at its flat
-- consommables.unit_price (no insurance column) and, like the host's own
-- consultation screen, decrements consommables.qtty.
-- (Columns are added by the installer when missing - MySQL 8 has no
--  ADD COLUMN IF NOT EXISTS - so this file stays valid for fresh installs.)
-- -----------------------------------------------------------------------------
-- Suggested consumables. Matched by name fragment (LIKE) and the FIRST match
-- is used; a facility whose list names them differently simply gets no rule.
INSERT INTO fp_method_acts (role, item_kind, matrix_key, method_key, consult_type, act_id, default_qty, auto_select, sort_order, note)
SELECT 'chosen','consumable','imp','implant',NULL, c.id, 1, 1, 40, 'sterile gloves for implant insertion / removal'
FROM consommables c WHERE c.name_consommable LIKE '%gloves 7.5 sterile%'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.item_kind='consumable' AND m.matrix_key='imp' AND m.note LIKE 'sterile gloves%')
ORDER BY c.id LIMIT 1;
INSERT INTO fp_method_acts (role, item_kind, matrix_key, method_key, consult_type, act_id, default_qty, auto_select, sort_order, note)
SELECT 'chosen','consumable','cu','iud',NULL, c.id, 1, 1, 40, 'gynaecological gloves for IUD insertion / removal'
FROM consommables c WHERE c.name_consommable LIKE '%gynecological gloves%'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.item_kind='consumable' AND m.matrix_key='cu' AND m.note LIKE 'gynaecological%')
ORDER BY c.id LIMIT 1;
INSERT INTO fp_method_acts (role, item_kind, matrix_key, method_key, consult_type, act_id, default_qty, auto_select, sort_order, note)
SELECT 'chosen','consumable','lng','iud',NULL, c.id, 1, 1, 40, 'gynaecological gloves for IUD insertion / removal'
FROM consommables c WHERE c.name_consommable LIKE '%gynecological gloves%'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.item_kind='consumable' AND m.matrix_key='lng' AND m.note LIKE 'gynaecological%')
ORDER BY c.id LIMIT 1;
INSERT INTO fp_method_acts (role, item_kind, matrix_key, method_key, consult_type, act_id, default_qty, auto_select, sort_order, note)
SELECT 'chosen','consumable','inj','inject',NULL, c.id, 1, 1, 40, 'syringe for the injectable'
FROM consommables c WHERE c.name_consommable LIKE '%syringe 2ml /3ml with needle%'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.item_kind='consumable' AND m.matrix_key='inj' AND m.note LIKE 'syringe%')
ORDER BY c.id LIMIT 1;
INSERT INTO fp_method_acts (role, item_kind, matrix_key, method_key, consult_type, act_id, default_qty, auto_select, sort_order, note)
SELECT 'chosen','consumable','inj','inject',NULL, c.id, 1, 0, 41, 'optional - non-sterile gloves'
FROM consommables c WHERE c.name_consommable LIKE '%gloves disp non- sterile%'
  AND NOT EXISTS (SELECT 1 FROM fp_method_acts m WHERE m.item_kind='consumable' AND m.matrix_key='inj' AND m.note LIKE 'optional - non-sterile%')
ORDER BY c.id LIMIT 1;
