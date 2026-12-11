-- Per-user privileges (modules a user may open, actions a user may do): Settings -> User privileges, config/user_privileges.php.
-- A user with no row here keeps the access of their role (nothing changes until an administrator saves their privileges).
-- New tables only, nothing existing is altered. Safe to run more than once.

CREATE TABLE IF NOT EXISTS user_privileges (
  user_id    INT NOT NULL,
  priv_key   VARCHAR(64) NOT NULL,
  allowed    TINYINT(1) NOT NULL DEFAULT 0,
  granted_by INT NULL,
  granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, priv_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- who changed whose privileges, and what (shown on the Settings page)
CREATE TABLE IF NOT EXISTS user_privilege_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT NOT NULL,
  changed_by INT NULL,
  changed_by_name VARCHAR(150) NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  summary    TEXT NULL,
  PRIMARY KEY (id),
  KEY idx_user_privilege_log_user (user_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
