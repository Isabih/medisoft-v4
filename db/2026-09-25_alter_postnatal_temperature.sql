-- Newborn postnatal checks: `postnatal.temperature` is an integer column, so 36.9 is
-- stored as 37 (seen live 25 Sep 2026). One decimal is needed for a temperature.
-- Run on zaza_445 after a backup.
ALTER TABLE postnatal MODIFY temperature DECIMAL(4,1) NULL;
