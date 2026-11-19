(() => {
  // Basic helper for POST JSON
  async function postJSON(url, payload) {
    const r = await fetch(url, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(payload)
    });
    return r.json();
  }

  // PATIENT DETAILS
  const pdForm = document.getElementById('formPatientDetails');
  if (pdForm) {
    pdForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!pdForm.checkValidity()) { pdForm.classList.add('was-validated'); return; }
      const data = Object.fromEntries(new FormData(pdForm).entries());
      data.invoiced = pdForm.querySelector('[name="invoiced"]').checked ? 1:0;
      data.accompanied_by_partner = data.accompanied_by_partner ? Number(data.accompanied_by_partner) : 0;

      await postJSON(`${ANC.base}/patient_details.php?client_id=${ANC.clientId}`, data);
      location.reload();
    });

    document.querySelectorAll('.btn-del-pd').forEach(btn => {
      btn.addEventListener('click', async () => {
        const tr = btn.closest('tr'); const id = tr.dataset.id;
        if (!confirm('Delete this record?')) return;
        await fetch(`${ANC.base}/patient_details.php?client_id=${ANC.clientId}&id=${id}`, { method:'DELETE' });
        location.reload();
      });
    });

    document.querySelectorAll('.btn-edit-pd').forEach(btn => {
      btn.addEventListener('click', () => {
        const tr = btn.closest('tr');
        pdForm.anc_patient_details_id.value = tr.dataset.id;
        // You could fetch by id; for demo, read from cells quickly (ok if order stable).
        pdForm.visit_date.value = tr.children[0].textContent.trim();
        pdForm.gravida.value = tr.children[1].textContent.trim();
        pdForm.abortions.value = tr.children[2].textContent.trim();
        pdForm.lmp_date.value = tr.children[3].textContent.trim();
        pdForm.edd_date.value = tr.children[4].textContent.trim();
        // The rest could be fetched via GET by id in a real edit modal.
      });
    });
  }

  // CONSULTATION HEADER
  const consForm = document.getElementById('formConsultation');
  if (consForm) {
    consForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!consForm.checkValidity()) { consForm.classList.add('was-validated'); return; }
      const data = Object.fromEntries(new FormData(consForm).entries());
      if (data.is_risky === '') delete data.is_risky;
      await postJSON(`${ANC.base}/consultation.php?client_id=${ANC.clientId}`, data);
      location.reload();
    });

    document.querySelectorAll('.btn-del-cons').forEach(btn => {
      btn.addEventListener('click', async () => {
        const tr = btn.closest('tr'); const id = tr.dataset.id;
        if (!confirm('Delete this consultation?')) return;
        await fetch(`${ANC.base}/consultation.php?client_id=${ANC.clientId}&id=${id}`, { method:'DELETE' });
        location.reload();
      });
    });

    document.querySelectorAll('.btn-edit-cons').forEach(btn => {
      btn.addEventListener('click', () => {
        const tr = btn.closest('tr');
        consForm.anc_consultation_id.value = tr.dataset.id;
        consForm.visit_date.value = tr.children[0].textContent.trim();
        consForm.practitioner_name.value = tr.children[1].textContent.trim();
        consForm.catchment_area.value = tr.children[2].textContent.trim();
        const risky = tr.children[3].textContent.trim();
        consForm.is_risky.value = risky === 'Yes' ? '1' : (risky === 'No' ? '0' : '');
        consForm.comment.value = tr.children[4].textContent.trim();
      });
    });
  }

  // GENERAL INFO
  const giForm = document.getElementById('formGeneralInfo');
  if (giForm) {
    giForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!giForm.checkValidity()) { giForm.classList.add('was-validated'); return; }
      const fd = new FormData(giForm);
      const entries = Object.fromEntries(fd.entries());
      // Multi select torch
      entries['torch_screening'] = fd.getAll('torch_screening[]');
      await postJSON(`${ANC.base}/general_info.php?client_id=${ANC.clientId}`, entries);
      location.reload();
    });

    document.querySelectorAll('.btn-del-gi').forEach(btn => {
      btn.addEventListener('click', async () => {
        const tr = btn.closest('tr'); const id = tr.dataset.id;
        if (!confirm('Delete this record?')) return;
        await fetch(`${ANC.base}/general_info.php?client_id=${ANC.clientId}&id=${id}`, { method:'DELETE' });
        location.reload();
      });
    });

    // For brevity: implement edit via fetching by id if needed
  }

  // INVESTIGATIONS (Woman form example)
  const loFormW = document.getElementById('formLabOrdersWoman');
  if (loFormW) {
    loFormW.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!loFormW.checkValidity()) { loFormW.classList.add('was-validated'); return; }
      const data = Object.fromEntries(new FormData(loFormW).entries());
      data.is_billable = loFormW.querySelector('[name="is_billable"]').checked ? 1:0;
      data.test_requested = loFormW.querySelector('[name="test_requested"]').checked ? 1:0;
      data.invoiced = loFormW.querySelector('[name="invoiced"]').checked ? 1:0;
      await postJSON(`${ANC.base}/investigations.php?client_id=${ANC.clientId}`, data);
      location.reload();
    });

    document.querySelectorAll('#tblLabOrdersWoman .btn-del-lo').forEach(btn => {
      btn.addEventListener('click', async () => {
        const tr = btn.closest('tr'); const id = tr.dataset.id;
        if (!confirm('Delete this lab order?')) return;
        await fetch(`${ANC.base}/investigations.php?client_id=${ANC.clientId}&id=${id}`, { method:'DELETE' });
        location.reload();
      });
    });
  }
})();
