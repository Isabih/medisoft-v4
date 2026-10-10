<?php
// Migration 010 — Phase 1: WHO Labour Care Guide columns on `surveillance` (28 Sep 2026),
// see claude/maternity-gap-plan.md §C "LCG (per observation)" and decision E.1.
// One observation = one row = one modal. 16 columns, all NULL by default, so existing
// rows and the legacy save-surveillance.php keep working until promotion.
//   labour_stage          1 first stage · 2 second stage
//   companion / pain_relief / oral_fluid   Y | N
//   posture               SP supine · MO mobile
//   fhr_deceleration      N none · E early · L late · V variable
//   fetal_position        OA · OP · OT
//   caput                 0 · + · ++ · +++            (moulding stays numeric 0–3)
//   respirations          breaths / min
//   urine_protein_acetone '-' · 'P+' · 'A+' · 'P+A+'
//   urine_volume_ml_hr    free text (ml/h)
//   oxytocin              free text (U/L, drops/min)
//   medicine, iv_fluids   free text
//   assessment, plan      text (WHO rows 26–27; progress_note stays for SOAP notes)
return [
    'name'   => 'lcg_surveillance_columns',
    'tables' => ['surveillance'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['labour_stage', 'companion', 'pain_relief', 'oral_fluid', 'posture', 'fhr_deceleration', 'fetal_position', 'caput',
                  'respirations', 'urine_protein_acetone', 'urine_volume_ml_hr', 'oxytocin', 'medicine', 'iv_fluids', 'assessment', 'plan'] as $c) {
            if (!$m->columnExists('surveillance', $c)) return false;
        }
        return true;
    },
    'up' => function (PDO $db, MigrationModel $m) {
        $add = [
            'labour_stage'          => 'TINYINT NULL AFTER done_on',
            'companion'             => 'VARCHAR(2) NULL AFTER labour_stage',
            'pain_relief'           => 'VARCHAR(2) NULL AFTER companion',
            'oral_fluid'            => 'VARCHAR(2) NULL AFTER pain_relief',
            'posture'               => 'VARCHAR(2) NULL AFTER oral_fluid',
            'fhr_deceleration'      => 'VARCHAR(2) NULL AFTER fhr',
            'fetal_position'        => 'VARCHAR(2) NULL AFTER fhr_deceleration',
            'caput'                 => 'VARCHAR(3) NULL AFTER molding',
            'respirations'          => 'VARCHAR(20) NULL AFTER heart_rate',
            'urine_protein_acetone' => 'VARCHAR(10) NULL AFTER respirations',
            'urine_volume_ml_hr'    => 'VARCHAR(20) NULL AFTER urine_protein_acetone',
            'oxytocin'              => 'VARCHAR(60) NULL AFTER duration_min',
            'medicine'              => 'VARCHAR(255) NULL AFTER oxytocin',
            'iv_fluids'             => 'VARCHAR(255) NULL AFTER medicine',
            'assessment'            => 'TEXT NULL AFTER observation',
            'plan'                  => 'TEXT NULL AFTER assessment',
        ];
        foreach ($add as $c => $def) {
            if (!$m->columnExists('surveillance', $c)) $m->exec("ALTER TABLE surveillance ADD COLUMN `$c` $def");
        }
        if (!$m->indexExists('surveillance', 'idx_surveillance_patient_done')) {
            $m->exec("ALTER TABLE surveillance ADD INDEX idx_surveillance_patient_done (patient_id, done_on)");
        }
    },
];
