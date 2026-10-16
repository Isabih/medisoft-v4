<?php
/**
 * Who may WRITE nutrition data. Reading needs a login only (api_auth_guard), as in the other modules.
 * Roles are host users.post values ($_SESSION['post']). Same clinical list as the dental module
 * (app/models/dental/DentalAccess.php) without 'dentist'. PENDING confirmation by Festus / the centre
 * (nutritionists may have their own post value): change it here only.
 */
final class NutritionAccess
{
    const WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'nutritionist', 'admin', 'titulaire'];
    const ADMIN_ROLES = ['admin', 'titulaire'];

    public static function role(): string
    {
        return strtolower(trim((string) ($_SESSION['post'] ?? '')));
    }

    public static function canWrite(?string $role = null): bool
    {
        return in_array($role ?? self::role(), self::WRITE_ROLES, true);
    }

    /** Migrations and service registration: localhost or an admin session. */
    public static function canAdmin(?string $role = null, ?string $remote = null): bool
    {
        $remote = $remote ?? ($_SERVER['REMOTE_ADDR'] ?? '');
        return in_array($remote, ['127.0.0.1', '::1'], true) || in_array($role ?? self::role(), self::ADMIN_ROLES, true);
    }
}
