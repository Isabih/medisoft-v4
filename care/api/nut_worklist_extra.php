<?php
/**
 * Nutrition worklist chips (PLANS/09-nutrition Phase 4). READ ONLY. Merged client-side by js/worklist.js when
 * the profile has 'extra' (as Dentistry's dn_worklist_extra.php), so api/worklist.php stays untouched.
 *
 * GET ?service=<Nutrition id>&date=YYYY-MM-DD → {status, date, available, rows: {client_id: {chips: [{text, cls, title}]}}}
 * Chips: programme arm (or "Referred" / "Not enrolled"), last degree, MUAC / oedema severity, next RDV state.
 * available = false when the nutrition tables are not installed: no chip is shown, never a made-up one.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/nutrition/NutritionService.php';
require_once __DIR__ . '/../../app/models/nutrition/NutritionModel.php';

$service = (int) ($_GET['service'] ?? 0);
$date = (string) ($_GET['date'] ?? '');
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if (!NutritionService::is($dbh, $service)) hz_fail('Not the nutrition service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) hz_fail('date must be YYYY-MM-DD');

try {
    $q = $dbh->prepare("SELECT DISTINCT client_id FROM clientts WHERE service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0)");
    $q->execute([$service, $date]);
    $ids = $q->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    hz_fail('The queue could not be read', 500);
}

$rows = [];
$available = true;
try {
    $cat = NutritionRules::catalogue();
    $x = (new NutritionModel($dbh))->worklistExtra($ids, date('Y-m-d'));
    foreach ($ids as $id) {
        $p = $x[(int) $id] ?? ['enrolled' => false];
        $chips = [];
        if (!empty($p['enrolled'])) $chips[] = ['text' => $cat['arms'][(string) $p['arm']] ?? 'Programme', 'cls' => 'info', 'title' => 'Enrolled since ' . $p['entered_on']];
        elseif (!empty($p['referred'])) $chips[] = ['text' => 'Referred, not enrolled', 'cls' => 'warning', 'title' => 'A referral waits for enrolment'];
        else $chips[] = ['text' => 'Not enrolled', 'cls' => 'muted', 'title' => 'No open nutrition episode'];
        if (!empty($p['last'])) {
            $l = $p['last'];
            if ($l['deg_overall']) $chips[] = ['text' => $l['deg_overall'], 'cls' => ['Severe' => 'danger', 'Moderate' => 'warning', 'Normal' => 'success'][$l['deg_overall']] ?? 'muted',
                                               'title' => 'Last measured ' . $l['measured_at']];
            if ((int) $l['oedema'] > 0) $chips[] = ['text' => 'Oedema ' . ($cat['oedema'][(string) (int) $l['oedema']] ?? ''), 'cls' => 'danger', 'title' => 'Bilateral oedema at the last measurement'];
            $mb = $cat['thresholds']['muac_6_59m'];
            $months = $l['age_days'] === null ? null : $l['age_days'] / 30.4375;
            if ($l['muac'] !== null && $months !== null && $months >= 6 && $months < 60) {
                if ((float) $l['muac'] < $mb['severe_below']) $chips[] = ['text' => 'MUAC ' . (float) $l['muac'], 'cls' => 'danger', 'title' => 'Severe (< ' . $mb['severe_below'] . ' cm)'];
                elseif ((float) $l['muac'] < $mb['moderate_below']) $chips[] = ['text' => 'MUAC ' . (float) $l['muac'], 'cls' => 'warning', 'title' => 'Moderate (< ' . $mb['moderate_below'] . ' cm)'];
            }
        }
        if (!empty($p['next_rdv'])) {
            $st = ['defaulter' => ['danger', 'defaulter'], 'overdue' => ['warning', 'overdue'], 'due' => ['info', 'due'], 'later' => ['muted', '']][$p['due']] ?? ['muted', ''];
            $chips[] = ['text' => 'RDV ' . $p['next_rdv'] . ($st[1] ? ' · ' . $st[1] : ''), 'cls' => $st[0], 'title' => 'Next appointment set at the last visit'];
        }
        $rows[(int) $id] = ['chips' => $chips];
    }
} catch (Throwable $e) {
    $available = false;   // nutrition tables not installed (or unreadable): no chips
    $rows = [];
}
hz_ok(['date' => $date, 'available' => $available, 'rows' => (object) $rows]);
