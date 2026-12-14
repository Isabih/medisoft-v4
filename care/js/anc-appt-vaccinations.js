(() => {
  const body = document.querySelector('#ap-vax-body');
  if (!body) return;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const isTd = (r) => /\b(TD|TETANUS|TETANOS|VAT)\b/i.test(`${r.vaccine || ''} ${r.dosage || ''}`);
  let rows = [];
  function render() {
    const from = document.querySelector('#ap-vax-from').value, to = document.querySelector('#ap-vax-to').value;
    const filtered = rows.filter((r) => r.next_appointment && (!from || r.next_appointment >= from) && (!to || r.next_appointment <= to));
    body.innerHTML = filtered.length ? filtered.map((r) => `<tr><td>${esc([r.given_name,r.family_name].filter(Boolean).join(' ') || `Patient ${r.patient_id}`)}</td><td>${esc(r.vaccine)}</td><td>${esc(r.dosage)}</td><td>${esc(r.taken_on)}</td><td>${esc(r.next_appointment)}</td><td><a href="../cpn/cpn.php?service=2&amp;client_id=${encodeURIComponent(r.patient_id)}">Open ANC record</a></td></tr>`).join('') : '<tr><td colspan="6">No TD vaccination appointments in this date range.</td></tr>';
  }
  ['#ap-vax-from','#ap-vax-to'].forEach((s) => document.querySelector(s).addEventListener('change', render));
  fetch('api/anc_vaccinations.php?action=list', {credentials:'same-origin'}).then((r) => r.json()).then((data) => {
    if (data.status !== 'success') throw new Error(data.message || 'Could not load vaccination appointments');
    rows = (data.rows || []).filter(isTd); render();
  }).catch((e) => { body.innerHTML = `<tr><td colspan="6">${esc(e.message)}</td></tr>`; });
})();
