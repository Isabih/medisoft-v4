<?php
/**
 * Keeps two service names in `services` in their current spelling, every time a page that includes this runs
 * (applications1x.php, applicationsx.php):  INTER-TRANSFER -> DOCTORS&SPECIALIST,  OPHTALMOLOGY -> EYE CARE.
 * Same rule as db/migrations/2026_11_09_services_rename_by_name.sql. Matches by name, so it works wherever the row
 * sits; it changes nothing once renamed (the UPDATEs match no row), never inserts or deletes, and never throws.
 */
function medisoft_sync_service_names($pdo = null): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        if (!($pdo instanceof PDO)) {
            require_once __DIR__ . '/../link2.php';
            $pdo = (new Database())->connect();
        }
        if (!($pdo instanceof PDO)) return;
        $pdo->exec("UPDATE services SET service = 'DOCTORS&SPECIALIST' WHERE UPPER(TRIM(service)) = 'INTER-TRANSFER'");
        $pdo->exec("UPDATE services SET service = 'EYE CARE' WHERE UPPER(TRIM(service)) IN ('OPHTALMOLOGY', 'OPHTHALMOLOGY')");
    } catch (Throwable $e) {
        error_log('[services names] ' . $e->getMessage());
    }
}
