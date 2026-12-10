-- Copy of every diagnostic deleted FOREVER from Update Nurses (fiche/update_nurses.php, 10 Dec 2026).
-- Only a diagnostic that was already deleted (diag_client.deleted <> 0) can be purged, by an administrator; the whole row
-- is copied here first, with who purged it and when, then removed from diag_client. New table only. Safe to run again.

CREATE TABLE IF NOT EXISTS diag_client_purged (
  purge_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id               INT NOT NULL,                -- diag_client.id it had
  client_id        INT NULL,
  diag_id          INT NULL,
  diag_id_sec      INT NULL,
  `date`           DATE NULL,
  ref              VARCHAR(100) NULL,
  reference_reason TEXT NULL,
  `user`           VARCHAR(200) NULL,
  service          INT NULL,
  rhie_status      INT NULL,
  `time`           DATETIME NULL,
  deleted          INT NULL,
  deleted_at       TIMESTAMP NULL DEFAULT NULL,
  purged_by        INT NULL,
  purged_by_name   VARCHAR(150) NULL,
  purged_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (purge_id),
  KEY idx_diag_client_purged_client (client_id, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
