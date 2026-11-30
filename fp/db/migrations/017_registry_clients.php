<?php
/* =============================================================================
   Migration 017 - fp_registry_clients (clients registered from the FP module)
   -----------------------------------------------------------------------------
   FP List > New Client now has a "Register new patient" link, built the way the
   NCD module registers its patients: identity, ID document, UPID and address are
   captured in the module and stored in the module's OWN table, not in the host
   `patients` register. This migration creates that table.

   The definition lives in api/_registry_schema.php so the API (which also makes
   sure the table exists) and this migration cannot drift apart.

   Idempotent - CREATE TABLE IF NOT EXISTS, and verify() reports a centre that
   already has the table so `migrate.php?action=adopt` can record it.
   ============================================================================= */

require_once __DIR__ . '/../../api/_registry_schema.php';

return [
    'name' => 'fp_registry_clients - clients registered from inside the FP module',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_table_exists($dbh, 'fp_registry_clients');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_table_exists($dbh, 'fp_registry_clients')) {
            $say('fp_registry_clients already exists - nothing to do.');
            return;
        }
        foreach (fp_registry_ddl() as $sql) $dbh->exec($sql);
        $say('Created fp_registry_clients.');
    },
];
