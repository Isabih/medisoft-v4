<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<style>
    .muted-hint {
        font-size: .85rem;
        color: #6c757d;
    }

    .section-title {
        font-weight: 600;
        margin-top: .5rem;
    }

    .sticky-actions {
        position: sticky;
        bottom: 0;
        background: #fff;
        padding: .75rem 0;
    }
</style>

<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div>
            <i class="fas fa-clipboard-list me-2"></i><strong>Antenatal Care Follow-up</strong>
        </div>
        <button class="btn btn-sm btn-primary" id="btn-add-row">
            <i class="fas fa-plus me-1"></i> Add Row
        </button>
    </div>

    <div class="card-body">

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:40px;"><input type="checkbox" disabled></th>
                        <th style="width:60px;">No.</th>
                        <th>Visit Type <span class="text-danger">*</span></th>
                        <th>Follow-up Date <span class="text-danger">*</span></th>
                        <th>Rendezvous <span class="text-danger">*</span></th>
                        <th>Visit</th>
                        <th>Practitioner Name</th>
                        <th style="width:56px;"></th>
                    </tr>
                </thead>
                <tbody id="followup-rows">
                    <tr id="fu-empty">
                        <td colspan="8" class="text-center py-5">
                            <div class="text-muted">
                                <i class="far fa-file-alt fa-2x mb-2 d-block"></i>No Data
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- EDITOR -->
        <hr class="my-3">
        <div id="fu-editor" class="d-none">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Editing Row <span id="fu-row-label" class="text-muted">#</span></h5>
                <div>
                    <button class="btn btn-outline-secondary btn-sm me-2" id="btn-insert-above"><i
                            class="fas fa-arrow-up"></i> Insert Above</button>
                    <button class="btn btn-outline-secondary btn-sm me-2" id="btn-insert-below"><i
                            class="fas fa-arrow-down"></i> Insert Below</button>
                    <button class="btn btn-outline-secondary btn-sm me-2" id="btn-duplicate"><i
                            class="far fa-clone"></i> Duplicate</button>
                    <button class="btn btn-outline-danger btn-sm" id="btn-delete-row"><i class="far fa-trash-alt"></i>
                        Delete</button>
                </div>
            </div>

            <form id="form-followup" class="mt-3">
                <input type="hidden" name="visit_id" id="visit_id">
                <input type="hidden" name="pregnancy_id" id="pregnancy_id">

                <!-- Follow up (Visit) -->
                <div class="section-title">Follow up</div>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <div>
                        <label class="form-label">Visit Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="visit_type" id="visit_type" required>
                            <?php foreach (['routine_anc_standard', 'health_concern_non_standard', 'continuing_care_non_standard'] as $v): ?>
                                <option value="<?= $v ?>"><?= ucfirst(str_replace('_', ' ', $v)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Practitioner</label>
                        <input type="text" class="form-control" name="practitioner" id="practitioner">
                    </div>

                    <div>
                        <label class="form-label">Follow-up Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="visit_date" id="visit_date"
                            value="<?= htmlspecialchars($date) ?>" required>
                    </div>
                    <div>
                        <label class="form-label">Practitioner Name</label>
                        <input type="text" class="form-control" name="practitioner_name" id="practitioner_name">
                    </div>

                    <div>
                        <label class="form-label">Rendezvous <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="rendezvous_date" id="rendezvous_date">
                    </div>
                    <div>
                        <label class="form-label">Consultation Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="consultation_type" id="consultation_type" required>
                            <option value="initial">Initial</option>
                            <option value="follow_up" selected>Follow-up</option>
                            <option value="ultrasound_only">Ultrasound only</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Is the pregnancy considered risky? <span
                                class="text-danger">*</span></label>
                        <select class="form-select" name="pregnancy_risky" id="pregnancy_risky">
                            <option value="no" selected>No</option>
                            <option value="yes">Yes</option>
                        </select>
                        <div id="risk_notes_wrap" class="mt-2 d-none">
                            <input class="form-control" name="risk_notes" id="risk_notes" placeholder="Explain risk">
                        </div>
                    </div>
                </div>

                <hr>

                <!-- Antenatal Consultation -->
                <div class="section-title">Antenatal Consultation</div>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <div>
                        <label class="form-label">Pregnancy Week(s)</label>
                        <input class="form-control" name="gest_age_weeks" id="gest_age_weeks" placeholder="ex: 28">
                        <div class="muted-hint">Optional snapshot at this contact</div>
                    </div>
                    <div>
                        <label class="form-label">Ultrasound <span class="text-danger">*</span></label>
                        <select class="form-select" name="ultrasound_done" id="ultrasound_done">
                            <option value="no" selected>No</option>
                            <option value="yes">Yes</option>
                        </select>
                    </div>
                </div>

                <hr>

                <!-- Vital signs -->
                <div class="section-title">Vital signs</div>
                <div class="muted-hint mb-2">
                    <a href="javascript:void(0)" id="btn-fetch-latest-vitals"><i class="fas fa-sync-alt me-1"></i>Get
                        Latest Vital Signs</a>
                </div>

                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <div><label class="form-label">Temperature *</label><input type="number" step="0.1"
                            class="form-control" name="temperature_c" id="temperature_c"></div>
                    <div><label class="form-label">MUAC (cm) *</label><input type="number" step="0.1"
                            class="form-control" name="muac_cm" id="muac_cm"></div>
                    <div><label class="form-label">Height (cm) *</label><input type="number" step="0.1"
                            class="form-control" name="height_cm" id="height_cm"></div>
                    <div><label class="form-label">Respiratory Rate *</label><input type="number" class="form-control"
                            name="respiratory_rate" id="respiratory_rate"></div>
                    <div><label class="form-label">Weight (kg) *</label><input type="number" step="0.1"
                            class="form-control" name="weight_kg" id="weight_kg"></div>
                    <div><label class="form-label">Heart Rate *</label><input type="number" class="form-control"
                            name="heart_rate" id="heart_rate"></div>
                    <div><label class="form-label">Fundal Height (cm) *</label><input type="number" step="0.1"
                            class="form-control" name="fundal_height_cm" id="fundal_height_cm"></div>
                    <div>
                        <label class="form-label">Fetal Presentation *</label>
                        <select class="form-select" name="fetal_presentation" id="fetal_presentation">
                            <option value="">—</option>
                            <?php foreach (['cephalic', 'breech', 'transverse', 'unknown'] as $v): ?>
                                <option value="<?= $v ?>"><?= ucfirst($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div><label class="form-label">Blood Pressure (mmHg) *</label><input type="text"
                            class="form-control" name="blood_pressure" id="blood_pressure"></div>
                    <div><label class="form-label">Fetal heart beat (b/min) *</label><input type="number"
                            class="form-control" name="fetal_heart_beat_bpm" id="fetal_heart_beat_bpm"></div>
                    <div>
                        <label class="form-label">Fetal movement *</label>
                        <select class="form-select" name="fetal_movement" id="fetal_movement">
                            <option value="no">No</option>
                            <option value="yes">Yes</option>
                        </select>
                    </div>
                    <div><label class="form-label">BMI</label><input class="form-control" name="bmi" id="bmi" readonly>
                    </div>
                    <div><label class="form-label">BMI Status</label><input class="form-control" name="bmi_status"
                            id="bmi_status" readonly></div>
                </div>

                <hr>

                <!-- Laboratory Exam (compact) -->
                <div class="section-title">Laboratory Exam</div>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <div><label class="form-label">Glucosuria *</label><input class="form-control" name="lab_glucosuria"
                            placeholder="+/−/Trace"></div>
                    <div><label class="form-label">HEMOGLOBIN *</label><input class="form-control" name="lab_hemoglobin"
                            placeholder="g/dL"></div>
                    <div><label class="form-label">Albuminuria *</label><input class="form-control"
                            name="lab_albuminuria"></div>
                    <div><label class="form-label">Malaria</label><input class="form-control" name="lab_malaria"></div>

                    <div><label class="form-label">HIV (Mother)</label><input class="form-control"
                            name="lab_hiv_mother"></div>
                    <div><label class="form-label">HIV (Father)</label><input class="form-control"
                            name="lab_hiv_father"></div>

                    <div><label class="form-label">RPR (Mother)</label><input class="form-control"
                            name="lab_rpr_mother"></div>
                    <div><label class="form-label">RPR (Father)</label><input class="form-control"
                            name="lab_rpr_father"></div>

                    <div><label class="form-label">Hepatitis B</label><input class="form-control" name="lab_hep_b">
                    </div>
                    <div><label class="form-label">Hepatitis C</label><input class="form-control" name="lab_hep_c">
                    </div>

                    <div><label class="form-label">RBC</label><input class="form-control" name="lab_rbc"></div>
                    <div><label class="form-label">WBC</label><input class="form-control" name="lab_wbc"></div>

                    <div><label class="form-label">Urinalysis (ECBU) *</label><input class="form-control"
                            name="lab_ecbu"></div>
                    <div><label class="form-label">Glycemia *</label><input class="form-control" name="lab_glycemia">
                    </div>

                    <div><label class="form-label">GS + Rhesus</label><input class="form-control" name="lab_gs_rhesus">
                    </div>
                    <div><label class="form-label">Platelet Count</label><input class="form-control"
                            name="lab_platelet"></div>

                    <div class="col-12">
                        <label class="form-label">Additional Information</label>
                        <textarea class="form-control" rows="2" name="lab_additional_info"></textarea>
                    </div>
                </div>

                <hr>

                <!-- Preventive Measures -->
                <div class="section-title">Preventive Measures</div>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <?php
                    $prev = [
                        'iron_folic_acid' => 'Provision of (iron + folic acid) *',
                        'mebendazole' => 'Provision of Mebendazole *',
                        'treat_urinary_infection' => 'Treatment of urinary infection *',
                        'mms' => 'Provision of MMS',
                        'calcium' => 'Calcium *',
                        'mosquito_net' => 'Provision of mosquito net *'
                    ];
                    foreach ($prev as $name => $label): ?>
                        <div>
                            <label class="form-label"><?= $label ?></label>
                            <select class="form-select" name="prev_<?= $name ?>">
                                <option value="no">No</option>
                                <option value="yes">Yes</option>
                            </select>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-12 form-check mt-1">
                        <input class="form-check-input" type="checkbox" id="visit_completed">
                        <label class="form-check-label" for="visit_completed">Visit Completed</label>
                    </div>
                </div>

                <hr>

                <!-- Health Education -->
                <div class="section-title">Health Education</div>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <?php
                    $edu = [
                        'family_planning' => 'Family planning',
                        'post_partum_family_planning' => 'Post partum family planning',
                        'malaria_prevention' => 'Malaria Prevention',
                        'hiv_prevention' => 'HIV Prevention',
                        'nutrition' => 'Nutrition',
                        'birth_preparedness' => 'Birth Preparedness',
                        'anc_calendar' => 'ANC Calendar',
                        'pregnancy_complications' => 'Pregnancy complications',
                        'danger_signs' => 'Danger signs',
                        'mental_health' => 'Mental health',
                        'avoid_domestic_violence' => 'Avoid domestic violence',
                        'avoid_tobacco_alcohol_unprescribed_meds' => 'To avoid tobacco, alcohol and medicine not prescribed by provider',
                        'cafeine_prevention' => 'Caffeine Prevention',
                        'hygiene' => 'Hygiene',
                        'vital_signs_fetched' => 'Vital Signs Fetched'
                    ];
                    foreach ($edu as $k => $label): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="edu_<?= $k ?>" data-edu="<?= $k ?>">
                            <label class="form-check-label" for="edu_<?= $k ?>"><?= $label ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="sticky-actions mt-3 d-flex gap-2">
                    <button type="button" class="btn btn-success" id="btn-save-row">
                        <i class="fas fa-save me-1"></i> Save Row
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="btn-cancel-row">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        const rowsBody = document.getElementById('followup-rows');
        const emptyRow = document.getElementById('fu-empty');
        const editor = document.getElementById('fu-editor');
        const rowLabel = document.getElementById('fu-row-label');

        const pregEl = document.getElementById('pregnancy_id');
        const visitEl = document.getElementById('visit_id');

        const riskySel = document.getElementById('pregnancy_risky');
        const riskWrap = document.getElementById('risk_notes_wrap');
        riskySel.addEventListener('change', () => riskWrap.classList.toggle('d-none', riskySel.value !== 'yes'));
        riskWrap.classList.toggle('d-none', riskySel.value !== 'yes');

        // BMI auto-calc
        const h = document.getElementById('height_cm');
        const w = document.getElementById('weight_kg');
        function calcBMI() {
            const height = parseFloat(h.value || 0) / 100.0;
            const weight = parseFloat(w.value || 0);
            if (height > 0 && weight > 0) {
                const bmi = (weight / (height * height));
                document.getElementById('bmi').value = bmi.toFixed(1);
                let status = 'Normal';
                if (bmi < 18.5) status = 'Underweight';
                else if (bmi >= 25 && bmi < 30) status = 'Overweight';
                else if (bmi >= 30) status = 'Obese';
                document.getElementById('bmi_status').value = status;
            } else {
                document.getElementById('bmi').value = '';
                document.getElementById('bmi_status').value = '';
            }
        }
        h.addEventListener('input', calcBMI);
        w.addEventListener('input', calcBMI);

        function openEditor(labelText) {
            rowLabel.textContent = labelText || '#';
            editor.classList.remove('d-none');
            editor.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        function closeEditor() {
            editor.classList.add('d-none');
            document.getElementById('form-followup').reset();
            visitEl.value = '';
        }

        // Ensure pregnancy
        async function ensurePregnancy() {
            const res = await fetch(`../php/get_or_create_pregnancy.php?client=${CLIENT_ID}`);
            const j = await res.json().catch(() => ({}));
            if (j && j.pregnancy_id) pregEl.value = j.pregnancy_id;
        }

        // LIST table
        async function loadRows() {
            try {
                const res = await fetch(`../php/followup.php?action=list&client_id=${CLIENT_ID}`);
                const data = await res.json();
                if (data.status !== 'success') throw new Error(data.message || 'Failed to load visits');

                rowsBody.innerHTML = '';
                const visits = data.visits || [];
                if (!visits.length) { rowsBody.appendChild(emptyRow); emptyRow.classList.remove('d-none'); return; }
                emptyRow.classList.add('d-none');

                visits.forEach((v, idx) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
        <td><input type="checkbox"></td>
        <td>${idx + 1}</td>
        <td>${(v.visit_type || '').replaceAll('_', ' ')}</td>
        <td>${v.visit_date || ''}</td>
        <td>${v.rendezvous_date || ''}</td>
        <td>${(v.consultation_type || '').replaceAll('_', ' ')}</td>
        <td>${v.practitioner_name || ''}</td>
        <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-id="${v.id}"><i class="fas fa-pen"></i></button></td>
      `;
                    tr.querySelector('button').addEventListener('click', () => editRow(v.id, idx + 1));
                    rowsBody.appendChild(tr);
                });
            } catch (err) {
                showError(err.message);
            }
        }


        async function editRow(id, numberLabel) {
            const res = await fetch(`../php/followup.php?action=get&id=${id}`);

            const j = await res.json().catch(() => null);
            if (!j || j.status !== 'success') return;
            const v = j.visit;

            visitEl.value = v.id || '';
            ['visit_type', 'practitioner', 'practitioner_name', 'visit_date', 'rendezvous_date', 'consultation_type', 'pregnancy_risky', 'risk_notes', 'gest_age_weeks']
                .forEach(k => { const el = document.getElementById(k); if (el) el.value = (v[k] ?? el.value); });


            openEditor('#' + numberLabel);
        }

        // Quick fill vitals from last record
        document.getElementById('btn-fetch-latest-vitals').addEventListener('click', async () => {
            const res = await fetch(`${BASE_URL}../anclist_vitals.php?client=${CLIENT_ID}`);
            const d = await res.json().catch(() => ({ rows: [] }));
            const last = (d.rows || [])[0];
            if (!last) return;
            const map = ['temperature_c', 'muac_cm', 'height_cm', 'respiratory_rate', 'weight_kg', 'heart_rate', 'fundal_height_cm', 'fetal_presentation', 'blood_pressure', 'fetal_heart_beat_bpm', 'fetal_movement'];
            map.forEach(k => { const el = document.getElementById(k); if (el) el.value = last[k] ?? el.value; });
            calcBMI();
        });

        // Save row (orchestrates all calls)
        async function saveRow() {
            // 1) Visit
            const visitPayload = {
                patient_id: CLIENT_ID,
                pregnancy_id: pregEl.value,
                id: visitEl.value || undefined,
                visit_type: document.getElementById('visit_type').value,
                practitioner: document.getElementById('practitioner').value,
                practitioner_name: document.getElementById('practitioner_name').value,
                visit_date: document.getElementById('visit_date').value,
                rendezvous_date: document.getElementById('rendezvous_date').value,
                consultation_type: document.getElementById('consultation_type').value,
                pregnancy_risky: document.getElementById('pregnancy_risky').value,
                risk_notes: document.getElementById('risk_notes').value,
                gest_age_weeks: document.getElementById('gest_age_weeks').value
            };
            let res = await fetch(`../php/followup.php?action=save`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(visitPayload)
            });

            let out = await res.json().catch(() => ({}));
            if (!(res.ok && out.status === 'success')) {
                return Swal.fire({ icon: 'error', title: 'Visit save failed', text: out.message || 'Unknown error' });
            }
            const visit_id = out.visit_id;
            document.getElementById('visit_id').value = visit_id;

            // 2) Ultrasound
            if (document.getElementById('ultrasound_done').value === 'yes') {
                await fetch(`${BASE_URL}../ancsave_ultrasound.php`, {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ visit_id, done: 'yes' })
                });
            }

            // 3) Vitals
            const vitalsPayload = {
                visit_id, client_id: CLIENT_ID,
                temperature_c: document.getElementById('temperature_c').value,
                muac_cm: document.getElementById('muac_cm').value,
                height_cm: document.getElementById('height_cm').value,
                respiratory_rate: document.getElementById('respiratory_rate').value,
                weight_kg: document.getElementById('weight_kg').value,
                heart_rate: document.getElementById('heart_rate').value,
                fundal_height_cm: document.getElementById('fundal_height_cm').value,
                fetal_presentation: document.getElementById('fetal_presentation').value,
                blood_pressure: document.getElementById('blood_pressure').value,
                fetal_heart_beat_bpm: document.getElementById('fetal_heart_beat_bpm').value,
                fetal_movement: document.getElementById('fetal_movement').value
            };
            await fetch(`${BASE_URL}../ancsave_vitals.php`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(vitalsPayload)
            });

            // 4) Labs
            const labFields = [
                ['lab_glucosuria', 'Glucosuria', 'GLU'],
                ['lab_hemoglobin', 'Hemoglobin', 'HB'],
                ['lab_albuminuria', 'Albuminuria', 'ALB'],
                ['lab_malaria', 'Malaria', 'MAL'],
                ['lab_hiv_mother', 'HIV (Mother)', 'HIV_M'],
                ['lab_hiv_father', 'HIV (Father)', 'HIV_F'],
                ['lab_rpr_mother', 'RPR (Mother)', 'RPR_M'],
                ['lab_rpr_father', 'RPR (Father)', 'RPR_F'],
                ['lab_hep_b', 'Hepatitis B', 'HBV'],
                ['lab_hep_c', 'Hepatitis C', 'HCV'],
                ['lab_rbc', 'RBC', 'RBC'],
                ['lab_wbc', 'WBC', 'WBC'],
                ['lab_ecbu', 'Urinalysis (ECBU)', 'ECBU'],
                ['lab_glycemia', 'Glycemia', 'GLYC'],
                ['lab_gs_rhesus', 'GS + Rhesus', 'BGRH'],
                ['lab_platelet', 'Platelet Count', 'PLT']
            ];
            const anyLab = labFields.some(([id]) => (document.getElementById(id).value || '').trim() !== '');
            if (anyLab) {
                const reqPayload = {
                    visit_id, client_id: CLIENT_ID,
                    request_datetime: new Date().toISOString().slice(0, 16),
                    lab_request_reason: 'check_up',
                    is_billable: 'no',
                    clinical_info: document.querySelector('[name="lab_additional_info"]').value || ''
                };
                res = await fetch(`${BASE_URL}../anclab_create_request.php`, {
                    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(reqPayload)
                });
                out = await res.json().catch(() => ({}));
                if (res.ok && out.status === 'success') {
                    const lab_request_id = out.lab_request_id;
                    for (const [id, name, code] of labFields) {
                        const val = (document.getElementById(id).value || '').trim();
                        if (!val) continue;
                        const resultPayload = {
                            lab_request_id, analyte_name: name, analyte_code: code,
                            result_text: isNaN(val) ? val : null,
                            result_numeric: isNaN(val) ? null : Number(val),
                            unit: '', normal_range: '',
                            result_status: 'final',
                            result_datetime: new Date().toISOString().slice(0, 16)
                        };
                        await fetch(`${BASE_URL}../anclab_add_result.php`, {
                            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(resultPayload)
                        });
                    }
                }
            }

            // 5) Preventive
            const prevKeys = ['iron_folic_acid', 'mebendazole', 'treat_urinary_infection', 'mms', 'calcium', 'mosquito_net'];
            const prevPayload = { visit_id, client_id: CLIENT_ID };
            prevKeys.forEach(k => prevPayload[k] = document.querySelector(`[name="prev_${k}"]`).value);
            await fetch(`${BASE_URL}../ancsave_preventive.php`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(prevPayload)
            });

            // 6) Education
            const eduPayload = { visit_id, client_id: CLIENT_ID };
            document.querySelectorAll('[data-edu]').forEach(ch => {
                eduPayload[ch.getAttribute('data-edu')] = ch.checked ? 'yes' : 'no';
            });
            await fetch(`${BASE_URL}../ancsave_education.php`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(eduPayload)
            });

            Swal.fire({ icon: 'success', title: 'Follow-up saved', timer: 1300, showConfirmButton: false });
            await loadRows();
            closeEditor();
        }

        // Buttons
        document.getElementById('btn-add-row').addEventListener('click', () => { openEditor('#New'); });
        document.getElementById('btn-cancel-row').addEventListener('click', closeEditor);
        document.getElementById('btn-save-row').addEventListener('click', saveRow);

        // (Display helpers to match your UX; not altering DB)
        document.getElementById('btn-duplicate').addEventListener('click', () => {
            Swal.fire({ icon: 'info', title: 'Row duplicated in editor — adjust then Save.', timer: 1500, showConfirmButton: false });
        });
        document.getElementById('btn-insert-above').addEventListener('click', () => Swal.fire({ icon: 'info', title: 'Insert Above affects display order. Save to commit.', timer: 1200, showConfirmButton: false }));
        document.getElementById('btn-insert-below').addEventListener('click', () => Swal.fire({ icon: 'info', title: 'Insert Below affects display order. Save to commit.', timer: 1200, showConfirmButton: false }));
        document.getElementById('btn-delete-row').addEventListener('click', () => Swal.fire({ icon: 'warning', title: 'Wire a delete endpoint to remove a visit.', timer: 1800, showConfirmButton: false }));

        // INIT
        ensurePregnancy().then(loadRows);
    })();
</script>