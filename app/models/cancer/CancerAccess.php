<?php
/** Who may write cancer screening records. Reading needs login only. */
final class CancerAccess
{
    public const WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'admin', 'titulaire'];
    public const MIGRATE_ROLES = ['admin', 'titulaire'];

    public static function canWrite(?string $role = null): bool
    {
        $role = strtolower(trim((string) ($role ?? ($_SESSION['post'] ?? ''))));

        return in_array($role, self::WRITE_ROLES, true);
    }

    public static function canMigrate(?string $role = null, ?string $remote = null): bool
    {
        $role = strtolower(trim((string) ($role ?? ($_SESSION['post'] ?? ''))));
        $remote = $remote ?? ($_SERVER['REMOTE_ADDR'] ?? '');

        return in_array($remote, ['127.0.0.1', '::1'], true) || in_array($role, self::MIGRATE_ROLES, true);
    }
}
