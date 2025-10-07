<?php
// labour_table.php

error_reporting(1 | 0);
ini_set('display_errors', '1');

// Read as string; don't cast to int
$patient_id = isset($_GET['client_id']) ? trim((string)$_GET['client_id']) : '';

// Optional: normalize whitespace
if ($patient_id === null) $patient_id = '';

include __DIR__ . '/../link2.php';

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM labour_care_entries ORDER BY id DESC LIMIT 25")->fetchAll();
?>
<!doctype html>
<html lang="en">

<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<title>WHO Labour Care Guide – Auto-save (on blur)</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		.form-section-title {
			font-weight: 600;
			margin-top: 1rem;
			border-left: 4px solid #0d6efd;
			padding-left: .5rem;
		}
		.save-badge { opacity: 0; transition: opacity .25s; font-size: .85rem }
		.save-badge.show { opacity: 1 }
		.toast-container { position: fixed; top: 12px; right: 12px; z-index: 1080; }
	</style>
</head>
=======
<div class="container-fluid py-4">

<body class="bg-light">
	<div class="container py-4">
		<h1 class="h4 mb-3">WHO Labour Care Guide – Rwanda (Auto-save on blur)</h1>

		<!-- Hidden current entry id (set after first insert) -->
		<input type="hidden" id="entry_id" value="">

		<div class="card mb-4">
			<div class="card-header d-flex align-items-center justify-content-between">
				<span>Data Entry (auto-saves when a field loses focus)</span>
				<span id="saveBadge" class="badge text-bg-success save-badge">Saved</span>
			</div>
			<div class="card-body">
				<div class="row g-3">

					<!-- Top info -->
					<div class="col-md-3">
						<label class="form-label">Patient ID</label>

						<!-- hidden value used by JS when saving other fields -->
						<input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">

						<!-- NOW autosaves like other fields -->
						<input
							class="form-control autosave"
							id="patient_id_display"
							data-field="patient_id"
							type="text"
							value="<?= htmlspecialchars($patient_id) ?>"
							placeholder="E.g. hospital ID">
					</div>

					<div class="col-md-3">
						<label class="form-label">Ruptured membranes (Date)</label>
						<input class="form-control autosave" data-field="ruptured_membranes_date" type="date">
					</div>
					<div class="col-md-2">
						<label class="form-label">Time</label>
						<input class="form-control autosave" data-field="time_of_entry" type="time">
						<!-- you kept this as-is; no data-field here (fine) -->
						<input class="form-control autosave" id="fosaid" type="text" value="512">
					</div>

					<div class="col-md-3">
						<label class="form-label">Labour onset</label>
						<input class="form-control autosave" data-field="labour_onset" type="text"
							placeholder="e.g., spontaneous">
					</div>
					<div class="col-md-3">
						<label class="form-label">Active labour diagnosis (Date)</label>
						<input class="form-control autosave" data-field="active_labour_date" type="date">
					</div>
					<div class="col-md-2">
						<label class="form-label">Gravida</label>
						<input class="form-control autosave" data-field="gravida" type="number" min="0">
					</div>
					<div class="col-md-2">
						<label class="form-label">Para</label>
						<input class="form-control autosave" data-field="para" type="number" min="0">
					</div>
					<div class="col-md-2">
						<label class="form-label">Live children</label>
						<input class="form-control autosave" data-field="live_children" type="number" min="0">
					</div>
					<div class="col-md-2">
						<label class="form-label">Abortions</label>
						<input class="form-control autosave" data-field="abortions" type="number" min="0">
					</div>
					<div class="col-md-2">
						<label class="form-label">Stillbirths</label>
						<input class="form-control autosave" data-field="stillbirths" type="number" min="0">
					</div>

					<div class="col-12 form-section-title">Supportive Care</div>
					<div class="col-md-2">
						<div class="form-check mt-2">
							<input class="form-check-input autochek" data-field="companions" type="checkbox"
								id="companions">
							<label class="form-check-label" for="companions">Companions</label>
						</div>
					</div>
					<div class="col-md-2">
						<div class="form-check mt-2">
							<input class="form-check-input autochek" data-field="pain_relief" type="checkbox"
								id="pain_relief">
							<label class="form-check-label" for="pain_relief">Pain relief</label>
						</div>
					</div>
					<div class="col-md-2">
						<div class="form-check mt-2">
							<input class="form-check-input autochek" data-field="oral_fluid" type="checkbox"
								id="oral_fluid">
							<label class="form-check-label" for="oral_fluid">Oral fluid</label>
						</div>
					</div>
					<div class="col-md-2">
						<label class="form-label">Posture</label>
						<input class="form-control autosave" data-field="posture" type="text" placeholder="SP, etc.">
					</div>

					<div class="col-12 form-section-title">Baby</div>
					<div class="col-md-2"><label class="form-label">Baseline FHR</label><input
							class="form-control autosave" data-field="baseline_fhr" type="text"
							placeholder="<110, ≥160"></div>
					<div class="col-md-2"><label class="form-label">FHR acc/dec</label><input
							class="form-control autosave" data-field="fhr_accdec" type="text" placeholder="L"></div>
					<div class="col-md-2"><label class="form-label">Amniotic fluid</label><input
							class="form-control autosave" data-field="amniotic_fluid" type="text" placeholder="M+++, B">
					</div>
					<div class="col-md-2"><label class="form-label">Fetal position</label><input
							class="form-control autosave" data-field="fetal_position" type="text" placeholder="P, T">
					</div>
					<div class="col-md-2"><label class="form-label">Caput</label><input class="form-control autosave"
							data-field="caput" type="text" placeholder="+++"></div>
					<div class="col-md-2"><label class="form-label">Moulding</label><input class="form-control autosave"
							data-field="moulding" type="text" placeholder="+++"></div>

					<div class="col-12 form-section-title">Woman</div>
					<div class="col-md-2"><label class="form-label">Pulse</label><input class="form-control autosave"
							data-field="pulse" type="text" placeholder="<60, ≥129"></div>
					<div class="col-md-2"><label class="form-label">Respirations</label><input
							class="form-control autosave" data-field="respirations" type="text" placeholder="<12, ≥29">
					</div>
					<div class="col-md-2"><label class="form-label">Systolic BP</label><input
							class="form-control autosave" data-field="systolic_bp" type="text" placeholder="<80, ≥129">
					</div>
					<div class="col-md-2"><label class="form-label">Diastolic BP</label><input
							class="form-control autosave" data-field="diastolic_bp" type="text" placeholder="≥90"></div>
					<div class="col-md-2"><label class="form-label">Temperature</label><input
							class="form-control autosave" data-field="temperature" type="text"
							placeholder="<35.0, ≥37.5"></div>
					<div class="col-md-2"><label class="form-label">Urine (findings)</label><input
							class="form-control autosave" data-field="urine_findings" type="text"
							placeholder="P++, A++"></div>
					<div class="col-md-2"><label class="form-label">Urine volume</label><input
							class="form-control autosave" data-field="urine_volume" type="text" placeholder="<30 mL/hr">
					</div>

					<div class="col-12 form-section-title">Contractions</div>
					<div class="col-md-3"><label class="form-label">Contractions / 10 min</label><input
							class="form-control autosave" data-field="contractions_10min" type="text"
							placeholder="≤2, >5"></div>
					<div class="col-md-3"><label class="form-label">Duration (s)</label><input
							class="form-control autosave" data-field="contraction_duration" type="text"
							placeholder="<29, >60"></div>

					<div class="col-12 form-section-title">Medications</div>
					<div class="col-md-3"><label class="form-label">Oxytocin (U/h, drops/min)</label><input
							class="form-control autosave" data-field="oxytocin" type="text"></div>
					<div class="col-md-3"><label class="form-label">Medicine</label><input class="form-control autosave"
							data-field="medicine" type="text"></div>
					<div class="col-md-3"><label class="form-label">IV fluids</label><input
							class="form-control autosave" data-field="iv_fluids" type="text"></div>

					<div class="col-12 form-section-title">Assessment & Plan</div>
					<div class="col-md-6">
						<label class="form-label">Assessment</label>
						<textarea class="form-control autosave" data-field="assessment" rows="3"></textarea>
					</div>
					<div class="col-md-6">
						<label class="form-label">Plan</label>
						<textarea class="form-control autosave" data-field="plan" rows="3"></textarea>
					</div>

					<div class="col-12">
						<label class="form-label">Notes</label>
						<textarea class="form-control autosave" data-field="notes" rows="2"></textarea>
					</div>

					<!-- no submit button -->
				</div>
			</div>
		</div>

				<!-- Top info -->
				<div class="col-md-3">
					<label class="form-label">Patient ID</label>
					<!-- <input class="form-control autosave" data-field="patient_id" type="text" value="<?= htmlspecialchars($patient_id) ?>" placeholder="E.g. hospital ID"> -->
					<input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
					<input class="form-control" type="text" value="<?= htmlspecialchars($patient_id) ?>" disabled>
				</div>
				<div class="col-md-3">
					<label class="form-label">Ruptured membranes (Date)</label>
					<input class="form-control autosave" data-field="ruptured_membranes_date" type="date" value="<?= htmlspecialchars($labor['ruptured_membranes_date'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Time</label>
					<input class="form-control autosave" data-field="time_of_entry" type="time" value="<?= htmlspecialchars($labor['time_of_entry'] ?? '') ?>">
					<input class="form-control autosave" id="fosaid" type="hidden" value="512">
				</div>

				<div class="col-md-3">
					<label class="form-label">Labour onset</label>
					<input class="form-control autosave" data-field="labour_onset" type="text"
						placeholder="e.g., spontaneous" value="<?= htmlspecialchars($labor['labour_onset'] ?? '') ?>">
				</div>
				<div class="col-md-3">
					<label class="form-label">Active labour diagnosis (Date)</label>
					<input class="form-control autosave" data-field="active_labour_date" type="date" value="<?= htmlspecialchars($labor['active_labour_date'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Gravida</label>
					<input class="form-control autosave" data-field="gravida" type="number" min="0"
						value="<?= htmlspecialchars($labor['gravida'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Para</label>
					<input class="form-control autosave" data-field="para" type="number" min="0" value="<?= htmlspecialchars($labor['para'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Live children</label>
					<input class="form-control autosave" data-field="live_children" type="number" min="0"
						value="<?= htmlspecialchars($labor['live_children'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Abortions</label>
					<input class="form-control autosave" data-field="abortions" type="number" min="0"
						value="<?= htmlspecialchars($labor['abortions'] ?? '') ?>">
				</div>
				<div class="col-md-2">
					<label class="form-label">Stillbirths</label>
					<input class="form-control autosave" data-field="stillbirths" type="number" min="0"
						value="<?= htmlspecialchars($labor['stillbirths'] ?? '') ?>">
				</div>

				<div class="col-12 form-section-title">Supportive Care</div>
				<div class="col-md-2">
					<div class="form-check mt-2">
						<input class="form-check-input autochek" data-field="companions" type="checkbox"
							id="companions" <?= (isset($labor['companions']) && $labor['companions']) ? 'checked' : '' ?>>
						<label class="form-check-label" for="companions">Companions</label>
					</div>
				</div>
				<div class="col-md-2">
					<div class="form-check mt-2">
						<input class="form-check-input autochek" data-field="pain_relief" type="checkbox"
							id="pain_relief" <?= (isset($labor['pain_relief']) && $labor['pain_relief']) ? 'checked' : '' ?>>
						<label class="form-check-label" for="pain_relief">Pain relief</label>
					</div>
				</div>
				<div class="col-md-2">
					<div class="form-check mt-2">
						<input class="form-check-input autochek" data-field="oral_fluid" type="checkbox"
							id="oral_fluid">
						<label class="form-check-label" for="oral_fluid">Oral fluid</label>
					</div>
				</div>
				<div class="col-md-2">
					<label class="form-label">Posture</label>
					<input class="form-control autosave" data-field="posture" type="text" placeholder="SP, etc.">
				</div>

				<div class="col-12 form-section-title">Baby</div>
				<div class="col-md-2"><label class="form-label">Baseline FHR</label><input
						class="form-control autosave" data-field="baseline_fhr" type="text"
						placeholder="<110, ≥160" value="<?= htmlspecialchars($labor['baseline_fhr'] ?? '') ?>"></div>
				<div class="col-md-2"><label class="form-label">FHR acc/dec</label><input
						class="form-control autosave" data-field="fhr_accdec" type="text" placeholder="L"
						value="<?= htmlspecialchars($labor['fhr_accdec'] ?? '') ?>"></div>
				<div class="col-md-2"><label class="form-label">Amniotic fluid</label><input
						class="form-control autosave" data-field="amniotic_fluid" type="text" placeholder="M+++, B"
						value="<?= htmlspecialchars($labor['amniotic_fluid'] ?? '') ?>">
				</div>
				<div class="col-md-2"><label class="form-label">Fetal position</label><input
						class="form-control autosave" data-field="fetal_position" type="text" placeholder="P, T" value="<?= htmlspecialchars($labor['fetal_position'] ?? '') ?>">
				</div>
				<div class="col-md-2"><label class="form-label">Caput</label><input class="form-control autosave"
						data-field="caput" type="text" placeholder="+++"
						value="<?= htmlspecialchars($labor['caput'] ?? '') ?>"></div>

				<div class="col-md-2"><label class="form-label">Moulding</label><input class="form-control autosave"
						data-field="moulding" type="text" placeholder="+++"
						value="<?= htmlspecialchars($labor['moulding'] ?? '') ?>"></div>

				<div class="col-12 form-section-title">Woman</div>
				<div class="col-md-2"><label class="form-label">Pulse</label><input class="form-control autosave"
						data-field="pulse" type="text" placeholder="<60, ≥129"
						value="<?= htmlspecialchars($labor['pulse'] ?? '') ?>"></div>
				<div class="col-md-2"><label class="form-label">Respirations</label><input
						class="form-control autosave" data-field="respirations" type="text" placeholder="<12, ≥29"
						value="<?= htmlspecialchars($labor['respirations'] ?? '') ?>">
				</div>
				<div class="col-md-2"><label class="form-label">Systolic BP</label><input
						class="form-control autosave" data-field="systolic_bp" type="text" placeholder="<80, ≥129"
						value="<?= htmlspecialchars($labor['systolic_bp'] ?? '') ?>">
				</div>
				<div class="col-md-2"><label class="form-label">Diastolic BP</label><input
						class="form-control autosave" data-field="diastolic_bp" type="text" placeholder="≥90"
						value="<?= htmlspecialchars($labor['diastolic_bp'] ?? '') ?>"></div>
				<div class="col-md-2"><label class="form-label">Temperature</label><input
						class="form-control autosave" data-field="temperature" type="text"
						placeholder="<35.0, ≥37.5" value="<?= htmlspecialchars($labor['temperature'] ?? '') ?>"></div>
				<div class="col-md-2"><label class="form-label">Urine (findings)</label><input
						class="form-control autosave" data-field="urine_findings" type="text"
						placeholder="P++, A++" value="<?= htmlspecialchars($labor['urine_findings'] ?? '') ?>"></div>
				<div class="col-md-2"><label class="form-label">Urine volume</label><input
						class="form-control autosave" data-field="urine_volume" type="text" placeholder="<30 mL/hr"
						value="<?= htmlspecialchars($labor['urine_volume'] ?? '') ?>">
				</div>

				<div class="col-12 form-section-title">Contractions</div>
				<div class="col-md-3"><label class="form-label">Contractions / 10 min</label><input
						class="form-control autosave" data-field="contractions_10min" type="text"
						placeholder="≤2, >5" value="<?= htmlspecialchars($labor['contractions_10min'] ?? '') ?>"></div>
				<div class="col-md-3"><label class="form-label">Duration (s)</label><input
						class="form-control autosave" data-field="contraction_duration" type="text"
						placeholder="<29, >60" value="<?= htmlspecialchars($labor['contractions_duration'] ?? '') ?>"></div>

				<div class="col-12 form-section-title">Medications</div>
				<div class="col-md-3"><label class="form-label">Oxytocin (U/h, drops/min)</label><input
						class="form-control autosave" data-field="oxytocin" type="text"
						value="<?= htmlspecialchars($labor['oxytocin'] ?? '') ?>"></div>
				<div class="col-md-3">
					<label class="form-label">Medicine</label>
					<input class="form-control autosave"
						data-field="medicine" type="text" value="<?= htmlspecialchars($labor['medicine'] ?? '') ?>">
				</div>
				<div class="col-md-3"><label class="form-label">IV fluids</label>
					<input class="form-control autosave" data-field="iv_fluids" type="text" value="<?= htmlspecialchars($labor['iv_fluids'] ?? '') ?>">
				</div>

				<div class="col-12 form-section-title">Assessment & Plan</div>
				<div class="col-md-6">
					<label class="form-label">Assessment</label>
					<textarea class="form-control autosave" data-field="assessment" rows="3">
						<?= htmlspecialchars($labor['assessment'] ?? '') ?>
					</textarea>
				</div>
				<div class="col-md-6">
					<label class="form-label">Plan</label>
					<textarea class="form-control autosave" data-field="plan" rows="3">
						<?= htmlspecialchars($labor['plan'] ?? '') ?>
					</textarea>
				</div>


				<div class="col-12">
					<label class="form-label">Notes</label>

					<textarea class="form-control autosave" data-field="notes" rows="3">
						<?= htmlspecialchars($labor['notes'] ?? '') ?>
					</textarea>
				</div>

				<!-- no submit button -->
				<div class="toast-container" id="toastContainer"></div>
			</div>
		</div>
	</div>

	<!-- Toasts -->
	<div class="toast-container" id="toastContainer"></div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		(function () {
			const entryIdEl = document.getElementById('entry_id');
			const saveBadge = document.getElementById('saveBadge');
			const toastsEl = document.getElementById('toastContainer');

			// Endpoint: in same folder as index.php
			const ENDPOINT = new URL('save_field.php', window.location.href).toString();

			const LABELS = {
				patient_id: 'Patient ID',
				patient_name: 'Name',
				ruptured_membranes_date: 'Ruptured membranes (Date)',
				time_of_entry: 'Time',
				fosaid: 'FOSA ID',
				labour_onset: 'Labour onset',
				active_labour_date: 'Active labour (Date)',
				gravida: 'Gravida',
				para: 'Para',
				live_children: 'Live children',
				abortions: 'Abortions',
				stillbirths: 'Stillbirths',
				companions: 'Companions',
				pain_relief: 'Pain relief',
				oral_fluid: 'Oral fluid',
				posture: 'Posture',
				baseline_fhr: 'Baseline FHR',
				fhr_accdec: 'FHR acc/dec',
				amniotic_fluid: 'Amniotic fluid',
				fetal_position: 'Fetal position',
				caput: 'Caput',
				moulding: 'Moulding',
				pulse: 'Pulse',
				respirations: 'Respirations',
				systolic_bp: 'Systolic BP',
				diastolic_bp: 'Diastolic BP',
				temperature: 'Temperature',
				urine_findings: 'Urine (findings)',
				urine_volume: 'Urine volume',
				contractions_10min: 'Contractions / 10 min',
				contraction_duration: 'Duration (s)',
				oxytocin: 'Oxytocin',
				medicine: 'Medicine',
				iv_fluids: 'IV fluids',
				assessment: 'Assessment',
				plan: 'Plan',
				notes: 'Notes'
			};

			function showToast(msg, variant = 'success') {
				const color = variant === 'success' ? 'text-bg-success' : (variant === 'warning' ? 'text-bg-warning' : 'text-bg-danger');
				const wrap = document.createElement('div');
				wrap.className = `toast ${color}`;
				wrap.innerHTML = `
	  <div class="d-flex">
		<div class="toast-body">${msg}</div>
		<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
	  </div>`;
				toastsEl.appendChild(wrap);
				const t = new bootstrap.Toast(wrap, {
					delay: 2200
				});
				t.show();
				wrap.addEventListener('hidden.bs.toast', () => wrap.remove());
			}

			const showSavedBadge = () => {
				saveBadge.classList.add('show');
				setTimeout(() => saveBadge.classList.remove('show'), 700);
			};

			async function saveField(fosaid, field, value, prettyValue = null) {
				const pidHiddenEl = document.getElementById('patient_id');
				const currentPid = (pidHiddenEl?.value ?? '').trim();

				// Build payload
				const form = new FormData();
				form.append('id', entryIdEl.value);

				// When saving patient_id itself, send the newly typed value;
				// otherwise send the hidden one (already established)
				const pidToSend = (field === 'patient_id') ? (value ?? '').trim() : currentPid;

				// If no patient id at all and we're not saving that field, block to avoid "missing patient ID"
				if (!pidToSend && field !== 'patient_id') {
					showToast('Save failed: Missing patient ID', 'danger');
					return;
				}

				form.append('patient_id', pidToSend);
				form.append('field', field);
				form.append('fosaid', fosaid);
				form.append('value', value);

				let res, text, data;
				try {
					res = await fetch(ENDPOINT, { method: 'POST', body: form });

					if (!res.ok) {
						text = await res.text();
						showToast(`Save failed (${res.status}): ${text.slice(0, 120)}…`, 'danger');
						return;
					}
					const ct = (res.headers.get('content-type') || '').toLowerCase();
					if (!ct.includes('application/json')) {
						text = await res.text();
						showToast(`Non-JSON response: ${text.slice(0, 120)}…`, 'danger');
						return;
					}
					data = await res.json();
				} catch (err) {
					showToast(`Network/parse error: ${err.message}`, 'danger');
					return;
				}

				if (data && data.ok) {
					// capture new inserted id
					if (data.id && !entryIdEl.value) entryIdEl.value = data.id;

					// if we just saved patient_id, mirror it into the hidden field so other fields can save
					if (field === 'patient_id') {
						pidHiddenEl.value = pidToSend;
					}

					const label = LABELS[field] || field;
					const opText = data.op === 'insert' ? 'inserted' : 'updated';
					const vText = (prettyValue ?? value);
					const suffix = (vText !== '' && vText != null) ? ` → <strong>${vText}</strong>` : '';
					showToast(`${label} ${opText} for record #${data.id}${suffix ? ' ' + suffix : ''}`, 'success');
					showSavedBadge();
				} else {
					showToast(`Save failed: ${data && data.error ? data.error : 'Unknown error'}`, 'danger');
				}
			}

			// Text/date/number/time → blur
			document.querySelectorAll('.autosave').forEach(el => {
				el.addEventListener('blur', e => {
					const field = e.target.dataset.field;
					if (!field) return;
					const fosaid = document.getElementById('fosaid')?.value || '';
					saveField(fosaid, field, e.target.value);
				});
			});

			// Checkboxes → change (send 1 / '')
			document.querySelectorAll('.autochek').forEach(el => {
				el.addEventListener('change', e => {
					const field = e.target.dataset.field;
					if (!field) return;
					const checked = e.target.checked ? '1' : '';
					const fosaid = document.getElementById('fosaid')?.value || '';
					saveField(fosaid, field, checked, e.target.checked ? 'Yes' : 'No');
				});
			});

		})();
	</script>
</body>

</html>
