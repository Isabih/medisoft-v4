<?php
/**
 * Eye-care worklist chips (PLANS/03-eye-care §6 phase 4). READ ONLY. Merged client-side by
 * js/worklist.js when the profile has 'extra', so api/worklist.php stays untouched.
 *
 * GET ?service=3&date=YYYY-MM-DD → {status, date, available, rows: {client_id: {chips: [{t, tone, title}]}}}
 *   chips are only built from what was recorded:
 *     Campaign          the visit's context is Campaign (a Regular visit gets no chip: it is the usual case)
 *     Vision < 6/60 …   the WORST eye's distance-vision answer (assessment item 8), once at least one eye is assessed;
 *                       the title says which eye(s) were assessed. Nothing is shown before the assessment, never a default.
 * No referral, no "normal" and no urgency is derived from an answer (requirements D1): the text is the answer itself.
 * available = false when the eye_ tables are not installed: no chips at all (unknown), never made-up ones.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/eye/EyeRules.php';

$service = (int) ($_GET['service'] ?? 0);
$date = (string) ($_GET['date'] ?? '');
if (!hz_is_eye_service($service)) hz_fail('Not an eye-care service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) hz_fail('date must be YYYY-MM-DD');

$rows = [];
$available = true;
try {
    $cat = EyeRules::catalogue();
    $itemNo = (int) $cat['distance_item'];
    $q = $dbh->prepare("SELECT v.patient_id, v.context, a.right_code, a.left_code
        FROM eye_visit v LEFT JOIN eye_assessment a ON a.visit_id = v.id AND a.item_no = ?
        WHERE v.service_id = ? AND v.visit_date = ?");
    $q->execute([$itemNo, $service, $date]);
    $opts = [];
    foreach (EyeRules::item($itemNo)['options'] as $o) $opts[(int) $o['code']] = $o;
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $chips = [];
        if ((int) $r['context'] === 1) $chips[] = ['t' => 'Campaign', 'tone' => 'info', 'title' => 'Eye-care campaign visit'];
        $right = $r['right_code'] === null ? null : (int) $r['right_code'];
        $left = $r['left_code'] === null ? null : (int) $r['left_code'];
        $worst = EyeRules::worstDistance($right, $left);
        if ($worst !== null && isset($opts[$worst])) {
            $which = $right !== null && $left !== null ? 'both eyes assessed' : ($right !== null ? 'right eye only, left not assessed' : 'left eye only, right not assessed');
            $detail = [];
            if ($right !== null && isset($opts[$right])) $detail[] = 'RE: ' . $opts[$right]['label'];
            if ($left !== null && isset($opts[$left])) $detail[] = 'LE: ' . $opts[$left]['label'];
            $chips[] = ['t' => 'Vision ' . $opts[$worst]['short'], 'tone' => 'muted',
                        'title' => 'Distance vision, worst eye (' . $which . '). ' . implode(' · ', $detail)];
        }
        if ($chips) $rows[(int) $r['patient_id']] = ['chips' => $chips];
    }
} catch (Throwable $e) {
    $available = false;   // eye_ tables not installed (or unreadable): unknown, not "no chips to show"
    $rows = [];
}
hz_ok(['date' => $date, 'available' => $available, 'rows' => (object) $rows]);
