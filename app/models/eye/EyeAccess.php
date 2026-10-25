<?php
/**
 * Who may write the eye record. Reading needs a login only (api_auth_guard).
 * Posts are host users.post values. Pharmacist, reception, cashier, accountant and manager
 * are not in the write list. Pending confirmation by the centre (who does eye care).
 */
final class EyeAccess
{
    const WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'dentist', 'admin', 'titulaire'];
    const MIGRATE_ROLES = ['admin', 'titulaire'];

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
