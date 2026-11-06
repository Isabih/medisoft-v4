<?php
require __DIR__ . '/ipd-boot.php';
require_once __DIR__ . '/../app/models/ipd/AdmissionModel.php';
require_once __DIR__ . '/../app/models/ipd/MarModel.php';
require_once __DIR__ . '/../app/models/ipd/ObservationModel.php';
require_once __DIR__ . '/../app/models/ipd/OxygenModel.php';
require_once __DIR__ . '/../app/models/ipd/TherapyModel.php';
require_once __DIR__ . '/../app/models/care/VisitHistoryModel.php';
require_once __DIR__ . '/../app/models/care/PhysicalExamModel.php';

$hz_nav_title = 'Ward';
$id = (int) ($_GET['admission'] ?? 0);
$section = (string) ($_GET['section'] ?? 'admission');
$allowed = ['admission', 'mar', 'observations', 'orders', 'progress', 'oxygen', 'therapy', 'discharge'];
if (!in_array($section, $allowed, true)) $section = 'admission';
$adm = null;
$pageError = null;
$extra = [];
try {
    if ($id <= 0) throw new InvalidArgumentException('Open this page from an admission link.');
    $model = new AdmissionModel($dbh);
    $adm = $model->view($id);
    $day = $date;
    if ($day < substr($adm['admitted_at'], 0, 10)) $day = substr($adm['admitted_at'], 0, 10);
    if ($section === 'admission') {
        $extra['history'] = (new VisitHistoryModel($dbh))->find((int) $adm['patient_id'], $day, (int) $adm['service_id']);
        $extra['exam'] = (new PhysicalExamModel($dbh))->forVisit((int) $adm['patient_id'], $day, (int) $adm['service_id']);
    } elseif ($section === 'mar') {
        $extra['mar'] = (new MarModel($dbh, $model))->day($id, $day);
    } elseif ($section === 'observations') {
        $extra['observations'] = (new ObservationModel($dbh, $model))->timeline($id, (int) $adm['patient_id']);
    } elseif ($section === 'progress') {
        $extra['notes'] = $model->progressNotes((int) $adm['patient_id'], $adm['admitted_at'], $adm['discharged_at'] ?: null);
        $extra['staff'] = $dbh->query("SELECT id, fullname FROM users WHERE post IN ('doctor','nurse','midwife','admin','titulaire') ORDER BY fullname")->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($section === 'oxygen') {
        $extra['oxygen'] = (new OxygenModel($dbh, $model))->offer($id, (int) $adm['patient_id']);
    } elseif ($section === 'therapy') {
        $extra['therapy'] = (new TherapyModel($dbh, $model))->list($id, (int) $adm['patient_id']);
    }
} catch (Throwable $e) {
    $missing = stripos($e->getMessage(), 'exist') !== false;
    $pageError = $missing ? 'The inpatient tables are not installed. An administrator applies them in Settings → Database Migrations.' : $e->getMessage();
    $adm = null;
}
$cat = [];
try { $cat = IpdCatalogue::all(); } catch (Throwable $e) { $cat = []; }
$open = $adm && (int) $adm['status'] === 1 && $hz_ipd_write;
require __DIR__ . '/sections/ipd-head.php';
?>
<div id="hzIpdRoot">
<?php if ($pageError): ?>
    <p class="hz-ipd-bad"><?= ipd_h($pageError) ?></p>
<?php else:
    $q = 'admission=' . (int) $adm['id'] . '&day=' . urlencode($day);
    $labels = ['admission' => 'Admission', 'mar' => 'Medications', 'observations' => 'Observations', 'orders' => 'Orders', 'progress' => 'Progress', 'oxygen' => 'Oxygen', 'therapy' => 'Therapy', 'discharge' => 'Discharge'];
?>
    <header class="hz-ipd-head">
        <div>
            <h1><?= ipd_h($adm['patient_name']) ?></h1>
            <div class="hz-ipd-meta">
                Admission <?= (int) $adm['id'] ?>
                · <?= $adm['room_name'] ? ipd_h($adm['room_name'] . ' · ' . $adm['bed_label']) : 'Waiting room' ?>
                · admitted <?= ipd_h($adm['admitted_at']) ?>
                · nights spent <?= $adm['nights_spent'] === null ? 'not calculated' : (int) $adm['nights_spent'] ?>
                · nights billed <?= (int) $adm['nights_billed'] ?>
                <?= $adm['ward_paid'] ? ' · ward order is paid' : '' ?>
            </div>
        </div>
        <?php if (!empty($adm['nights_differ'])): ?>
            <p class="hz-ipd-note">Nights spent and nights billed are different. The bill was not changed. A cashier reconciles it in the existing billing screen.</p>
        <?php endif; ?>
    </header>
    <nav class="hz-ipd-nav">
        <?php foreach ($labels as $key => $label): ?>
            <a class="<?= $section === $key ? 'active' : '' ?>" href="ipd.php?<?= ipd_h($q) ?>&amp;section=<?= ipd_h($key) ?>"><?= ipd_h($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($section === 'admission'):
        $history = $extra['history'];
        $examRows = $extra['exam'];
        require __DIR__ . '/sections/ipd-admission-form.php';
        if ($open && !empty($adm['bed_id'])): ?>
        <form class="hz-ipd-card" data-ipd-action="../app/api/ipd/transfer.php" data-ipd-reload>
            <h2>Transfer</h2>
            <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
            <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
            <div class="hz-ipd-actions">
                <label>Destination bed
                    <select name="bed_id">
                        <option value="">Choose</option>
                        <?php
                        require_once __DIR__ . '/../app/models/ipd/BedModel.php';
                        foreach ((new BedModel($dbh))->beds(true) as $bed):
                            if (!empty($bed['admission_id'])) continue; ?>
                            <option value="<?= (int) $bed['id'] ?>" data-room="<?= (int) $bed['room_id'] ?>"><?= ipd_h($bed['room_name'] . ' · ' . $bed['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <input type="hidden" name="room_id" value="">
                <label>Reason <input name="reason" required maxlength="500"></label>
                <button class="hz-btn hz-btn-primary" type="submit">Transfer</button>
                <button class="hz-btn" type="submit" name="waiting_room" value="1">Move to the waiting room</button>
            </div>
            <p class="hz-ipd-ok"></p>
        </form>
        <?php endif;
        if (!empty($adm['transfers'])): ?>
        <div class="hz-ipd-card">
            <h2>Transfers during this stay</h2>
            <table class="hz-ipd-table"><thead><tr><th>When</th><th>From bed</th><th>To bed</th><th>Reason</th></tr></thead><tbody>
            <?php foreach ($adm['transfers'] as $tr): ?>
                <tr>
                    <td><?= ipd_h($tr['at']) ?></td>
                    <td><?= ipd_h($tr['from_bed_id']) ?></td>
                    <td><?= $tr['to_bed_id'] === null ? 'Waiting room' : ipd_h($tr['to_bed_id']) ?></td>
                    <td><?= ipd_h($tr['reason']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php endif; ?>

    <?php elseif ($section === 'mar'): $mar = $extra['mar']; ?>
        <div class="hz-ipd-card">
            <p class="hz-ipd-note"><?= ipd_h($mar['schedule_note'] ?? 'Administration times are the proposed schedule.') ?></p>
            <form method="get" class="hz-ipd-actions">
                <input type="hidden" name="admission" value="<?= (int) $adm['id'] ?>">
                <input type="hidden" name="section" value="mar">
                <label>Day <input type="date" name="day" value="<?= ipd_h($day) ?>"></label>
                <button class="hz-btn" type="submit">Show</button>
            </form>
            <?php if (!empty($mar['unscheduled'])): ?>
                <p>These prescriptions have no time in the schedule catalogue, so no dose was placed:</p>
                <ul>
                <?php foreach ($mar['unscheduled'] as $row): ?>
                    <li><?= ipd_h($row['drug']) ?> — <?= ipd_h($row['posologie']) ?> (<?= ipd_h($row['reason']) ?>)</li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <table class="hz-ipd-table">
                <thead><tr><th>Time</th><th>Medicine</th><th>Status</th><th>Record</th></tr></thead>
                <tbody>
                <?php foreach ($mar['slots'] as $slot): ?>
                    <tr>
                        <td><?= ipd_h(substr($slot['scheduled_at'], 11, 5)) ?></td>
                        <td><?= ipd_h($slot['drug']) ?><br><span class="hz-ipd-meta"><?= ipd_h($slot['posologie']) ?></span></td>
                        <td><?= ipd_h($cat['mar_status'][(string) $slot['status']] ?? $slot['status']) ?></td>
                        <td>
                        <?php if ($open && (int) $slot['status'] === 1): ?>
                            <form data-ipd-action="../app/api/ipd/mar.php" data-ipd-reload>
                                <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
                                <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
                                <input type="hidden" name="slot_id" value="<?= (int) $slot['id'] ?>">
                                <input type="hidden" name="status" value="2">
                                <input type="hidden" name="dosage" value="<?= ipd_h($slot['dosage']) ?>">
                                <button class="hz-btn hz-btn-primary" type="submit">Administered</button>
                                <p class="hz-ipd-ok"></p>
                            </form>
                            <button type="button" class="hz-btn" data-ipd-reveal="#hzMarOther<?= (int) $slot['id'] ?>">Other result</button>
                            <form id="hzMarOther<?= (int) $slot['id'] ?>" hidden data-ipd-action="../app/api/ipd/mar.php" data-ipd-reload>
                                <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
                                <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
                                <input type="hidden" name="slot_id" value="<?= (int) $slot['id'] ?>">
                                <input name="dosage" value="<?= ipd_h($slot['dosage']) ?>" maxlength="40" aria-label="Dose">
                                <select name="route"><option value="">Route</option><?= ipd_options($cat['route'] ?? [], '') ?></select>
                                <select name="status">
                                    <?php foreach ($cat['mar_status'] as $code => $label): if (in_array((int) $code, [1, 2, 9], true)) continue; ?>
                                        <option value="<?= (int) $code ?>"><?= ipd_h($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input name="not_given_reason" placeholder="Reason when the dose was not given" maxlength="500">
                                <button class="hz-btn" type="submit">Save result</button>
                            </form>
                        <?php elseif (!empty($slot['not_given_reason'])): ?>
                            <?= ipd_h($slot['not_given_reason']) ?>
                        <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            $stopped = [];
            foreach ($mar['slots'] as $slot) $stopped[(int) $slot['order_id']] = $slot['drug'];
            if ($open && $stopped): ?>
            <form data-ipd-action="../app/api/ipd/mar.php?action=stop" data-ipd-reload>
                <h2>Stop future doses</h2>
                <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
                <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
                <label>Medicine
                    <select name="order_id"><?php foreach ($stopped as $oid => $drug): ?><option value="<?= (int) $oid ?>"><?= ipd_h($drug) ?></option><?php endforeach; ?></select>
                </label>
                <label>Reason <input name="reason" required maxlength="500"></label>
                <button class="hz-btn" type="submit">Stop</button>
                <p class="hz-ipd-ok"></p>
            </form>
            <?php endif; ?>
        </div>

    <?php elseif ($section === 'observations'): ?>
        <form class="hz-ipd-card" data-ipd-action="../app/api/ipd/observations.php" data-ipd-reload>
            <h2>New observation</h2>
            <p class="hz-ipd-meta">Measurements are saved in the patient’s vital-sign record for this time. The note is kept with this admission.</p>
            <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
            <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
            <div class="hz-ipd-grid">
                <label>Time <input type="datetime-local" name="taken_at" value="<?= ipd_h(date('Y-m-d\TH:i')) ?>"<?= $open ? '' : ' disabled' ?>></label>
                <?php foreach (['height' => 'Height cm', 'weight' => 'Weight kg', 'temp' => 'Temperature', 'systolic' => 'Systolic', 'diastolic' => 'Diastolic', 'spo2' => 'SpO2', 'muac' => 'MUAC mm', 'hr' => 'Pulse', 'resp' => 'Respiratory rate', 'pain' => 'Pain 0–10'] as $name => $label): ?>
                    <label><?= ipd_h($label) ?> <input name="<?= ipd_h($name) ?>" inputmode="decimal"<?= $open ? '' : ' disabled' ?>></label>
                <?php endforeach; ?>
                <label class="hz-ipd-span">Note <textarea name="note" rows="2"<?= $open ? '' : ' disabled' ?>></textarea></label>
            </div>
            <?php if ($open): ?><button class="hz-btn hz-btn-primary" type="submit">Save observation</button><?php endif; ?>
            <p class="hz-ipd-ok"></p>
        </form>
        <div class="hz-ipd-card">
            <h2>Timeline</h2>
            <table class="hz-ipd-table"><thead><tr><th>Time</th><th>Vitals</th><th>Note</th></tr></thead><tbody>
            <?php foreach ($extra['observations'] as $obs): ?>
                <tr>
                    <td><?= ipd_h($obs['taken_at']) ?></td>
                    <td><?php foreach (($obs['vitals'] ?? []) as $k => $v) echo ipd_h($k) . ' ' . ipd_h($v) . ' '; ?></td>
                    <td><?= ipd_h($obs['note']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>

    <?php elseif ($section === 'orders'): ?>
        <div class="hz-ipd-card">
            <h2>Orders</h2>
            <p>Laboratory, imaging, medicines, and procedures stay on the consultation. Prescribing there does not copy the order into a second table.</p>
            <p>Recorded diagnosis: <?= $adm['diagnosis'] !== '' ? ipd_h($adm['diagnosis']) : 'none on the host diagnosis list' ?></p>
            <a class="hz-btn hz-btn-primary" href="../opd/opd-adult.php?service=<?= (int) $adm['service_id'] ?>&amp;code=<?= (int) $adm['patient_id'] ?>&amp;date=<?= ipd_h($day) ?>&amp;ipd=<?= (int) $adm['id'] ?>">Open today’s consultation</a>
        </div>

    <?php elseif ($section === 'progress'): ?>
        <?php if ($open): ?>
        <form class="hz-ipd-card" data-ipd-action="../labour-guide/progress_api.php" data-ipd-reload>
            <h2>Progress note</h2>
            <input type="hidden" name="client_id" value="<?= (int) $adm['patient_id'] ?>">
            <input type="hidden" name="user_id" value="<?= (int) $hz_ipd_user ?>">
            <label>Practitioner
                <select name="practitioner">
                    <?php foreach ($extra['staff'] as $staff): ?>
                        <option value="<?= (int) $staff['id'] ?>"<?= (int) $staff['id'] === $hz_ipd_user ? ' selected' : '' ?>><?= ipd_h($staff['fullname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Consultation type <input name="consultation" maxlength="100"></label>
            <label>Date and time <input type="datetime-local" name="date_time" value="<?= ipd_h(date('Y-m-d\TH:i')) ?>"></label>
            <label>Subjective <textarea name="subjective" rows="2"></textarea></label>
            <label>Objective <textarea name="objective" rows="2"></textarea></label>
            <label>Assessment <textarea name="assessment" rows="2"></textarea></label>
            <label>Plan <textarea name="plan" rows="2"></textarea></label>
            <button class="hz-btn hz-btn-primary" type="submit">Save note</button>
            <p class="hz-ipd-ok"></p>
        </form>
        <?php endif; ?>
        <div class="hz-ipd-card">
            <h2>Notes during this admission</h2>
            <?php foreach ($extra['notes'] as $note): ?>
                <article>
                    <strong><?= ipd_h($note['date_time'] ?: $note['created_at']) ?></strong>
                    <?= ipd_h($note['consultation']) ?>
                    <p>S: <?= ipd_h($note['subjective']) ?></p>
                    <p>O: <?= ipd_h($note['objective']) ?></p>
                    <p>A: <?= ipd_h($note['assessment']) ?></p>
                    <p>P: <?= ipd_h($note['plan']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>

    <?php elseif ($section === 'oxygen'): $ox = $extra['oxygen']; ?>
        <?php if ($open): ?>
        <form class="hz-ipd-card" data-ipd-action="../app/api/ipd/oxygen.php" data-ipd-reload>
            <h2>Oxygen therapy</h2>
            <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
            <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
            <div class="hz-ipd-grid">
                <label>Start <input type="datetime-local" name="start_at" required></label>
                <label>End <input type="datetime-local" name="end_at" required></label>
                <label>Flow L/min <input name="flow_lpm" inputmode="decimal"></label>
                <label>SpO2 start <input name="spo2_start" inputmode="decimal"></label>
                <label>SpO2 end <input name="spo2_end" inputmode="decimal"></label>
                <label>Delivery
                    <select name="delivery"><?= ipd_options($cat['oxygen_delivery'] ?? [], '') ?></select>
                </label>
                <label data-ipd-when="delivery=6">Other method <input name="delivery_other" maxlength="80"></label>
                <label class="hz-ipd-span">Notes <textarea name="remarks" rows="2"></textarea></label>
            </div>
            <button class="hz-btn hz-btn-primary" type="submit">Save oxygen</button>
            <p class="hz-ipd-ok"></p>
        </form>
        <?php endif; ?>
        <div class="hz-ipd-card">
            <h2>Recorded oxygen</h2>
            <p>Exact unbilled hours <?= ipd_h($ox['exact_hours']) ?>. Whole hours that can go on a bill: <?= (int) $ox['billable_hours'] ?>.</p>
            <?php if (empty($ox['act'])): ?>
                <p>No oxygen-per-hour act was found in the catalogue, so nothing can be billed from here.</p>
            <?php elseif ($open && $ox['billable_hours'] > 0): ?>
                <form data-ipd-action="../app/api/ipd/oxygen.php?action=bill" data-ipd-reload>
                    <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
                    <input type="hidden" name="act_id" value="<?= (int) $ox['act']['act_id'] ?>">
                    <p><?= ipd_h($ox['act']['act']) ?><?= $ox['price'] !== null ? ' · price ' . ipd_h($ox['price']) : '' ?> · quantity <?= (int) $ox['billable_hours'] ?></p>
                    <button type="button" class="hz-btn" data-ipd-reveal="#hzOxyConfirm">Review this bill</button>
                    <div id="hzOxyConfirm" hidden>
                        <button class="hz-btn hz-btn-primary" type="submit" name="confirm" value="yes">Add this act to today’s bill</button>
                    </div>
                    <p class="hz-ipd-ok"></p>
                </form>
            <?php endif; ?>
            <table class="hz-ipd-table"><thead><tr><th>Start</th><th>End</th><th>Hours</th><th>Flow</th><th>Billed order</th></tr></thead><tbody>
            <?php foreach ($ox['entries'] as $row): ?>
                <tr>
                    <td><?= ipd_h($row['start_at']) ?></td>
                    <td><?= ipd_h($row['end_at']) ?></td>
                    <td><?= ipd_h($row['hours']) ?></td>
                    <td><?= ipd_h($row['flow_lpm']) ?></td>
                    <td><?= $row['billed_order_id'] ? (int) $row['billed_order_id'] : 'not billed' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>

    <?php elseif ($section === 'therapy'): ?>
        <?php if ($open): ?>
        <form class="hz-ipd-card" data-ipd-action="../app/api/ipd/therapy.php" data-ipd-reload>
            <h2>Rehabilitation</h2>
            <p class="hz-ipd-meta"><?= ipd_h($cat['therapy_note'] ?? '') ?></p>
            <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
            <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
            <label>Type <select name="therapy_type"><?= ipd_options($cat['therapy_type'] ?? [], '') ?></select></label>
            <label>Sessions planned <input name="sessions_planned" inputmode="numeric" value="0"></label>
            <label>Sessions completed <input name="sessions_done" inputmode="numeric" value="0"></label>
            <button class="hz-btn hz-btn-primary" type="submit">Save therapy</button>
            <p class="hz-ipd-ok"></p>
        </form>
        <?php endif; ?>
        <div class="hz-ipd-card">
            <table class="hz-ipd-table"><thead><tr><th>Type</th><th>Planned</th><th>Completed</th></tr></thead><tbody>
            <?php foreach ($extra['therapy'] as $row): ?>
                <tr>
                    <td><?= ipd_h($cat['therapy_type'][(string) $row['therapy_type']] ?? $row['therapy_type']) ?></td>
                    <td><?= (int) $row['sessions_planned'] ?></td>
                    <td><?= (int) $row['sessions_done'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>

    <?php elseif ($section === 'discharge'): ?>
        <div class="hz-ipd-card">
            <h2>Discharge</h2>
            <p>Nights spent <?= $adm['nights_spent'] === null ? 'not calculated' : (int) $adm['nights_spent'] ?>.
                Nights billed <?= (int) $adm['nights_billed'] ?>.
                <?= !empty($adm['nights_differ']) ? 'These differ. The paid or unpaid ward line is left for the cashier.' : 'These match.' ?>
                <?= $adm['ward_paid'] ? ' The ward order is paid and will not be edited.' : '' ?></p>
            <?php if ((int) $adm['status'] === 1 && $open): ?>
            <form data-ipd-action="../app/api/ipd/admission.php?action=discharge" data-ipd-reload>
                <input type="hidden" name="admission_id" value="<?= (int) $adm['id'] ?>">
                <input type="hidden" name="patient_id" value="<?= (int) $adm['patient_id'] ?>">
                <label>Status <select name="discharge_status"><?= ipd_options($cat['discharge_status'] ?? [], '') ?></select></label>
                <label>Time <input type="datetime-local" name="discharged_at" value="<?= ipd_h(date('Y-m-d\TH:i')) ?>"></label>
                <label>Discharging service
                    <select name="discharging_service"><option value="">Same context</option>
                    <?php foreach ($dbh->query('SELECT id, service FROM services ORDER BY service') as $svc): ?>
                        <option value="<?= (int) $svc['id'] ?>"><?= ipd_h($svc['service']) ?></option>
                    <?php endforeach; ?>
                    </select>
                </label>
                <label data-ipd-when="discharge_status=4">Autopsy
                    <select name="autopsy"><option value="">Choose</option><option value="1">Yes</option><option value="2">No</option></select>
                </label>
                <label>Clinical summary <textarea name="clinical_summary" rows="3"></textarea></label>
                <button type="button" class="hz-btn" data-ipd-reveal="#hzDischargeConfirm">Review discharge</button>
                <div id="hzDischargeConfirm" hidden>
                    <p>This closes the hospitalisation by setting its exit date. It does not change the ward order.</p>
                    <button class="hz-btn hz-btn-primary" type="submit" name="confirm" value="yes">Confirm discharge</button>
                </div>
                <p class="hz-ipd-ok"></p>
            </form>
            <?php elseif ((int) $adm['status'] === 2): ?>
                <p>Discharged <?= ipd_h($adm['discharged_at']) ?> · <?= ipd_h($cat['discharge_status'][(string) $adm['discharge_status']] ?? '') ?></p>
                <p><?= ipd_h($adm['clinical_summary']) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/sections/ipd-foot.php'; ?>
