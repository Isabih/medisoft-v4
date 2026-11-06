<?php
/** Who may write inpatient clinical data, manage the room register, or run the schema runner. */
final class IpdAccess
{
    const WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'admin', 'titulaire'];
    const MANAGE_ROLES = ['admin', 'titulaire'];
    const MIGRATE_ROLES = ['admin', 'titulaire'];

    public static function role(): string
    {
        return strtolower(trim((string) ($_SESSION['post'] ?? '')));
    }

    public static function canWrite(?string $role = null): bool
    {
        return in_array($role ?? self::role(), self::WRITE_ROLES, true);
    }

    public static function canManage(?string $role = null): bool
    {
        return in_array($role ?? self::role(), self::MANAGE_ROLES, true);
    }

    public static function canMigrate(?string $role = null, ?string $remote = null): bool
    {
        $remote = $remote ?? ($_SERVER['REMOTE_ADDR'] ?? '');
        return in_array($remote, ['127.0.0.1', '::1'], true) || in_array($role ?? self::role(), self::MIGRATE_ROLES, true);
    }
}
