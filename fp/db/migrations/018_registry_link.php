<?php
/* =============================================================================
   Migration 018 - Medisoft link + insurance columns of fp_registry_clients
   -----------------------------------------------------------------------------
   A client registered from the FP module (full Medisoft registration form) is
   created in the Medisoft `patients` register in the same transaction. This
   migration adds the bookkeeping columns to fp_registry_clients:

     given_name / family_name   the name as typed in the form
     patient_id                 the Medisoft patient this registration is linked to
     linked_at / linked_by      when and by whom
     profile_complete (+ _at/_by)  kept for rows made by the earlier "placeholder"
                                version; always 1 for new registrations, and
                                nothing checks it any more
     insurance / insurance_number  insurance scheme and card number entered

   It writes NO patient rows: older registrations that never reached Medisoft
   stay unlinked until the same person is registered again (the old row is
   completed, not duplicated).

   The definitions live in api/_registry_schema.php (shared with the API, which
   also upgrades the table by itself on first use). Idempotent: only adds what
   is missing.
   ============================================================================= */

require_once __DIR__ . '/../../api/_registry_schema.php';

if (!function_exists('fp_mig018_missing')) {
function fp_mig018_missing(PDO $dbh): array
{
    if (!fp_mig_table_exists($dbh, 'fp_registry_clients')) return ['(table)'];
    $st = $dbh->prepare(
        "SELECT column_name FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = 'fp_registry_clients'");
    $st->execute();
    $have = array_map('strtolower', $st->fetchAll(PDO::FETCH_COLUMN));
    return array_values(array_diff(array_keys(fp_registry_link_columns()), $have));
}
}

return [
    'name' => 'fp_registry_clients - Medisoft link + insurance columns (patient_id, insurance, insurance_number ...)',

    'verify' => function (PDO $dbh): bool {
        return fp_mig018_missing($dbh) === [];
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (!fp_mig_table_exists($dbh, 'fp_registry_clients')) {
            foreach (fp_registry_ddl() as $sql) $dbh->exec($sql);
            $say('fp_registry_clients was missing - created with the link columns.');
            return;
        }
        $added = fp_registry_upgrade($dbh);
        $say($added ? 'Added: ' . implode(', ', $added) . '.' : 'Link columns already present - nothing to do.');
    },
];
