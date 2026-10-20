<?php
/* =============================================================================
   Migration 002 - eye_visit: completion and the Medisoft visit code
   -----------------------------------------------------------------------------
   The consultation screen saves every answer as it is given (status 'draft') and the nurse completes the
   record at the end (status 'completed', who and when). A completed record is read-only until it is
   reopened. visit_code keeps the host's clientts.visits value of the queue entry, as the FP consultation
   keeps fp_consultations.visit_code.

   Additive and repeatable: each column is added only when absent. Existing rows become 'draft'.
   ============================================================================= */

return [
    'name' => 'eye_visit: status, completed_at, completed_by, visit_code',

    'verify' => function (PDO $dbh): bool {
        foreach (['status', 'completed_at', 'completed_by', 'visit_code'] as $c) {
            if (!eye_mig_column_exists($dbh, 'eye_visit', $c)) return false;
        }
        return true;
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (!eye_mig_table_exists($dbh, 'eye_visit')) throw new RuntimeException('eye_visit does not exist - migration 001 has not run.');
        $cols = [
            'status'       => "`status` VARCHAR(12) NOT NULL DEFAULT 'draft'",
            'completed_at' => "`completed_at` DATETIME NULL",
            'completed_by' => "`completed_by` INT NULL",
            'visit_code'   => "`visit_code` VARCHAR(40) NULL",
        ];
        foreach ($cols as $name => $def) {
            if (eye_mig_column_exists($dbh, 'eye_visit', $name)) { $say("eye_visit.$name already exists."); continue; }
            eye_mig_exec($dbh, "ALTER TABLE `eye_visit` ADD COLUMN $def");
            $say("eye_visit.$name added.");
        }
        $has = $dbh->query("SELECT COUNT(*) FROM information_schema.table_constraints
                            WHERE table_schema = DATABASE() AND table_name = 'eye_visit' AND constraint_name = 'ck_eye_visit_status'")->fetchColumn();
        if (!(int)$has) {
            eye_mig_exec($dbh, "ALTER TABLE `eye_visit` ADD CONSTRAINT `ck_eye_visit_status` CHECK (`status` IN ('draft', 'completed'))");
            eye_mig_exec($dbh, "ALTER TABLE `eye_visit` ADD KEY `idx_eye_visit_status` (`status`)");
            $say('status check and index added.');
        }
    },
];
