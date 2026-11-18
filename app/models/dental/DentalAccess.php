<?php
/**
 * Who may WRITE dental / shared-history clinical data. Reading needs a login only (api_auth_guard).
 *
 * Roles are host users.post values ($_SESSION['post'], set by authentificating.php). The list is the
 * clinical roles that already open consultation pages (applicationsx.php's clinical branch:
 * nurse | pharmacist | midwife | doctor | dentist) minus pharmacist, plus the two admin roles the
 * code base already treats as admin (admin, titulaire). PENDING confirmation by Festus / the centre:
 * change it here only.
 */
final class DentalAccess
{
    const WRITE_ROLES = ['dentist', 'doctor', 'nurse', 'midwife', 'admin', 'titulaire'];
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
