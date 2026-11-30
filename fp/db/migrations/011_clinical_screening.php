<?php
/* =============================================================================
   Migration 011 - fp_clinical_screening
   -----------------------------------------------------------------------------
   Five sections of the consultation held thirty clinical answers with nowhere
   to go: clinical examination, focused observations, clinical risk screening,
   relevant medical history, and counseling and referral details.

   The 2026-09-10 audit (claude/fp-idless-controls-audit.md) gave them ids, so
   they now ride in the payload and land in fp_consultations.form_data - but
   ONLY when "Complete Consultation" is pressed, and only as JSON. A visit
   interrupted halfway loses the lot, nothing on screen ever shows what was
   recorded, and no report can ask "how many clients screened positive for
   hypertension" because there is no column to ask about.

   These are exactly the answers a later reviewer looks for when asking why a
   method was chosen.

   A TABLE, not more columns on fp_enrollments
   -------------------------------------------
   Same reasoning as fp_obstetric_history (migration 008): fp_enrollments is
   about the FP registration - method, status, dates - and thirty screening
   answers would swamp it. This is its own subject with its own lifetime: it
   changes slowly, independently of any enrolment, and it is meaningful for a
   woman who never enrols. One row per patient holding the latest known state;
   the per-visit snapshot stays in the completed consultation's form_data,
   which remains the archive.

   A separate table from fp_obstetric_history because it is a different
   subject on a different clock - obstetric history is the client's
   reproductive record, this is what an examination found.

   Column widths match the API's validation caps exactly, so nothing is ever
   silently shortened: pick=40, text=200, note=TEXT. Everything is NULLABLE - a
   nurse may screen for hypertension and not palpate the breast, and a
   half-filled screening is worth keeping.

   Idempotent - creates only when absent.
   ============================================================================= */

return [
    'name' => 'fp_clinical_screening - examination, risk, history and counseling per client',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_table_exists($dbh, 'fp_clinical_screening');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_table_exists($dbh, 'fp_clinical_screening')) {
            $say('fp_clinical_screening already exists - nothing to change.');
            return;
        }

        /* No foreign key to patients: the module keeps a clean separation from
           the host tables (db/selftest.php asserts it), so the link is by
           patient_id and enforced in the API, exactly as fp_enrollments and
           fp_obstetric_history do. */
        $dbh->exec(
            "CREATE TABLE fp_clinical_screening (
                id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                patient_id        INT NOT NULL,
                upid              VARCHAR(40) NULL,

                /* Clinical examination */
                general_condition TEXT NULL,

                /* Focused observations */
                obs_heart         VARCHAR(40) NULL,
                obs_abdomen       VARCHAR(40) NULL,
                obs_lungs         VARCHAR(40) NULL,
                obs_breast        VARCHAR(40) NULL,
                obs_other         TEXT NULL,

                /* Clinical risk screening - Yes / No flags */
                risk_heart        VARCHAR(40) NULL,
                risk_liver        VARCHAR(40) NULL,
                risk_cancer       VARCHAR(40) NULL,
                risk_diabetes     VARCHAR(40) NULL,
                risk_kidney       VARCHAR(40) NULL,
                risk_smoking      VARCHAR(40) NULL,
                risk_hypertension VARCHAR(40) NULL,

                /* Relevant medical history */
                mh_drug_allergies VARCHAR(200) NULL,
                mh_respiratory    VARCHAR(200) NULL,
                mh_diabetes       VARCHAR(200) NULL,
                mh_anemia         VARCHAR(200) NULL,
                mh_heart          VARCHAR(200) NULL,
                mh_genital        VARCHAR(200) NULL,
                mh_hypertension   VARCHAR(200) NULL,
                mh_medication     VARCHAR(200) NULL,
                mh_other          TEXT NULL,

                /* Counseling and referral */
                mode_arrive       VARCHAR(200) NULL,
                mode_return       VARCHAR(200) NULL,
                reasons_nomore    VARCHAR(200) NULL,
                concerns          VARCHAR(200) NULL,
                couns_knowledge   VARCHAR(200) NULL,
                informed_by       VARCHAR(200) NULL,
                couns_rumors      TEXT NULL,
                couns_referring_facility VARCHAR(200) NULL,

                updated_by        INT NULL,
                created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                /* One row per client - the save is an upsert on this key. */
                UNIQUE KEY uniq_patient (patient_id)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $say('Created fp_clinical_screening (one row per client, 30 answer columns).');
    },
];
