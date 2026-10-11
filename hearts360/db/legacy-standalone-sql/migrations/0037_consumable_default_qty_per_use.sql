-- 0037_consumable_default_qty_per_use.sql
-- Reset consumable default_qty to a sane PER-USE value (1). The Medication tab now
-- computes a smart context default (e.g. injection items = doses/day × duration of
-- the injectable in the plan) and lets the nurse edit before adding, so a fixed
-- "30" default no longer makes sense. Idempotent.

UPDATE consumable_catalog SET default_qty = 1 WHERE default_qty <> 1;
