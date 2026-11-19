<?php
/** Admission details, shared history, and the systematic examination. Expects $adm, $cat, $day, $dbh. */
if (!function_exists('ipd_h')) {
    function ipd_h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('ipd_options')) {
    function ipd_options(array $group, $selected): string
    {
        $html = '';
        foreach ($group as $code => $label) {
            $on = (string) $selected === (string) $code ? ' selected' : '';
            $html .= '<option value="' . ipd_h($code) . '"' . $on . '>' . ipd_h($label) . '</option>';
        }
        return $html;
    }
}
require_once __DIR__ . '/../../app/models/ipd/IpdAccess.php';
$open = (int) $adm['status'] === 1 && IpdAccess::canWrite();
$dis = $open ? '' : ' disabled';
$history = $history ?? null;
$examRows = $examRows ?? [];
$examBy = [];
foreach ($examRows as $row) $examBy[(int) $row['system_code']] = $row;
$services = [];
$rooms = [];
$freeBeds = [];
try {
    $services = $dbh->query('SELECT id, service FROM services ORDER BY service')->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/../../app/models/ipd/BedModel.php';
    $bedModel = new BedModel($dbh);
    $rooms = $bedModel->rooms(true);
    foreach ($bedModel->beds(true) as $bed) $freeBeds[] = $bed;
} catch (Throwable $e) {
    $services = [];
}
$aid = (int) $adm['id'];
$pid = (int) $adm['patient_id'];
$sid = (int) $adm['service_id'];
?>
<form class="hz-ipd-stack" data-ipd-action="../app/api/ipd/admission.php" data-ipd-reload>
    <input type="hidden" name="admission_id" value="<?= $aid ?>">
    <input type="hidden" name="patient_id" value="<?= $pid ?>">
    <div class="hz-ipd-grid">
        <label>Source of admission
            <select name="source" data-ipd-field="source"<?= $dis ?>>
                <option value="">Choose</option>
                <?= ipd_options($cat['source'] ?? [], $adm['source']) ?>
            </select>
        </label>
        <label data-ipd-when="source=1">Referring facility
            <input name="referring_facility" data-ipd-field="referring_facility" maxlength="255" value="<?= ipd_h($adm['referring_facility']) ?>"<?= $dis ?>>
        </label>
        <label data-ipd-when="source=2">Originating service
            <select name="admitted_from_service" data-ipd-field="admitted_from_service"<?= $dis ?>>
                <option value="">None</option>
                <?php foreach ($services as $svc): ?>
                    <option value="<?= (int) $svc['id'] ?>"<?= (string) $adm['admitted_from_service'] === (string) $svc['id'] ? ' selected' : '' ?>><?= ipd_h($svc['service']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Admission date and time
            <input type="datetime-local" data-ipd-field="admitted_at" value="<?= ipd_h(str_replace(' ', 'T', substr((string) $adm['admitted_at'], 0, 16))) ?>"<?= $dis ?>>
        </label>
        <label>Disease type
            <select data-ipd-field="disease_type"<?= $dis ?>>
                <option value="">Choose</option>
                <?= ipd_options($cat['disease_type'] ?? [], $adm['disease_type']) ?>
            </select>
        </label>
        <label>Catchment area
            <select data-ipd-field="catchment"<?= $dis ?>>
                <option value="">Choose</option>
                <?= ipd_options($cat['catchment'] ?? [], $adm['catchment']) ?>
            </select>
        </label>
        <label>HIV detail
            <select data-ipd-field="hiv_detail"<?= $dis ?>>
                <option value="">Not recorded here</option>
                <?= ipd_options($cat['hiv_detail'] ?? [], $adm['hiv_detail']) ?>
            </select>
        </label>
        <label data-ipd-when="hiv_detail=1">TPT
            <select data-ipd-field="tpt"<?= $dis ?>>
                <option value="">Not recorded</option>
                <?= ipd_options($cat['yes_no'] ?? [], $adm['tpt']) ?>
            </select>
        </label>
        <label data-ipd-when="tpt=1">TPT year
            <input data-ipd-field="tpt_year" inputmode="numeric" value="<?= ipd_h($adm['tpt_year']) ?>"<?= $dis ?>>
        </label>
        <label>Emergency contact
            <input data-ipd-field="contact_person" maxlength="150" value="<?= ipd_h($adm['contact_person']) ?>"<?= $dis ?>>
        </label>
        <label>Emergency phone
            <input data-ipd-field="contact_phone" maxlength="40" value="<?= ipd_h($adm['contact_phone']) ?>"<?= $dis ?>>
        </label>
        <label class="hz-ipd-span">Presumptive diagnosis
            <textarea data-ipd-field="presumptive_diagnosis" rows="2"<?= $dis ?>><?= ipd_h($adm['presumptive_diagnosis']) ?></textarea>
        </label>
        <label class="hz-ipd-span">Treatment or action taken
            <textarea data-ipd-field="treatment_action" rows="2"<?= $dis ?>><?= ipd_h($adm['treatment_action']) ?></textarea>
        </label>
        <label class="hz-ipd-span">Patient education
            <textarea data-ipd-field="education" rows="2"<?= $dis ?>><?= ipd_h($adm['education']) ?></textarea>
        </label>
    </div>
    <p class="hz-ipd-ok"></p>
</form>

<?php if ($open && empty($adm['bed_id'])): ?>
<form class="hz-ipd-card" data-ipd-action="../app/api/ipd/admission.php?action=assign" data-ipd-reload>
    <h2>Assign a room and bed</h2>
    <input type="hidden" name="admission_id" value="<?= $aid ?>">
    <input type="hidden" name="patient_id" value="<?= $pid ?>">
    <div class="hz-ipd-actions">
        <label>Bed
            <select name="bed_id" required>
                <option value="">Choose a free bed</option>
                <?php foreach ($freeBeds as $bed): if (!empty($bed['admission_id'])) continue; ?>
                    <option value="<?= (int) $bed['id'] ?>" data-room="<?= (int) $bed['room_id'] ?>"><?= ipd_h(($bed['room_name'] ?? '') . ' · ' . $bed['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <input type="hidden" name="room_id" value="">
        <button class="hz-btn hz-btn-primary" type="submit">Assign</button>
    </div>
    <p class="hz-ipd-ok"></p>
</form>
<?php endif; ?>

<form class="hz-ipd-card" data-ipd-action="../app/api/care/history.php">
    <h2>History</h2>
    <input type="hidden" name="patient_id" value="<?= $pid ?>">
    <input type="hidden" name="date" value="<?= ipd_h($day) ?>">
    <input type="hidden" name="service" value="<?= $sid ?>">
    <?php
    $historyFields = [
        'history_present_illness' => 'History of the present illness',
        'immunization_vat' => 'Immunization / VAT',
        'gyneco_obstetric_history' => 'Gyneco-obstetric history',
        'lifestyle' => 'Lifestyle',
        'psychosocial_status' => 'Psychosocial status',
        'family_history' => 'Family history',
        'current_medications' => 'Current medications',
    ];
    foreach ($historyFields as $field => $label): ?>
        <label><?= ipd_h($label) ?>
            <textarea data-ipd-field="<?= ipd_h($field) ?>" rows="2"<?= $dis ?>><?= ipd_h($history[$field] ?? '') ?></textarea>
        </label>
    <?php endforeach; ?>
    <label>Allergy
        <select data-ipd-field="allergy"<?= $dis ?>>
            <option value="">Not recorded</option>
            <option value="1"<?= (string) ($history['allergy'] ?? '') === '1' ? ' selected' : '' ?>>Yes</option>
            <option value="2"<?= (string) ($history['allergy'] ?? '') === '2' ? ' selected' : '' ?>>No</option>
            <option value="3"<?= (string) ($history['allergy'] ?? '') === '3' ? ' selected' : '' ?>>Unknown</option>
        </select>
    </label>
    <label data-ipd-when="allergy=1">Allergy detail
        <input data-ipd-field="allergy_specify" maxlength="255" value="<?= ipd_h($history['allergy_specify'] ?? '') ?>"<?= $dis ?>>
    </label>
    <p class="hz-ipd-ok"></p>
</form>

<form class="hz-ipd-card" data-ipd-action="../app/api/care/physical_exam.php">
    <h2>Systematic physical examination</h2>
    <input type="hidden" name="patient_id" value="<?= $pid ?>">
    <input type="hidden" name="date" value="<?= ipd_h($day) ?>">
    <input type="hidden" name="service" value="<?= $sid ?>">
    <?php foreach (($cat['exam'] ?? []) as $code => $system):
        $saved = $examBy[(int) $code] ?? null;
        $picked = is_array($saved['findings'] ?? null) ? $saved['findings'] : [];
    ?>
        <fieldset>
            <legend><?= ipd_h($system['label']) ?></legend>
            <input type="hidden" name="system" value="<?= (int) $code ?>" disabled>
            <label>Status
                <select data-ipd-exam-status="<?= (int) $code ?>"<?= $dis ?>>
                    <option value="">Not recorded</option>
                    <option value="1"<?= (string) ($saved['status'] ?? '') === '1' ? ' selected' : '' ?>>Normal</option>
                    <option value="2"<?= (string) ($saved['status'] ?? '') === '2' ? ' selected' : '' ?>>Abnormal</option>
                </select>
            </label>
            <div>
                <?php foreach ($system['findings'] as $slug => $label): ?>
                    <label><input type="checkbox" value="<?= ipd_h($slug) ?>" data-ipd-exam-finding="<?= (int) $code ?>"<?= in_array($slug, $picked, true) ? ' checked' : '' ?><?= $dis ?>> <?= ipd_h($label) ?></label>
                <?php endforeach; ?>
            </div>
            <label>Note
                <input data-ipd-exam-note="<?= (int) $code ?>" value="<?= ipd_h($saved['note'] ?? '') ?>"<?= $dis ?>>
            </label>
        </fieldset>
    <?php endforeach; ?>
    <p class="hz-ipd-ok"></p>
</form>
<script>
/* The examination posts one system at a time. A blank status clears that system. */
(function () {
    var form = document.currentScript.previousElementSibling;
    if (!form || !form.matches('form')) return;
    function post(system) {
        var status = form.querySelector('[data-ipd-exam-status="' + system + '"]');
        var note = form.querySelector('[data-ipd-exam-note="' + system + '"]');
        var findings = [];
        form.querySelectorAll('[data-ipd-exam-finding="' + system + '"]:checked').forEach(function (box) { findings.push(box.value); });
        var data = { patient_id: form.patient_id.value, date: form.date.value, service: form.service.value, system: system, status: status ? status.value : '', findings: findings, note: note ? note.value : '' };
        var line = form.querySelector('.hz-ipd-ok');
        if (line) line.textContent = 'Saving…';
        fetch(form.getAttribute('data-ipd-action'), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (line) line.textContent = (d && (d.ok || d.status === 'success')) ? 'Saved' : ((d && (d.error || d.message)) || 'Not saved'); })
            .catch(function () { if (line) line.textContent = 'Not saved'; });
    }
    form.querySelectorAll('[data-ipd-exam-status], [data-ipd-exam-finding], [data-ipd-exam-note]').forEach(function (el) {
        el.addEventListener('change', function () { post(el.getAttribute('data-ipd-exam-status') || el.getAttribute('data-ipd-exam-finding') || el.getAttribute('data-ipd-exam-note')); });
    });
})();
</script>
