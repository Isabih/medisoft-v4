<?php
/**
 * anc 002 — two columns widened to what the ANC forms send (8 Dec 2026). Widening only: every value already stored
 * stays valid, nothing is dropped or renamed. The runner backs both tables up to db/ first.
 *
 *   anc_obstetrical_history.delivery_mode          + 'AVD'  (anc/sections/consultation.php offers C/S, SVD, N/A, AVD;
 *                                                            the column refused AVD)
 *   anc_general_info.diabetes_medication_specify   INT -> TEXT  (a free-text input: "Metformin" could not be saved)
 */
$anc002Col = function (PDO $db, string $t, string $c): string {
    $s = $db->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $s->execute([$t, $c]);
    return strtolower((string) $s->fetchColumn());
};

return [
    'name'   => 'anc_form_types',
    'tables' => ['anc_obstetrical_history', 'anc_general_info'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        strpos($anc002Col($db, 'anc_obstetrical_history', 'delivery_mode'), "'avd'") !== false
        && in_array($anc002Col($db, 'anc_general_info', 'diabetes_medication_specify'), ['text', 'mediumtext', 'longtext'], true),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("ALTER TABLE `anc_obstetrical_history` MODIFY COLUMN `delivery_mode` ENUM('C/S','SVD','N/A','AVD') NOT NULL");
        $m->exec("ALTER TABLE `anc_general_info` MODIFY COLUMN `diabetes_medication_specify` TEXT NULL");
    },
    // no down(): narrowing again could reject rows saved since
];
