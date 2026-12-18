-- 18 Dec 2026: Physiotherapy settings (care/physio.php?tab=settings, app/api/physio/settings.php).
-- One row per setting; the values below are the defaults and are only inserted when the row is missing. Idempotent.
CREATE TABLE IF NOT EXISTS `phy_settings` (
  `skey`       VARCHAR(40) NOT NULL,
  `svalue`     TEXT NULL,
  `updated_by` INT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `phy_settings` (`skey`, `svalue`) VALUES
  ('modalities', '[{"code":1,"label":"Exercise therapy","active":1},{"code":2,"label":"Manual therapy","active":1},{"code":3,"label":"Electrotherapy","active":1},{"code":4,"label":"Heat / cold therapy","active":1},{"code":5,"label":"Gait training","active":1},{"code":6,"label":"Education / home programme","active":1}]'),
  ('default_sessions', '10'),
  ('default_frequency', '3'),
  ('missed_days', '3'),
  ('working_days', '[1,2,3,4,5]');
