<?php
require_once __DIR__ . '/ModuleSchemaHealer.php';

/**
 * ModuleAutoInstall (24 Nov 2026) - installs a module's own tables the first time a screen needs them.
 *
 * A centre that never opened Settings -> Database Migrations had no mh_ / care_ tables, so the Mental
 * Health records showed "The mental health tables are not installed on this database" and stayed locked.
 * An API that hits "table doesn't exist" calls ensure() and retries once. ensure() uses the same repair
 * as the Settings page (ModuleSchemaHealer::heal: the module's own migrations, backup first, prefix
 * guard, CREATE / ADD only, never a row changed), so nothing new is invented here.
 * Throttled: at most one attempt per module per 60 s, so a broken database is not hammered.
 */
class ModuleAutoInstall
{
    public static function isMissingTable(Throwable $e): bool
    {
        $m = $e->getMessage();
        return stripos($m, "doesn't exist") !== false || stripos($m, 'Base table or view not found') !== false
            || (property_exists($e, 'errorInfo') && is_array($e->errorInfo ?? null) && (int) ($e->errorInfo[1] ?? 0) === 1146);
    }

    /** Runs heal() for each module in order. Returns true when every module healed without error. */
    public static function ensure(PDO $db, array $modules, string $by = 'auto-install'): bool
    {
        $ok = true;
        foreach ($modules as $module) {
            $stamp = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_autoinstall_' . preg_replace('/\W/', '', $module) . '_' . md5(__DIR__) . '.stamp';
            if (is_file($stamp) && time() - (int) @filemtime($stamp) < 60) { $ok = false; continue; }
            @touch($stamp);
            try {
                $r = (new ModuleSchemaHealer($db))->heal($module, $by);
                foreach ($r['log'] ?? [] as $l) error_log("[auto-install $module] $l");
                if (!empty($r['errors'])) { $ok = false; foreach ($r['errors'] as $er) error_log("[auto-install $module] ERROR $er"); }
                else @unlink($stamp);   // success: allow a later repair immediately if ever needed
            } catch (Throwable $e) {
                $ok = false; error_log("[auto-install $module] " . $e->getMessage());
            }
        }
        return $ok;
    }
}
