<?php
/**
 * 004 - Store additional contact details and HIV-positive test date.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$columns = [
    'secondary_phone' => "ALTER TABLE hiv_patients ADD COLUMN secondary_phone varchar(20) DEFAULT NULL AFTER phone",
    'relative_name' => "ALTER TABLE hiv_patients ADD COLUMN relative_name varchar(255) DEFAULT NULL AFTER secondary_phone",
    'relative_phone' => "ALTER TABLE hiv_patients ADD COLUMN relative_phone varchar(30) DEFAULT NULL AFTER relative_name",
    'hiv_positive_test_date' => "ALTER TABLE hiv_patients ADD COLUMN hiv_positive_test_date date DEFAULT NULL AFTER diagnosis_date",
];

foreach ($columns as $name => $sql) {
    $check = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND column_name = ?");
    $check->execute([$name]);
    if (!$check->fetchColumn()) {
        $pdo->exec($sql);
    }
}

