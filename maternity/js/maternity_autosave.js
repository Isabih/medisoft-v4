(function() {
  const entryIdEl = document.getElementById('entry_id');
  const saveBadge = document.getElementById('saveBadge');
  const toastsEl = document.getElementById('toastContainer');

  // 🔗 Endpoint (same folder as index.php)
  const ENDPOINT = new URL('../labour-guide/save_field_maternity.php', window.location.href).toString();

  const LABELS = {
    patient_id: 'Patient ID',
    mother_id: 'Mother ID',
    mother_name: 'Mother name',
    admission_date: 'Admission date',
    postnatal: 'Postnatal',
    anc_number: 'ANC number',
    facility: 'Facility',
    dob: 'Date of birth',
    hcp_id: 'HCP ID',
    age: 'Age',
    practitioner_name: 'Practitioner name',
    hof_id: 'HOF ID',
    hof_name: 'HOF name',
    district: 'District',
    sector: 'Sector',
    cell: 'Cell',
    village: 'Village',
    area: 'Area',
    asm: 'ASM',
    lpm: 'LPM',
    gestity: 'Gestity',
    edd: 'EDD',
    parity: 'Parity',
    foetus: 'Foetus',
    gestational_age_weeks: 'Gestational age (weeks)',
    hiv_status_admission: 'HIV status (admission)',
    hiv_status_partner: 'HIV status (partner)',
    number_c_section: 'Number of C-section',
    pregnancy_terms: 'Pregnancy terms',
    lastborn_dob: 'Lastborn DOB',
    vaginal_discharge: 'Vaginal discharge',
    number_premature: 'Number of premature',
    number_still_births: 'Number of still births',
    number_abortions: 'Number of abortions'
  };

  // 🔔 Toast notification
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
    const t = new bootstrap.Toast(wrap, { delay: 2200 });
    t.show();
    wrap.addEventListener('hidden.bs.toast', () => wrap.remove());
  }

  const showSavedBadge = () => {
    saveBadge.classList.add('show');
    setTimeout(() => saveBadge.classList.remove('show'), 700);
  };

  // 💾 Save single field
  async function saveField(field, value, prettyValue = null) {
    const form = new FormData();
    const pid = document.getElementById('patient_id')?.value || '';
    form.append('patient_id', pid);
    form.append('id', entryIdEl.value);
    form.append('field', field);
    form.append('value', value);

    try {
      const res = await fetch(ENDPOINT, { method: 'POST', body: form });
      if (!res.ok) {
        const text = await res.text();
        showToast(`Save failed (${res.status}): ${text.slice(0, 120)}…`, 'danger');
        return;
      }

      const data = await res.json().catch(() => null);
      if (!data) {
        showToast(`Invalid JSON response`, 'danger');
        return;
      }

      if (data.ok) {
        if (data.id && !entryIdEl.value) entryIdEl.value = data.id;
        const label = LABELS[field] || field;
        const opText = data.op === 'insert' ? 'inserted' : 'updated';
        const vText = prettyValue ?? value;
        const suffix = (vText !== '' && vText != null) ? ` → <strong>${vText}</strong>` : '';
        showToast(`${label} ${opText} for record #${data.id}${suffix ? ' ' + suffix : ''}`, 'success');
        showSavedBadge();
      } else {
        showToast(`Save failed: ${data.error || 'Unknown error'}`, 'danger');
      }
    } catch (err) {
      showToast(`Network error: ${err.message}`, 'danger');
    }
  }

  // 🖊️ Text/date/number/time → blur event
  document.querySelectorAll('.autosave').forEach(el => {
    el.addEventListener('blur', e => {
      const field = e.target.dataset.field;
      if (!field) return;
      saveField(field, e.target.value);
    });
  });

  // ✅ Checkboxes → change event
  document.querySelectorAll('.autocheck').forEach(el => {
    el.addEventListener('change', e => {
      const field = e.target.dataset.field;
      if (!field) return;
      const checked = e.target.checked ? '1' : '';
      saveField(field, checked, e.target.checked ? 'Yes' : 'No');
    });
  });

})();
