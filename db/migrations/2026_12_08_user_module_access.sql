-- Per-user clinical module access. Existing accounts keep their current unrestricted access.
SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'access_scope');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN access_scope VARCHAR(12) NOT NULL DEFAULT ''all''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

CREATE TABLE IF NOT EXISTS user_module_access (
  user_id INT NOT NULL,
  module_key VARCHAR(64) NOT NULL,
  granted_by INT NULL,
  granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, module_key),
  KEY idx_user_module_access_module (module_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
