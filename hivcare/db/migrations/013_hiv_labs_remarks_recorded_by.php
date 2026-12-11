<?php
/**
 * 013 - Add remarks and recorded_by columns to hiv_labs.
 *       Used by the new Lab Results tab on the Client Profile page
 *       so each result row can store a clinical remark and the name
 *       of the staff member who entered it.
 *
 * NEVER EDIT after it has run anywhere - add 014_... instead.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$check = function(string $col) use ($pdo): bool {
    $s = $pdo->prepare("SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'hiv_labs' AND column_name = ?");
    $s->execute([$col]);
    return (bool) $s->fetchColumn();
};

if (!$check('remarks')) {
    $pdo->exec("ALTER TABLE hiv_labs ADD COLUMN remarks varchar(255) DEFAULT NULL AFTER result_value");
}
if (!$check('recorded_by')) {
    $pdo->exec("ALTER TABLE hiv_labs ADD COLUMN recorded_by varchar(100) DEFAULT NULL AFTER remarks");
}
