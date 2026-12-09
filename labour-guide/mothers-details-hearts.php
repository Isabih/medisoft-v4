<?php
// mothers-details-hearts.php — STAGING copy of mothers-details.php (Mother's details sub-tab).
// On promotion this replaces labour-guide/mothers-details.php (back it up first).
// Restyled 25 Sep 2026 (UI only): the nurse now sees, in order,
//   1. who the woman is (read-only strip: comes from reception, nothing to type),
//   2. Admission (the 7 things she must fill, one-click Yes/No),
//   3. Vital signs today (read-only strip from triage, with Refresh),
//   4. This pregnancy (LMP -> EDD/GA auto, term / presentation / HIV as one-click),
//   5. Obstetric history (six small numbers + last-born DOB).
// Every field keeps its id, data-field and .autosave class, so the page's autosave
// (blur -> save_field_maternity.php) and the read-back from `maternity` are unchanged.
// The identity fields that used to be read-only <input>s (name, dob, age, address,
// facility, practitioner) are display-only now: the `maternity` table has no such
// columns (verified 25 Sep 2026 -- the old inputs errored 'Unknown column' if ever
// blurred), and the same facts are joined from `patients` by patient_id.
error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();

$labor = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$labor->execute([':pid' => $patient_id]);
$labor = $labor->fetch(PDO::FETCH_ASSOC) ?: [];

