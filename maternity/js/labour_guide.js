	(function() {
		const entryIdEl = document.getElementById('entry_id');
		const saveBadge = document.getElementById('saveBadge');
		const toastsEl = document.getElementById('toastContainer');

		// Endpoint: in same folder as index.php
		const ENDPOINT = new URL('../labour-guide/save_field.php', window.location.href).toString();

		const LABELS = {
      patient_id: 'Patient ID',
      mother_id: 'mother ID',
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
			const form = new FormData();
			form.append('id', entryIdEl.value);
			form.append('patient_id', document.getElementById('patient_id').value); // 🔑 add this
			form.append('field', field);
			form.append('fosaid', fosaid);
			form.append('value', value);

			let res, text, data;
			try {
				res = await fetch(ENDPOINT, {
					method: 'POST',
					body: form
				});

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
				if (data.id && !entryIdEl.value) entryIdEl.value = data.id;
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


		// Checkboxes → change (send Yes/No)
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