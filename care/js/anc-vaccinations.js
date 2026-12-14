(() => {
  const $ = (s) => document.querySelector(s);
  const now = new Date();
  const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  let all = [];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const patientName = (r) => String(r.beneficiary || '').trim() || [r.given_name, r.family_name].filter(Boolean).join(' ') || `Patient ${r.patient_id}`;
  const apptDate = (r) => r.next_appointment || '';
  const isTd = (r) => /\b(TD|TETANUS|TETANOS|VAT)\b/i.test(`${r.vaccine || ''} ${r.dosage || ''}`);
  const plusDays = (d, n) => { const x = new Date(`${d}T12:00:00`); x.setDate(x.getDate() + n); return `${x.getFullYear()}-${String(x.getMonth()+1).padStart(2,'0')}-${String(x.getDate()).padStart(2,'0')}`; };
  async function load() {
    const res = await fetch('api/anc_vaccinations.php?action=list', {credentials:'same-origin'});
    const data = await res.json();
    if (!res.ok || data.status !== 'success') throw new Error(data.message || 'Unable to load vaccinations');
    all = (data.rows || []).filter(isTd);
    render();
  }
  function filtered() {
    const from = $('#vacc-from').value, to = $('#vacc-to').value;
    return all.filter((r) => {
      const d = apptDate(r) || r.taken_on || '';
      return (!from || d >= from) && (!to || d <= to);
    });
  }
  function applyPeriod() {
    const period = $('#vacc-period').value;
    if (period === 'all') { $('#vacc-from').value = ''; $('#vacc-to').value = ''; return; }
    if (period === 'custom') return;
    let from = today, to = today;
    if (period === 'week') { const day = new Date(`${today}T12:00:00`).getDay(); from = plusDays(today, -((day + 6) % 7)); }
    else if (period === 'month') from = `${today.slice(0, 8)}01`;
    else if (period === '30') from = plusDays(today, -29);
    $('#vacc-from').value = from; $('#vacc-to').value = to;
  }
  const inTodayQueue = (r) => apptDate(r) === today;
  const isMissed = (r) => apptDate(r) && apptDate(r) < today && (r.taken_on || '') < apptDate(r);
  function renderBars(rows) {
    const counts = ['TD1','TD2','TD3','TD4','TD5','Full completed'].map((dose) => [dose, rows.filter((r) => r.dosage === dose).length]);
    const max = Math.max(1, ...counts.map((x) => x[1]));
    $('#vacc-chart').innerHTML = counts.map(([label, n]) => `<div class="vacc-bar-row"><span>${esc(label)}</span><div><i style="width:${Math.max(n ? 5 : 0, n / max * 100)}%"></i></div><b>${n}</b></div>`).join('');
    const appts = [['Upcoming', rows.filter((r) => apptDate(r) > today).length], ['Today', rows.filter(inTodayQueue).length], ['Missed', rows.filter(isMissed).length]];
    $('#vacc-appt-chart').innerHTML = appts.map(([label, n]) => `<div class="vacc-stat-bar"><b>${n}</b><span>${label}</span></div>`).join('');
  }
  function render() {
    const rows = filtered();
    const todayQueue = rows.filter(inTodayQueue);
    const missed = rows.filter(isMissed);
    const vaccinatedToday = rows.filter((r) => r.taken_on === today);
    $('#vacc-kpis').innerHTML = [
      ['Today queue', todayQueue.length, 'Appointments due today'],
      ['Missed', missed.length, 'Past appointment date'],
      ['Vaccinated today', vaccinatedToday.length, 'Dose recorded today'],
      ['Register', all.length, 'TD vaccination records'],
    ].map(([label, n, sub]) => `<article class="vacc-kpi"><span>${label}</span><strong>${n}</strong><small>${sub}</small></article>`).join('');
    renderBars(rows);
    $('#vacc-today').innerHTML = renderTable(todayQueue, false);
    $('#vacc-missed').innerHTML = renderTable(missed, true);
    $('#vacc-body').innerHTML = rows.length ? rows.map((r) => {
      const next = apptDate(r);
      const status = r.taken_on === today ? 'Vaccinated today' : isMissed(r) ? 'Missed' : next === today ? 'Due today' : next ? 'Upcoming' : 'No appointment';
      return `<tr><td>${esc(patientName(r))}</td><td>${esc(r.patient_id)}</td><td>${esc(r.tel || 'No phone')}</td><td>${esc(r.vaccine)}</td><td><b>${esc(r.dosage)}</b></td><td>${esc(r.taken_on)}</td><td><input type="date" value="${esc(next)}" data-appt="${r.anc_vaccination_id}" aria-label="Next appointment for ${esc(patientName(r))}"></td><td><span class="vacc-status">${status}</span></td><td><a href="../cpn/cpn.php?service=2&amp;client_id=${encodeURIComponent(r.patient_id)}" class="vacc-open">Open ANC record</a></td></tr>`;
    }).join('') : '<tr><td colspan="9" class="vacc-empty">No vaccination records match this date range.</td></tr>';
  }
  function renderTable(rows, missed) {
    return rows.length ? `<div class="vacc-mini-list">${rows.slice(0, 8).map((r) => `<a href="../cpn/cpn.php?service=2&amp;client_id=${encodeURIComponent(r.patient_id)}"><b>${esc(patientName(r))}</b><span>${esc(r.dosage)} · ${missed ? 'Due ' + esc(apptDate(r)) : 'Booked today'}</span></a>`).join('')}</div>` : '<p class="vacc-muted">None</p>';
  }
  document.addEventListener('change', async (e) => {
    if (e.target.id === 'vacc-from' || e.target.id === 'vacc-to') { $('#vacc-period').value = 'custom'; render(); return; }
    if (e.target.id === 'vacc-period') { applyPeriod(); render(); return; }
    if (!e.target.matches('[data-appt]')) return;
    const input = e.target;
    input.disabled = true;
    try {
      const res = await fetch('api/anc_vaccinations.php?action=reschedule', {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:input.dataset.appt,date:input.value})});
      const data = await res.json();
      if (!res.ok || data.status !== 'success') throw new Error(data.message || 'Could not save appointment');
      const row = all.find((r) => String(r.anc_vaccination_id) === input.dataset.appt);
      if (row) row.next_appointment = input.value;
      render();
    } catch (err) { alert(err.message); input.disabled = false; }
  });
  $('#vacc-refresh').addEventListener('click', () => load().catch((e) => { $('#vacc-error').textContent = e.message; }));
  $('#vacc-apply').addEventListener('click', () => { $('#vacc-period').value = 'custom'; render(); });
  $('#vacc-export').addEventListener('click', () => {
    const exportRows = filtered().map((r) => ({
      'Patient Name': patientName(r), 'Patient ID': r.patient_id, 'Phone Number': r.tel || '',
      'Vaccine': r.vaccine || '', 'Dosage': r.dosage || '', 'Date Taken': r.taken_on || '',
      'Next Appointment': apptDate(r), 'Status': r.taken_on === today ? 'Vaccinated today' : isMissed(r) ? 'Missed' : apptDate(r) === today ? 'Due today' : apptDate(r) ? 'Upcoming' : 'No appointment',
      'Practitioner': r.practitioner_name || '', 'Health Center': r.company || '',
    }));
    if (!window.XLSX) { $('#vacc-error').textContent = 'Excel export is unavailable because the spreadsheet library did not load.'; return; }
    const sheet = XLSX.utils.json_to_sheet(exportRows);
    const book = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(book, sheet, 'Vaccination Register');
    XLSX.writeFile(book, `TD_Vaccination_Register_${today}.xlsx`);
  });
  load().catch((e) => { $('#vacc-error').textContent = e.message; });
})();