// data from patient table
$patient = $db->prepare("SELECT p.age, p.beneficiary, dc.province_id AS province,
            d.district AS district, s.sector AS sector, c.cell AS cell, v.village AS village
    FROM patients p JOIN districts_client dc ON dc.district_id = p.district  JOIN districts_client d ON p.district = d.district_id JOIN sectors_client s ON p.sector = s.sector_id JOIN cells_client c ON p.cellule = c.cell_id
    JOIN villages v ON p.village = v.village_id WHERE p.patient_id = :pid");
$patient->execute([':pid' => $patient_id]);
$patient = $patient->fetch(PDO::FETCH_ASSOC) ?: [];
// facility name
$add = $db->prepare("SELECT hc FROM address WHERE address_id = 1");
$add->execute();
$address = $add->fetch(PDO::FETCH_ASSOC) ?: [];
// logged-in user
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId   = $_SESSION['user_id'];
$username = $_SESSION['name'] ?? '';
$today    = date('Y-m-d');

// vitals (today, service 5 = maternity). vital ids: 11 systolic, 12 diastolic, 2 height,
// 3 weight, 29 temperature, 30 heart rate, 8 zone (catchment).
$stmt = $db->prepare("SELECT vital_id, value FROM vital_sign WHERE patient_id = :pid AND date = :today AND service = 5");
$stmt->execute([':pid' => $patient_id, ':today' => $today]);
$vitals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$height = $weight = $systolic = $diastolic = $heart_rate = $temperature = "";
$zone_case = "";
foreach ($vitals as $row) {
    switch ((int) $row['vital_id']) {
        case 2:  $height      = $row['value']; break;
        case 3:  $weight      = $row['value']; break;
        case 11: $systolic    = $row['value']; break;
        case 12: $diastolic   = $row['value']; break;
        case 29: $temperature = $row['value']; break;
        case 30: $heart_rate  = $row['value']; break;
        case 8:  $zone_case   = $row['value']; break;
    }
}
if ($zone_case !== "") {
    $zone_case = ($zone_case == 1) ? 'Z' : (($zone_case == 2) ? 'Hors Zone' : 'Hors District');
}
$case = $zone_case;

// age from DOB (same rule as the old dob->age script)
$mat_dob = $patient['age'] ?? '';
$mat_age = '';
if ($mat_dob) {
    try { $mat_age = (new DateTime($mat_dob))->diff(new DateTime())->y; } catch (Throwable $e) { $mat_age = ''; }
}
$mat_residence = implode(' / ', array_filter([
    $patient['district'] ?? '', $patient['sector'] ?? '', $patient['cell'] ?? '', $patient['village'] ?? ''
]));

$sel = function ($field, $val) use ($labor) {
    return (isset($labor[$field]) && (string) $labor[$field] === (string) $val) ? 'selected' : '';
};
$kv = function ($label, $value, $extra = '') {
    $empty = trim((string) $value) === '';
    return '<div class="mat-kv' . ($extra ? ' ' . $extra : '') . '"><div class="mat-k">' . $label . '</div><div class="mat-v' . ($empty ? ' is-empty' : '') . '">' . ($empty ? '—' : htmlspecialchars((string) $value)) . '</div></div>';
};
?>

<div class="mat-form" id="mothersDetails">
    <div id="toastContainer" style="position: fixed; top: 10px; right: 10px; z-index: 1050;"></div>
    <input type="hidden" id="entry_id" value="">
    <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">

    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span>Mother's details</span>
            <span class="mat-save-state" title="Each field is saved the moment you leave it">
                <span id="saveBadge" class="badge bg-secondary">Not saved</span>
                <small>saves automatically</small>
            </span>
        </div>
        <div class="card-body">
            <div id="confirmationMessage" class="alert alert-success d-none" role="alert"></div>

            <!-- 1. the woman: from reception, nothing to type -->
            <div class="anc-grp">
                <div class="anc-grp-h">The woman <span class="anc-grp-hint">from reception — nothing to fill here</span></div>
                <div class="mat-kv-strip">
                    <?= $kv('Name', $patient['beneficiary'] ?? '') ?>
                    <?= $kv('Age', $mat_age !== '' ? $mat_age . ' yrs (' . $mat_dob . ')' : '') ?>
                    <?= $kv('Residence', $mat_residence) ?>
                    <?= $kv('Catchment area', $case) ?>
                    <?= $kv('Facility', $address['hc'] ?? '') ?>
                    <?= $kv('Admitted by', trim($username . ($userId ? ' (#' . $userId . ')' : ''))) ?>
                </div>
            </div>

            <!-- 2. admission: what the nurse fills -->
            <div class="anc-grp">
                <div class="anc-grp-h">Admission</div>
                <div class="anc-grid anc-grid--q">
                    <div class="anc-f">
                        <label class="form-label" for="admission_date">Admission date</label>
                        <?php $admDefaulted = empty($labor['admission_date']); ?>
                        <input type="date" id="admission_date" name="admission_date" class="form-control autosave"
                            data-field="admission_date" <?= $admDefaulted ? 'data-defaulted="1"' : '' ?> value="<?= !$admDefaulted
                                ? htmlspecialchars(date('Y-m-d', strtotime($labor['admission_date']))) : $today ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="mother_id">Mother ID</label>
                        <input type="text" id="mother_id" class="form-control autosave" data-field="mother_id"
                            value="<?= htmlspecialchars($labor['mother_id'] ?? '') ?>" placeholder="Maternity register number">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="anc_number">ANC number</label>
                        <input type="text" id="anc_number" class="form-control autosave" data-field="anc_number"
                            value="<?= htmlspecialchars($labor['anc_number'] ?? '') ?>" placeholder="From her ANC card">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="asm">Accompanied by ASM (CHW)?</label>
                        <select id="asm" name="asm" class="form-control autosave" data-field="asm">
                            <option value="">-- Select --</option>
                            <option value="Yes" <?= $sel('asm', 'Yes') ?>>Yes</option>
                            <option value="No" <?= $sel('asm', 'No') ?>>No</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="postnatal">Postnatal consultation?</label>
                        <select id="postnatal" name="postnatal" class="form-control autosave" data-field="postnatal">
                            <option value="">-- Select --</option>
                            <option value="1" <?= $sel('postnatal', '1') ?>>Yes</option>
                            <option value="0" <?= $sel('postnatal', '0') ?>>No</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hof_id">Head of family ID</label>
                        <input type="text" id="hof_id" class="form-control autosave" data-field="hof_id"
                            value="<?= htmlspecialchars($labor['hof_id'] ?? '') ?>" placeholder="ID number">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hof_name">Head of family names</label>
                        <input type="text" id="hof_name" class="form-control autosave" data-field="hof_name"
                            value="<?= htmlspecialchars($labor['hof_name'] ?? '') ?>" placeholder="Full names">
                    </div>
                </div>
            </div>

            <!-- 3. vitals today: taken at triage, read-only -->
            <div class="anc-grp" id="vitalSignsCard">
                <div class="anc-grp-h">Vital signs today <span class="anc-grp-hint">taken at triage</span>
                    <button type="button" class="btn btn-sm btn-light mat-refresh" onclick="refreshVitals()"><i class="fas fa-sync-alt"></i> Refresh</button>
                </div>
                <div class="mat-kv-strip" id="vitalSignsContent">
                    <div class="mat-kv"><div class="mat-k">Blood pressure</div><div class="mat-v"><span id="bpSystolic"><?= htmlspecialchars($systolic ?: '—') ?></span> / <span id="bpDiastolic"><?= htmlspecialchars($diastolic ?: '—') ?></span> <small>mmHg</small></div></div>
                    <div class="mat-kv"><div class="mat-k">Heart rate</div><div class="mat-v"><span id="heartRate"><?= htmlspecialchars($heart_rate ?: '—') ?></span> <small>bpm</small></div></div>
                    <div class="mat-kv"><div class="mat-k">Temperature</div><div class="mat-v"><span id="temperature"><?= htmlspecialchars($temperature ?: '—') ?></span> <small>°C</small></div></div>
                    <div class="mat-kv"><div class="mat-k">Weight</div><div class="mat-v"><span id="weight"><?= htmlspecialchars($weight ?: '—') ?></span> <small>kg</small></div></div>
                    <div class="mat-kv"><div class="mat-k">Height</div><div class="mat-v"><span id="height"><?= htmlspecialchars($height ?: '—') ?></span> <small>cm</small></div></div>
                </div>
            </div>

            <!-- 4. this pregnancy -->
            <div class="anc-grp">
                <div class="anc-grp-h">This pregnancy <span class="anc-grp-hint">EDD and gestational age are worked out from the LMP</span></div>
                <div class="anc-grid anc-grid--q">
                    <div class="anc-f">
                        <label class="form-label" for="lmp">LMP (last menstrual period)</label>
                        <input type="date" class="form-control autosave" id="lmp" data-field="lmp"
                            value="<?= htmlspecialchars($labor['lmp'] ?? '') ?>">
                    </div>
                    <div class="anc-f anc-auto">
                        <label class="form-label" for="edd">EDD</label>
                        <input type="date" class="form-control autosave" id="edd" data-field="edd" readonly
                            value="<?= htmlspecialchars($labor['edd'] ?? '') ?>">
                    </div>
                    <div class="anc-f anc-auto">
                        <label class="form-label" for="gestational_age_weeks">Gestational age (weeks)</label>
                        <input type="text" class="form-control autosave" id="gestational_age_weeks"
                            data-field="gestational_age_weeks" readonly placeholder="—"
                            value="<?= htmlspecialchars($labor['gestational_age_weeks'] ?? '') ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="pregnancy_terms">Term of pregnancy</label>
                        <select id="pregnancy_terms" name="pregnancy_terms" class="form-control autosave" data-field="pregnancy_terms">
                            <option value="">-- Select --</option>
                            <option value="term 37 - 42 weeks" <?= $sel('pregnancy_terms', 'term 37 - 42 weeks') ?>>Term 37–42 wk</option>
                            <option value="premature < weeks" <?= $sel('pregnancy_terms', 'premature < weeks') ?>>Preterm &lt;37 wk</option>
                            <option value="post term > 42 weeks" <?= $sel('pregnancy_terms', 'post term > 42 weeks') ?>>Post-term &gt;42 wk</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="foetus">Foetal presentation</label>
                        <select id="foetus" name="foetus" class="form-control autosave" data-field="foetus">
                            <option value="">-- Select presentation --</option>
                            <option value="cephalique" <?= $sel('foetus', 'cephalique') ?>>Cephalic</option>
                            <option value="siege" <?= $sel('foetus', 'siege') ?>>Breech (siège)</option>
                            <option value="transverse" <?= $sel('foetus', 'transverse') ?>>Transverse</option>
                            <option value="inconnu" <?= $sel('foetus', 'inconnu') ?>>Unknown</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hiv_status_admission">HIV status of the mother at admission</label>
                        <select id="hiv_status_admission" name="hiv_status_admission" class="form-control autosave" data-field="hiv_status_admission">
                            <option value="">-- Select --</option>
                            <option value="positive" <?= $sel('hiv_status_admission', 'positive') ?>>Positive</option>
                            <option value="negative" <?= $sel('hiv_status_admission', 'negative') ?>>Negative</option>
                            <option value="not done" <?= $sel('hiv_status_admission', 'not done') ?>>Not done</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="hiv_status_partner">HIV status of the partner</label>
                        <select id="hiv_status_partner" name="hiv_status_partner" class="form-control autosave" data-field="hiv_status_partner">
                            <option value="">-- Select --</option>
                            <option value="positive" <?= $sel('hiv_status_partner', 'positive') ?>>Positive</option>
                            <option value="negative" <?= $sel('hiv_status_partner', 'negative') ?>>Negative</option>
                            <option value="not done" <?= $sel('hiv_status_partner', 'not done') ?>>Not done</option>
                        </select>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="vaginal_discharge">Any vaginal discharge?</label>
                        <select id="vaginal_discharge" name="vaginal_discharge" class="form-control autosave" data-field="vaginal_discharge">
                            <option value="">-- Select --</option>
                            <option value="Yes" <?= $sel('vaginal_discharge', 'Yes') ?>>Yes</option>
                            <option value="No" <?= $sel('vaginal_discharge', 'No') ?>>No</option>
                        </select>
                    </div>
                    <div class="anc-f anc-branch anc-span-all" id="specify_discharge_group" style="display: none;">
                        <label class="form-label" for="specify_discharge">Describe the discharge <span class="anc-grp-hint">colour, smell, amount, since when</span></label>
                        <textarea class="form-control autosave" data-field="specify_discharge" id="specify_discharge" rows="2"><?= htmlspecialchars(trim($labor['specify_discharge'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- 5. obstetric history -->
            <div class="anc-grp">
                <div class="anc-grp-h">Obstetric history <span class="anc-grp-hint">counts — enter 0 when none</span></div>
                <div class="anc-grid cols-narrow">
                    <div class="anc-f">
                        <label class="form-label" for="gestity">Gravidity (G)</label>
                        <input type="number" min="0" inputmode="numeric" id="gestity" class="form-control autosave" data-field="gestity"
                            placeholder="0" value="<?= htmlspecialchars($labor['gestity'] ?? '') ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="parity">Parity (P)</label>
                        <input type="number" min="0" inputmode="numeric" id="parity" class="form-control autosave" data-field="parity"
                            placeholder="0" value="<?= htmlspecialchars($labor['parity'] ?? '') ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="number_live_children">Number of live children</label>
                        <input type="number" min="0" inputmode="numeric" id="number_live_children" class="form-control autosave" data-field="number_live_children"
                            placeholder="0" value="<?= htmlspecialchars($labor['number_live_children'] ?? '') ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="number_c_section">C-sections</label>
                        <input type="number" min="0" inputmode="numeric" id="number_c_section" class="form-control autosave" data-field="number_c_section"
                            placeholder="0" value="<?= htmlspecialchars($labor['number_c_section'] ?? '') ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="number_premature">Premature births</label>
                        <input type="number" min="0" inputmode="numeric" id="number_premature" class="form-control autosave" data-field="number_premature"
                            placeholder="0" value="<?= htmlspecialchars($labor['number_premature'] ?? '') ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="number_still_births">Stillbirths</label>
                        <input type="number" min="0" inputmode="numeric" id="number_still_births" class="form-control autosave" data-field="number_still_births"
                            placeholder="0" value="<?= htmlspecialchars($labor['number_still_births'] ?? '') ?>">
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="number_abortions">Abortions</label>
                        <input type="number" min="0" inputmode="numeric" id="number_abortions" class="form-control autosave" data-field="number_abortions"
                            placeholder="0" value="<?= htmlspecialchars($labor['number_abortions'] ?? '') ?>">
                    </div>
                    <div class="anc-f anc-span-all">
                        <label class="form-label" for="risk_factors">Risk factors <span class="anc-grp-hint">obstetric, medical or social — printed on the Labour Care Guide</span></label>
                        <textarea class="form-control autosave" id="risk_factors" data-field="risk_factors" rows="2"
                            placeholder="e.g. previous stillbirth, anaemia, hypertension, adolescent pregnancy"><?= htmlspecialchars(trim($labor['risk_factors'] ?? '')) ?></textarea>
                    </div>
                    <div class="anc-f">
                        <label class="form-label" for="lastborn_dob">Last-born date of birth</label>
                        <input type="date" id="lastborn_dob" name="lastborn_dob" class="form-control autosave"
                            data-field="lastborn_dob" value="<?= htmlspecialchars($labor['lastborn_dob'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const dischargeSelect = document.getElementById('vaginal_discharge');
        const specifyGroup = document.getElementById('specify_discharge_group');
        if (!dischargeSelect || !specifyGroup) return;
        function toggleSpecify() {
            specifyGroup.style.display = (dischargeSelect.value === 'Yes') ? '' : 'none';
        }
        toggleSpecify();
        dischargeSelect.addEventListener('change', toggleSpecify);
    });
    </script>
    <script>
    function refreshVitals() {
        const patientId = "<?= $patient_id ?>";
        const btn = document.querySelector("#vitalSignsCard .mat-refresh");
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Refreshing…'; }
        const show = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = (v !== undefined && v !== null && String(v).trim() !== '') ? v : '—'; };
        fetch('../labour-guide/get_vital_signs.php?pid=' + patientId)
            .then(res => res.json())
            .then(data => {
                if (!data.success) { console.warn('Vitals: ' + (data.error || 'Unknown')); return; }
                show('weight', data.weight);
                show('bpSystolic', data.systolic);
                show('bpDiastolic', data.diastolic);
                show('height', data.height);
                show('heartRate', data.heart_rate);
                if (data.temperature !== undefined) show('temperature', data.temperature);
            })
            .catch(err => console.error("Error fetching vitals:", err))
            .finally(() => { if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh'; } });
    }
    refreshVitals();
    // 6 Oct: the admission date used to be SHOWN as today but never saved until the nurse
    // touched it, so the Fiche du Maternité printed "Admitted —" for a woman whose form said
    // 06/10/2026. When the record has no admission date, the default is saved on first load.
    document.addEventListener('DOMContentLoaded', function () {
        var a = document.getElementById('admission_date');
        if (a && a.dataset.defaulted === '1' && a.value) setTimeout(function () { a.dispatchEvent(new Event('blur', { bubbles: true })); }, 900);
    });
    </script>
</div>
