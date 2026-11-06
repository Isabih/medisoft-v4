<?php
/**
 * Append-only record of migration attempts started from Settings.
 * The per-module ledger (care_schema_migrations and the others) remains the record of
 * what was applied. This table records attempts that failed or were refused, which the
 * ledgers do not keep. It is not a clinical table and it is not created by a status check.
 */
class MigrationAudit
{
    const TABLE = 'schema_migration_audit';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function exists(): bool
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $s->execute([self::TABLE]);
        return (int) $s->fetchColumn() > 0;
    }

    /** @return list<array<string,mixed>> */
    public function recent(string $module, int $limit = 8): array
    {
        if (!$this->exists()) return [];
        $s = $this->db->prepare('SELECT id, module, action, status, versions, started_at, finished_at, applied_by, detail
            FROM `' . self::TABLE . '` WHERE module = ? ORDER BY id DESC LIMIT ' . (int) $limit);
        $s->execute([$module]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function record(string $module, string $action, string $status, string $by, array $versions, string $detail, string $startedAt): void
    {
        $this->ensure();
        $s = $this->db->prepare('INSERT INTO `' . self::TABLE . '`
            (module, action, status, versions, started_at, finished_at, applied_by, detail)
            VALUES (?,?,?,?,?,?,?,?)');
        $s->execute([
            $module, $action, $status,
            $versions ? implode(',', $versions) : null,
            $startedAt, date('Y-m-d H:i:s'), $by,
            self::redact($detail),
        ]);
    }

    public static function redact(string $text): string
    {
        $text = preg_replace('/(password|passwd|pwd)\s*[=:]\s*\S+/i', '$1=[redacted]', $text) ?? $text;
        $text = preg_replace('#\b(?:mysql|mariadb)://\S+#i', '[connection redacted]', $text) ?? $text;
        return $text;
    }

    private function ensure(): void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS `" . self::TABLE . "` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `module` VARCHAR(40) NOT NULL,
            `action` VARCHAR(20) NOT NULL,
            `status` VARCHAR(20) NOT NULL,
            `versions` VARCHAR(255) NULL,
            `started_at` DATETIME NOT NULL,
            `finished_at` DATETIME NOT NULL,
            `applied_by` VARCHAR(80) NULL,
            `detail` TEXT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_schema_migration_audit_module` (`module`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
