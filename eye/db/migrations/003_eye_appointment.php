<?php
/* =============================================================================
   Migration 003 - eye_appointment: the Eye-care appointment book
   -----------------------------------------------------------------------------
   One row per booked next visit of a client. Created from the consultation (Treatment step, "Next visit") or
   from the Appointments page. A booking is 'scheduled' until its date passes (the book rolls it to 'missed'),
   or it is marked 'attended' (automatically when the client's eye record is completed on or after the date)
   or 'cancelled'. Same status words as the Family planning appointment book.

     source_date    the visit (consultation date) the booking was made from; NULL when booked on the Appointments page
     attended_date  the visit whose completion marked it attended (so reopening that record can undo it)

   No foreign key into Medisoft's tables (patient_id is the host's patients.patient_id). Additive and repeatable.
   ============================================================================= */

return [
    'name' => 'eye_appointment (the Eye-care appointment book)',

    'verify' => function (PDO $dbh): bool {
        return eye_mig_table_exists($dbh, 'eye_appointment');
    },

    'up' => function (PDO $dbh, callable $say): void {
        eye_mig_exec($dbh,
            "CREATE TABLE IF NOT EXISTS `eye_appointment` (
               `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
               `patient_id`       INT NOT NULL,
               `appt_date`        DATE NOT NULL,
               `appt_type`        VARCHAR(40) NOT NULL DEFAULT 'Follow-up',
               `note`             VARCHAR(255) NULL,
               `status`           VARCHAR(12) NOT NULL DEFAULT 'scheduled',
               `source_date`      DATE NULL,
               `attended_date`    DATE NULL,
               `missed_marked_at` DATETIME NULL,
               `created_by`       INT NULL,
               `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
               `updated_at`       DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
               PRIMARY KEY (`id`),
               KEY `idx_eye_appt_patient` (`patient_id`, `status`),
               KEY `idx_eye_appt_date` (`appt_date`, `status`),
               CONSTRAINT `ck_eye_appt_status` CHECK (`status` IN ('scheduled', 'attended', 'missed', 'cancelled'))
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('eye_appointment ready.');
    },
];
