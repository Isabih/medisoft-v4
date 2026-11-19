<?php
// Migration 050 — Phase 4 of the maternity gap plan (6 Oct 2026): the counselling blocks.
//
// eBuzima records, on every postpartum check of the mother and every postnatal check of
// the baby, what the midwife counselled on. Medisoft had the vitals only (47 % of each
// block). All new columns are nullable, so existing rows read as "not recorded".
//
// `postpartum` (mother)
//    vaginal_bleeding     VARCHAR(60)   normal / heavy / clots … as the midwife writes it
//    uterine_height_tone  VARCHAR(120)  e.g. "2 fingers below umbilicus, well contracted"
//    counselled on, 1 = yes (NULL = not recorded):
//    care_hygiene, nutrition, rest_help, ppfp, safer_sex, lochia_involution, danger_signs
//
// `postnatal` (newborn)
//    breastfeeding        VARCHAR(120)  how feeding is going
//    counselled on, 1 = yes:
//    exclusive_breastfeeding, hand_washing, cord_care, thermal_care, supine_sleeping,
//    body_massage, danger_signs
//
// Column names mirror eBuzima's so an HIE mapping is 1:1.
return [
    'name'   => 'postpartum_postnatal_counselling',
    'tables' => ['postpartum', 'postnatal'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['vaginal_bleeding', 'uterine_height_tone', 'care_hygiene', 'nutrition', 'rest_help', 'ppfp', 'safer_sex', 'lochia_involution', 'danger_signs'] as $c) {
            if (!$m->columnExists('postpartum', $c)) return false;
        }
        foreach (['breastfeeding', 'exclusive_breastfeeding', 'hand_washing', 'cord_care', 'thermal_care', 'supine_sleeping', 'body_massage', 'danger_signs'] as $c) {
            if (!$m->columnExists('postnatal', $c)) return false;
        }
        return true;
    },
    'up' => function (PDO $db, MigrationModel $m) {
        $pp = [
            'vaginal_bleeding'    => 'VARCHAR(60) NULL',
            'uterine_height_tone' => 'VARCHAR(120) NULL',
            'care_hygiene'        => 'TINYINT NULL',
            'nutrition'           => 'TINYINT NULL',
            'rest_help'           => 'TINYINT NULL',
            'ppfp'                => 'TINYINT NULL',
            'safer_sex'           => 'TINYINT NULL',
            'lochia_involution'   => 'TINYINT NULL',
            'danger_signs'        => 'TINYINT NULL',
        ];
        foreach ($pp as $c => $def) {
            if (!$m->columnExists('postpartum', $c)) $m->exec("ALTER TABLE postpartum ADD COLUMN `$c` $def");
        }
        $pn = [
            'breastfeeding'           => 'VARCHAR(120) NULL',
            'exclusive_breastfeeding' => 'TINYINT NULL',
            'hand_washing'            => 'TINYINT NULL',
            'cord_care'               => 'TINYINT NULL',
            'thermal_care'            => 'TINYINT NULL',
            'supine_sleeping'         => 'TINYINT NULL',
            'body_massage'            => 'TINYINT NULL',
            'danger_signs'            => 'TINYINT NULL',
        ];
        foreach ($pn as $c => $def) {
            if (!$m->columnExists('postnatal', $c)) $m->exec("ALTER TABLE postnatal ADD COLUMN `$c` $def");
        }
    },
];
