<?php
/** Markup moved into the existing assessment step by js/ipd-modal.js. Not an extra tab. */
if (!function_exists('ipd_h')) {
    function ipd_h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
require_once __DIR__ . '/../../app/models/ipd/AdmissionModel.php';
require_once __DIR__ . '/../../app/models/care/VisitHistoryModel.php';
require_once __DIR__ . '/../../app/models/care/PhysicalExamModel.php';
$ipd_tab_error = null;
$ipd_tab = null;
$ipd_history = null;
$ipd_exam = [];
try {
    $ipd_tab = (new AdmissionModel($dbh))->view((int) $hz_ipd_row['id']);
    $ipd_day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) ? $date : substr($ipd_tab['admitted_at'], 0, 10);
    $ipd_history = (new VisitHistoryModel($dbh))->find((int) $ipd_tab['patient_id'], $ipd_day, (int) $ipd_tab['service_id']);
    $ipd_exam = (new PhysicalExamModel($dbh))->forVisit((int) $ipd_tab['patient_id'], $ipd_day, (int) $ipd_tab['service_id']);
} catch (Throwable $e) {
    $ipd_tab_error = 'The inpatient record could not be read.';
}
$ipd_cat = is_array($hz_ipd_catalogue) ? $hz_ipd_catalogue : [];
?>
<div id="hzIpdSource" hidden>
    <div class="hz-ipd-card">
        <?php if ($ipd_tab_error): ?>
            <p class="hz-ipd-bad"><?= ipd_h($ipd_tab_error) ?></p>
        <?php else: ?>
            <p>This consultation is linked to inpatient admission <?= (int) $ipd_tab['id'] ?>.
                Medication, observations, oxygen, and discharge stay on the ward page so the stay can run across more than one day.</p>
            <p><a class="hz-btn hz-btn-primary" href="../care/ipd.php?admission=<?= (int) $ipd_tab['id'] ?>&amp;day=<?= ipd_h($ipd_day) ?>">Open the ward page</a></p>
            <?php
            $adm = $ipd_tab;
            $history = $ipd_history;
            $examRows = $ipd_exam;
            $cat = $ipd_cat;
            $day = $ipd_day;
            $open = (int) $adm['status'] === 1;
            require __DIR__ . '/ipd-admission-form.php';
            ?>
        <?php endif; ?>
    </div>
</div>
