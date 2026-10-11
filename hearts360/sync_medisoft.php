<?php
/**
 * Retired 2026-09-22. This was the stand-alone module's one-shot bulk copy of
 * Medisoft data into its own database. Inside Medisoft it is both unnecessary
 * and harmful:
 *   - clients are enrolled by the login sync (includes/auth.php sync_new_ncd_clients);
 *   - appointments are imported once by migration 002 (source_key medisoft_appt:<id>);
 *     this script used a different key and duplicated every one of them;
 *   - vitals, labs, diagnoses and medications are read live from Medisoft's views;
 *     this script assumed column names other centres' views do not have and wrote
 *     empty rows.
 * Nothing to run here. Deployment steps: db/DEPLOYMENT.md.
 */
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo "Gone. sync_medisoft.php was retired on 2026-09-22 - the module is loaded by the Medisoft login sync and db/migrate.php. See db/DEPLOYMENT.md.\n";
