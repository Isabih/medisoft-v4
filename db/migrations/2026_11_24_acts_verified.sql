-- Medical acts price update (24 Nov 2026): acts.verified, the same "price changed, not verified yet" flag products and
-- consommables already have. tarif-actsx.php sets it to 0 on every price change; without the column every act price
-- update failed with "Unknown column 'verified'" (pricingx.php: "Not saved — the server refused the change").
-- Idempotent: nothing happens when the column is already there.
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'acts' AND column_name = 'verified');
SET @s = IF(@c = 0, 'ALTER TABLE acts ADD COLUMN verified INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
