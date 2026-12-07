<?php
/**
 * settings/sections/schema-autoheal-run.php — every table and column of a module, checked and repaired on its own
 * deployment page (23 Nov 2026).
 *
 * Usage, right after medisoft_require_admin() so the repair is done BEFORE the page reads the database:
 *     $hz_schema_modules = ['nutrition'];                       // ids of ModuleSchemaHealer::modules()
 *     require __DIR__ . '/sections/schema-autoheal-run.php';
 * and where the card should appear:
 *     <?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>
 *
 * For each module (and first its prerequisites, e.g. Care before Inpatient) it runs ModuleSchemaHealer: check, and
 * when even one table or column is missing, repair (pending migrations through the module's runner, then missing
 * tables / columns from its migration files; CREATE and ADD only, backup first), then check again. Every repair is
 * written to the attempt history of Settings → Database Migrations (action "auto"). It never prints anything and never
 * stops the page: a problem is shown on the card.
 */
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../app/models/care/ModuleSchemaHealer.php';
require_once __DIR__ . '/../../app/models/care/MigrationAudit.php';

$hz_sh_results = [];
$hz_sh_error = null;
try {
    $hz_sh_pdo = (new Database())->connect();
    $hz_sh_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $hz_sh = new ModuleSchemaHealer($hz_sh_pdo);
    $hz_sh_audit = new MigrationAudit($hz_sh_pdo);
    $hz_sh_by = trim((string) ($_SESSION['name'] ?? '')) ?: ('admin #' . (int) ($_SESSION['user_id'] ?? 0));
    foreach ((array) ($hz_schema_modules ?? []) as $hz_sh_mod) {
        $hz_sh_chain = array_merge(ModuleMigrationModel::MODULES[$hz_sh_mod]['requires'] ?? [], [$hz_sh_mod]);
        foreach ($hz_sh_chain as $hz_sh_m) {
            if (isset($hz_sh_results[$hz_sh_m])) continue;
            $hz_sh_c = $hz_sh->check($hz_sh_m);
            $hz_sh_h = null;
            if (!$hz_sh_c['ok']) {
                $hz_sh_wait = array_values(array_filter(ModuleMigrationModel::MODULES[$hz_sh_m]['requires'] ?? [], fn($r) => empty($hz_sh_results[$r]['after']['ok'])));
                if ($hz_sh_wait) {
                    $hz_sh_h = ['log' => [], 'errors' => ['waiting for ' . implode(', ', array_map([ModuleSchemaHealer::class, 'label'], $hz_sh_wait)) . ' to be complete first']];
                } else {
                    $hz_sh_t0 = date('Y-m-d H:i:s');
                    try { $hz_sh_h = $hz_sh->heal($hz_sh_m, $hz_sh_by); }
                    catch (Throwable $e) { $hz_sh_h = ['log' => [], 'errors' => [MigrationAudit::redact($e->getMessage())]]; }
                    if ($hz_sh_h['log'] || $hz_sh_h['errors']) {
                        try { $hz_sh_audit->record($hz_sh_m, 'auto', $hz_sh_h['errors'] ? 'failed' : 'success', $hz_sh_by, [], implode("\n", array_merge($hz_sh_h['log'], $hz_sh_h['errors'])), $hz_sh_t0); }
                        catch (Throwable $e) { error_log('[schema auto-heal] ' . $e->getMessage()); }
                    }
                    $hz_sh_c = $hz_sh->check($hz_sh_m);
                }
            }
            $hz_sh_results[$hz_sh_m] = ['after' => $hz_sh_c, 'heal' => $hz_sh_h];
        }
    }
} catch (Throwable $e) {
    $hz_sh_error = MigrationAudit::redact($e->getMessage());
}
