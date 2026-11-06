<?php
/**
 * Who may WRITE ASRH registers (PLANS/10-asrh). Reading needs a login only (api_auth_guard).
 * Roles are host users.post values ($_SESSION['post']). Same clinical list as Nutrition / Dental, plus
 * 'counsellor'. PENDING confirmation by Festus / the centre: change it here only.
 */
final class AsrhAccess
{
    const WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'counsellor', 'admin', 'titulaire'];
    const ADMIN_ROLES = ['admin', 'titulaire'];

    public static function role(): string
    {
        return strtolower(trim((string) ($_SESSION['post'] ?? '')));
    }

    public static function canWrite(?string $role = null): bool
    {
        return in_array($role ?? self::role(), self::WRITE_ROLES, true);
    }

    /** Installing the tables: localhost or an admin session. */
    public static function canAdmin(?string $role = null, ?string $remote = null): bool
    {
        $remote = $remote ?? ($_SERVER['REMOTE_ADDR'] ?? '');
        return in_array($remote, ['127.0.0.1', '::1'], true) || in_array($role ?? self::role(), self::ADMIN_ROLES, true);
    }
}
