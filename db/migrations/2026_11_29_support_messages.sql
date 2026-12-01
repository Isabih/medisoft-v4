-- Online support chat (29 Nov 2026): every message a user sends from the "Online support" panel (Reception sidebar)
-- is kept here, then e-mailed to the support address (SUPPORT_MAIL_TO in .env, default medisoftmercy@gmail.com).
-- A message the computer could not send yet (no internet, mail settings not filled in) stays 'pending' and is sent
-- again automatically the next time the panel is opened or a message is sent.
-- Idempotent: CREATE TABLE IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS support_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL DEFAULT '',
    fullname VARCHAR(150) NOT NULL DEFAULT '',
    facility VARCHAR(150) NOT NULL DEFAULT '',
    page VARCHAR(255) NOT NULL DEFAULT '',
    message TEXT NOT NULL,
    email_to VARCHAR(150) NOT NULL DEFAULT '',
    status VARCHAR(10) NOT NULL DEFAULT 'pending',
    attempts INT NOT NULL DEFAULT 0,
    last_error VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL,
    sent_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_support_user (username, created_at),
    KEY idx_support_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
