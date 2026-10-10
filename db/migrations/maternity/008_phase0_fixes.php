<?php
// Migration 008 — Phase 0 fixes (28 Sep 2026), see claude/maternity-gap-plan.md §B:
//  maternity: + provider_other, + uterotonics_others (Delivery fields that never saved),
//             + fp_method_received (Newborn tab's "method received" no longer shares
//             which_method with Hospitalization's "method before"),
//             sympoms_presant -> symptoms_present (the form's name),
//             pph_management_given / hyper_management_given INT -> VARCHAR(255)
//             (multi-select stored as a comma list of codes; existing ints survive as text);
//  gynecology: + created_at so vaginal exams can be placed on the hour grid.
return [
    'name'   => 'phase0_fixes_delivery_fields_fp_method_gyne_timestamp',
    'tables' => ['maternity', 'gynecology'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['provider_other', 'uterotonics_others', 'fp_method_received', 'symptoms_present'] as $c) if (!$m->columnExists('maternity', $c)) return false;
        if ($m->columnExists('maternity', 'sympoms_presant')) return false;
        foreach (['pph_management_given', 'hyper_management_given'] as $c) if (stripos((string) $m->columnType('maternity', $c), 'varchar') === false) return false;
        return $m->columnExists('gynecology', 'created_at');
    },
    'up' => function (PDO $db, MigrationModel $m) {
        if (!$m->columnExists('maternity', 'provider_other'))     $m->exec("ALTER TABLE maternity ADD COLUMN provider_other VARCHAR(155) NULL AFTER qualification_provider");
        if (!$m->columnExists('maternity', 'uterotonics_others')) $m->exec("ALTER TABLE maternity ADD COLUMN uterotonics_others VARCHAR(155) NULL AFTER uterotonic_3stage");
        if (!$m->columnExists('maternity', 'fp_method_received')) $m->exec("ALTER TABLE maternity ADD COLUMN fp_method_received INT NULL AFTER family_planning_method");
        if ($m->columnExists('maternity', 'sympoms_presant') && !$m->columnExists('maternity', 'symptoms_present'))
            $m->exec("ALTER TABLE maternity RENAME COLUMN sympoms_presant TO symptoms_present");
        elseif (!$m->columnExists('maternity', 'symptoms_present'))
            $m->exec("ALTER TABLE maternity ADD COLUMN symptoms_present INT NULL AFTER proteinuria");
        foreach (['pph_management_given', 'hyper_management_given'] as $c) {
            if (!$m->columnExists('maternity', $c)) $m->exec("ALTER TABLE maternity ADD COLUMN `$c` VARCHAR(255) NULL");
            elseif (stripos((string) $m->columnType('maternity', $c), 'varchar') === false) $m->exec("ALTER TABLE maternity MODIFY `$c` VARCHAR(255) NULL");
        }
        if (!$m->columnExists('gynecology', 'created_at')) $m->exec("ALTER TABLE gynecology ADD COLUMN created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
    },
];
