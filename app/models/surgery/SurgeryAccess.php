<?php
/**
 * Who may write the surgical record (PLANS/12-surgery decision S5). Reading needs a login only (api_auth_guard).
 *
 * Roles are host users.post values ($_SESSION['post']). Same list as Mental Health: the clinical roles that
 * open the adult consultation (nurse, midwife, doctor) plus the admin roles (admin, titulaire).
 * The UI mirrors this from the can_write flag of procedure.php; the server is what enforces it.
 */
final class SurgeryAccess
{
    const WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'admin', 'titulaire'];
    const MIGRATE_ROLES = ['admin', 'titulaire'];

    public static function role(): string
    {
        return strtolower(trim((string) ($_SESSION['post'] ?? '')));
    }

    public static function canWrite(?string $role = null): bool
    {
        return in_array(strtolower(trim($role ?? self::role())), self::WRITE_ROLES, true);
    }

    public static function canMigrate(?string $role = null, ?string $remote = null): bool
    {
        $remote = $remote ?? ($_SERVER['REMOTE_ADDR'] ?? '');
        return in_array($remote, ['127.0.0.1', '::1'], true) || in_array(strtolower(trim($role ?? self::role())), self::MIGRATE_ROLES, true);
    }
}
