<?php
// Migration 080 — maternity.fp_user_type (23 Nov 2026).
//
// The Hospitalization tab (labour-guide/hospitalization-hearts.php) has a "Family planning status" select
// (1 New acceptor · 2 New user) that autosaves to `fp_user_type`, and MaternityRecordModel::FIELDS allows it,
// but no migration ever created the column: the seeded base (29 Jun 2026) does not have it either, so the
// field could not be saved and the selftest reported "maternity model fields WITHOUT a column: fp_user_type".
// Coded like its sibling `which_method` (INT, NULL = not recorded).
return [
    'name'   => 'maternity_fp_user_type',
    'tables' => ['maternity'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->columnExists('maternity', 'fp_user_type'),
    'up'     => function (PDO $db, MigrationModel $m) {
        if ($m->columnExists('maternity', 'fp_user_type')) return;
        $m->exec("ALTER TABLE maternity ADD COLUMN fp_user_type INT NULL" . ($m->columnExists('maternity', 'which_method') ? " AFTER which_method" : ""));
    },
];
