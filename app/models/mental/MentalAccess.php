<?php
/**
 * Who may write Mental Health programme data. Reading needs a login only (api_auth_guard).
 *
 * Roles are host users.post values ($_SESSION['post']). The list is the clinical roles that
 * already open the adult consultation (nurse, midwife, doctor) plus the admin roles the code
 * base already treats as admin (admin, titulaire).
 */
final class MentalAccess
{
    const WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'admin', 'titulaire'];
    const MIGRATE_ROLES = ['admin', 'titulaire'];

    public static function role(): string
    {
        return strtolower(trim((string) ($_SESSION['post'] ?? '')));
    }

    public static function canWrite(?string $role = null): bool
    {
        return in_array($role ?? self::role(), self::WRITE_ROLES, true);
    }

    public static function canMigrate(?string $role = null, ?string $remote = null): bool
    {
        $remote = $remote ?? ($_SERVER['REMOTE_ADDR'] ?? '');
        return in_array($remote, ['127.0.0.1', '::1'], true) || in_array($role ?? self::role(), self::MIGRATE_ROLES, true);
    }
}
