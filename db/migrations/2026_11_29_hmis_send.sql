-- Send to HMIS (29 Nov 2026): the "Send to HMIS" button on Manager > HMIS reports (manager/hmis.php, hmis/api/*).
--   hmis_credentials  one HMIS personal access token per Medisoft user, encrypted (AES-256-GCM); the key is NOT in the
--                     database (HMIS_TOKEN_KEY in Apache, or C:\xampp\secrets\hmis_token_key.txt)
--   hmis_facility     this health centre's organisation unit in HMIS (exactly one active row)
--   hmis_submissions  every call to HMIS (check or real send), one row per dataset
-- Only hmis_ tables, no foreign keys into host tables. Idempotent: CREATE TABLE IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS hmis_credentials (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL COMMENT 'Medisoft users.id (no FK by convention)',
    hmis_username    VARCHAR(100) NULL     COMMENT 'from GET /api/me when the token was verified',
    token_cipher     VARBINARY(512) NOT NULL,
    token_iv         VARBINARY(12)  NOT NULL,
    token_tag        VARBINARY(16)  NOT NULL,
    token_hint       CHAR(4)        NOT NULL COMMENT 'last 4 characters, for display only',
    expires_on       DATE NULL      COMMENT 'as set when the token was created in HMIS',
    org_units_json   LONGTEXT NULL  COMMENT 'JSON: org units the HMIS account can enter data for',
    status           ENUM('active','invalid','revoked') NOT NULL DEFAULT 'active',
    verified_at      DATETIME NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY hmis_idx_credentials_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hmis_facility (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    org_unit    CHAR(11)     NOT NULL COMMENT 'HMIS organisation unit id, e.g. XaZQokuZaTR',
    name        VARCHAR(150) NOT NULL,
    active      TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY hmis_idx_facility_ou (org_unit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hmis_submissions (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    batch_id        CHAR(36)     NOT NULL COMMENT 'one Check or Send click = one batch',
    user_id         INT UNSIGNED NOT NULL,
    org_unit        CHAR(11)     NOT NULL,
    period          VARCHAR(10)  NOT NULL,
    data_set        CHAR(11)     NOT NULL,
    dry_run         TINYINT(1)   NOT NULL,
    http_code       SMALLINT     NULL,
    status          VARCHAR(20)  NOT NULL COMMENT 'SUCCESS | WARNING | ERROR | AUTH | NETWORK',
    imported        INT NOT NULL DEFAULT 0,
    updated         INT NOT NULL DEFAULT 0,
    ignored         INT NOT NULL DEFAULT 0,
    deleted         INT NOT NULL DEFAULT 0,
    value_count     INT NOT NULL DEFAULT 0,
    payload_sha1    CHAR(40)     NOT NULL,
    payload_json    LONGTEXT     NOT NULL,
    conflicts_json  LONGTEXT     NULL,
    response_json   LONGTEXT     NULL,
    completed       TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'completeDataSetRegistrations sent',
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY hmis_idx_sub_period (org_unit, period, data_set),
    KEY hmis_idx_sub_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
