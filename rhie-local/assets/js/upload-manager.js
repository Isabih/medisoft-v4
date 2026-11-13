(() => {
  const API = 'api/upload_manager_api.php';

  const els = {
    connBadge: document.getElementById('connBadge'),
    migrationWarn: document.getElementById('migrationWarn'),
    cTotal: document.getElementById('cTotal'),
    cUploaded: document.getElementById('cUploaded'),
    cAvgUpload: document.getElementById('cAvgUpload'),
    cMinMaxUpload: document.getElementById('cMinMaxUpload'),
    cPending: document.getElementById('cPending'),
    cError: document.getElementById('cError'),
    cDirty: document.getElementById('cDirty'),
    cReferrals: document.getElementById('cReferrals'),
    cStaged: document.getElementById('cStaged'),
    cNotStaged: document.getElementById('cNotStaged'),
    bridgeAlert: document.getElementById('bridgeAlert'),
    gapReasons: document.getElementById('gapReasons'),
    cLastOkAt: document.getElementById('cLastOkAt'),
    cLastOkMeta: document.getElementById('cLastOkMeta'),
    cLastOkAge: document.getElementById('cLastOkAge'),
    cardLastOk: document.getElementById('cardLastOk'),
    cLastFailAt: document.getElementById('cLastFailAt'),
    cLastFailMeta: document.getElementById('cLastFailMeta'),
    cLastFailAge: document.getElementById('cLastFailAge'),
    cardLastFail: document.getElementById('cardLastFail'),
    pausePill: document.getElementById('pausePill'),
    servicesList: document.getElementById('servicesList'),
    toolConsole: document.getElementById('toolConsole'),
    queueBody: document.getElementById('queueBody'),
    queuePager: document.getElementById('queuePager'),
    queuePageLabel: document.getElementById('queuePageLabel'),
    btnPagePrev: document.getElementById('btnPagePrev'),
    btnPageNext: document.getElementById('btnPageNext'),
    logBody: document.getElementById('logBody'),
    filterFrom: document.getElementById('filterFrom'),
    filterTo: document.getElementById('filterTo'),
    filterStatus: document.getElementById('filterStatus'),
    filterQ: document.getElementById('filterQ'),
    previewModal: document.getElementById('previewModal'),
    previewTitle: document.getElementById('previewTitle'),
    previewMeta: document.getElementById('previewMeta'),
    previewJson: document.getElementById('previewJson'),
    previewForm: document.getElementById('previewForm'),
    previewFormWrap: document.getElementById('previewFormWrap'),
    btnTabForm: document.getElementById('btnTabForm'),
    btnTabJson: document.getElementById('btnTabJson'),
    fixModal: document.getElementById('fixModal'),
    fixTitle: document.getElementById('fixTitle'),
    fixMeta: document.getElementById('fixMeta'),
    fixNext: document.getElementById('fixNext'),
    fixChecks: document.getElementById('fixChecks'),
    fixLinks: document.getElementById('fixLinks'),
    btnCloseFix: document.getElementById('btnCloseFix'),
    btnFixRefresh: document.getElementById('btnFixRefresh'),
    btnFixGenerate: document.getElementById('btnFixGenerate'),
  };

  let currentFixReferralId = null;

  function esc(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  async function api(action, opts = {}) {
    const method = opts.method || 'GET';
    let url = `${API}?action=${encodeURIComponent(action)}`;
    if (method === 'GET' && opts.params) {
      Object.entries(opts.params).forEach(([k, v]) => {
        if (v !== '' && v != null) url += `&${encodeURIComponent(k)}=${encodeURIComponent(v)}`;
      });
    }
    const init = { method, headers: {} };
    if (method === 'POST') {
      init.headers['Content-Type'] = 'application/json';
      init.body = JSON.stringify({ action, ...(opts.body || {}) });
    }
    let res;
    try {
      res = await fetch(url, init);
    } catch (e) {
      throw new Error('Network error: ' + (e && e.message ? e.message : e));
    }
    const text = await res.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch (e) {
      const snip = (text || '').replace(/\s+/g, ' ').slice(0, 180);
      throw new Error(
        `Bad API response (HTTP ${res.status}). Often Apache timeout while generate runs — click Refresh; rhie-sync may already be generating. ${snip}`
      );
    }
    if (!data.ok) {
      const detail = data.error
        || (data.data && (data.data.message || data.data.error))
        || 'Request failed';
      throw new Error(detail);
    }
    return data.data;
  }

  function showConsole(text) {
    els.toolConsole.hidden = false;
    els.toolConsole.textContent = text;
  }

  function statusClass(label) {
    const l = (label || '').toLowerCase();
    if (l.includes('not staged')) return 'not-staged';
    if (l.includes('resync')) return 'needs-resync';
    if (l.includes('upload')) return 'uploaded';
    if (l.includes('pending')) return 'pending';
    if (l.includes('error')) return 'error';
    return 'other';
  }

  function renderSummary(s) {
    els.cTotal.textContent = s.total ?? 0;
    els.cUploaded.textContent = s.uploaded ?? 0;
    if (els.cAvgUpload) els.cAvgUpload.textContent = s.avg_upload_label || '—';
    if (els.cMinMaxUpload) {
      els.cMinMaxUpload.textContent = Number(s.upload_duration_sample || 0) > 0
        ? `${s.min_upload_label || '—'} / ${s.max_upload_label || '—'}`
        : '—';
    }
    els.cPending.textContent = s.pending ?? 0;
    els.cError.textContent = s.error ?? 0;
    els.cDirty.textContent = s.needs_resync ?? 0;
  }

  function renderBridge(bridge) {
    const b = bridge || {};
    els.cReferrals.textContent = b.referrals ?? 0;
    els.cStaged.textContent = b.staged ?? 0;
    els.cNotStaged.textContent = b.not_staged ?? 0;

    const referrals = Number(b.referrals || 0);
    const notStaged = Number(b.not_staged || 0);
    const staged = Number(b.staged || 0);
    const why = b.why_not_staged || {};

    if (referrals > 0 && notStaged > 0) {
      els.bridgeAlert.classList.remove('hidden');
      els.bridgeAlert.innerHTML = esc(
        `Transfers Dashboard has ${referrals} EMR referral(s) in this date range, but ${notStaged} are not staged as FULL_E_TRANSFER yet`
      ) + '. Those rows appear below as <strong>Not staged</strong> with the Cause column. Fix gaps (visit + diagnosis + vitals/complaint + real UPID + referral reason), then <strong>Run generate now</strong> / wait for rhie-sync, then Refresh.';
    } else if (referrals > 0 && staged > 0 && notStaged === 0) {
      els.bridgeAlert.classList.remove('hidden');
      els.bridgeAlert.textContent = `All ${referrals} EMR referral(s) in range are staged for HIE. Queue cards below are the upload status.`;
    } else {
      els.bridgeAlert.classList.add('hidden');
      els.bridgeAlert.textContent = '';
    }

    renderGapReasons(why, notStaged);
  }

  function renderGapReasons(why, notStaged) {
    if (!els.gapReasons) return;
    const labels = {
      ready_to_stage: 'Ready — will stage on next generate',
      no_visit_encounter: 'Missing VISIT_ENCOUNTER — run generate / sync first',
      no_same_day_visit: 'No same-day clinic visit (clientts) — open a visit on the referral date',
      no_same_day_diagnosis: 'No same-day diagnosis — add diagnostic before transfer can stage',
      no_same_day_vitals: 'No same-day vitals/complaint — add vitals (and complaint) on the referral date',
      missing_upid: 'Patient not in upid_patients — register / link UPID',
      placeholder_upid: 'Placeholder UPID (UP…) — register patient on HIE first',
      missing_referral_reason: 'Missing referral reason on the transfer form',
    };
    const parts = [];
    Object.keys(labels).forEach((key) => {
      const n = Number(why[key] || 0);
      if (n > 0) parts.push(`<li><strong>${n}</strong> — ${esc(labels[key])}</li>`);
    });
    // Surface unknown keys from the API so new gap codes still show.
    Object.keys(why || {}).forEach((key) => {
      if (labels[key]) return;
      const n = Number(why[key] || 0);
      if (n > 0) parts.push(`<li><strong>${n}</strong> — ${esc(key)}</li>`);
    });
    if (!parts.length || notStaged <= 0) {
      els.gapReasons.classList.add('hidden');
      els.gapReasons.innerHTML = '';
      return;
    }
    els.gapReasons.classList.remove('hidden');
    els.gapReasons.innerHTML = `<h3>Why not staged (${notStaged})</h3>`
      + `<p class="muted">Same patients are listed in the queue as <strong>Not staged</strong> with the Cause column so staff can collect matching clinical gaps.</p>`
      + `<ul>${parts.join('')}</ul>`;
  }

  function formatWhen(iso) {
    if (!iso) return '—';
    const d = new Date(String(iso).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(iso);
    return d.toLocaleString(undefined, {
      year: 'numeric', month: 'short', day: '2-digit',
      hour: '2-digit', minute: '2-digit',
    });
  }

  function ageLabel(iso) {
    if (!iso) return '';
    const d = new Date(String(iso).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return '';
    const sec = Math.max(0, Math.floor((Date.now() - d.getTime()) / 1000));
    if (sec < 60) return `${sec}s ago`;
    if (sec < 3600) return `${Math.floor(sec / 60)}m ago`;
    if (sec < 86400) return `${Math.floor(sec / 3600)}h ago`;
    return `${Math.floor(sec / 86400)}d ago`;
  }

  function hoursSince(iso) {
    if (!iso) return null;
    const d = new Date(String(iso).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return null;
    return (Date.now() - d.getTime()) / 3600000;
  }

  function renderUploadHealth(health) {
    const ok = health && health.last_success ? health.last_success : null;
    const fail = health && health.last_failure ? health.last_failure : null;

    if (ok) {
      els.cLastOkAt.textContent = formatWhen(ok.at);
      const bits = [
        ok.patient_name || null,
        ok.transfer_id ? `transfer ${ok.transfer_id}` : null,
        ok.visit_date ? `visit ${ok.visit_date}` : null,
        ok.sync_action || null,
      ].filter(Boolean);
      els.cLastOkMeta.textContent = bits.join(' · ') || (ok.encount_id || '');
      els.cLastOkAge.textContent = ageLabel(ok.at);
      const hrs = hoursSince(ok.at);
      els.cardLastOk.classList.toggle('fresh', hrs != null && hrs < 6);
      els.cardLastOk.classList.toggle('stale', hrs != null && hrs >= 6);
    } else {
      els.cLastOkAt.textContent = 'Never';
      els.cLastOkMeta.textContent = 'No successful FULL_E_TRANSFER upload yet';
      els.cLastOkAge.textContent = '';
      els.cardLastOk.classList.remove('fresh');
      els.cardLastOk.classList.add('stale');
    }

    if (fail) {
      els.cLastFailAt.textContent = formatWhen(fail.at);
      const err = (fail.error || '').trim();
      const short = err.length > 120 ? `${err.slice(0, 117)}…` : err;
      const bits = [
        fail.patient_name || null,
        fail.transfer_id ? `transfer ${fail.transfer_id}` : null,
        fail.http_status != null ? `HTTP ${fail.http_status}` : null,
        fail.sync_action || null,
        short || null,
      ].filter(Boolean);
      els.cLastFailMeta.textContent = bits.join(' · ') || 'Upload failed';
      els.cLastFailAge.textContent = ageLabel(fail.at);
      els.cardLastFail.classList.add('has-fail');
    } else {
      els.cLastFailAt.textContent = 'None';
      els.cLastFailMeta.textContent = 'No failed create/update logged';
      els.cLastFailAge.textContent = '';
      els.cardLastFail.classList.remove('has-fail');
    }
  }

  function renderServices(overview) {
    const hie = overview.hie || {};
    const conn = hie.connection_status || 'offline';
    els.connBadge.className = `um-badge ${conn}`;
    els.connBadge.textContent = `HIE: ${conn}${hie.latency_ms != null ? ` (${hie.latency_ms}ms)` : ''}`;

    const mig = overview.migration || {};
    els.migrationWarn.classList.toggle('hidden', !!(mig.sync_columns && mig.sync_log));

    if (overview.hie_paused) {
      els.pausePill.className = 'um-pill paused';
      els.pausePill.textContent = overview.pause_reason || 'Uploads paused';
    } else {
      els.pausePill.className = 'um-pill running';
      els.pausePill.textContent = 'Uploads active';
    }

    const services = overview.services || [];
    const aliveCount = services.filter((s) => s.process_alive).length;
    els.servicesList.innerHTML = (services.map((svc) => {
      const alive = !!svc.process_alive;
      const cls = alive ? 'alive' : 'dead';
      const via = svc.alive_via ? ` via ${esc(svc.alive_via)}` : '';
      return `<div class="um-svc ${cls}">
        <strong>${esc(svc.service)}</strong>
        <span class="muted">${esc(svc.state || '—')} · ${alive ? 'running' : 'STOPPED'}${via}
        ${svc.pid ? ` · pid ${esc(svc.pid)}` : ''}
        ${svc.uptime_seconds != null ? ` · up ${esc(svc.uptime_seconds)}s` : ''}</span>
        <div class="muted">${esc(svc.message || '')}</div>
      </div>`;
    }).join('') || '<div class="muted">No service status yet</div>')
      + (aliveCount === 0
        ? `<div class="um-alert um-alert-warn" style="margin-top:8px">All RHIE services are STOPPED — Not staged rows stay on “Missing VISIT_ENCOUNTER” until you click <strong>Start / restart all services</strong>, then <strong>Run generate now</strong>.</div>`
        : `<div class="muted" style="margin-top:6px">${aliveCount}/${services.length || 4} services running — transfer needs rhie-sync at minimum</div>`);
  }

  function todayYmd() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function renderQueue(items, bridge) {
    if (!items.length) {
      const from = els.filterFrom.value;
      const to = els.filterTo.value;
      const today = todayYmd();
      const referrals = Number((bridge && bridge.referrals) || 0);
      const notStaged = Number((bridge && bridge.not_staged) || 0);
      let msg = 'No transfers match filters';
      if (referrals > 0 && notStaged > 0) {
        msg = `${referrals} EMR referral(s) exist, but none are in the HIE queue yet. Use Run generate now (needs same-day visit + diagnosis + vitals).`;
      } else if (from === today && to === today) {
        msg = 'No FULL_E_TRANSFER rows for today. Try Last 30 days / All staged, or Run generate now if Transfers Dashboard shows referrals.';
      }
      els.queueBody.innerHTML = `<tr><td colspan="8">${esc(msg)}</td></tr>`;
      return;
    }
    els.queueBody.innerHTML = items.map((row) => {
      const unstaged = row.row_kind === 'unstaged_referral' || String(row.encount_id || '').startsWith('unstaged:');
      const id = esc(row.encount_id);
      const chip = statusClass(row.status_label);
      const durState = esc(row.upload_duration_state || '');
      const refId = esc(row.referral_id || '');
      const primaryFix = (row.fix_links || []).find((l) => l.primary) || (row.fix_links || [])[0];
      const actions = unstaged
        ? `<button type="button" class="um-btn sm primary" data-act="fix" data-id="${id}" data-ref="${refId}">View / Fix</button>
          ${primaryFix && primaryFix.url
            ? `<a class="um-btn sm" href="${esc(primaryFix.url)}" target="_blank" rel="noopener">Open to fix</a>`
            : ''}`
        : `<button type="button" class="um-btn sm" data-act="preview" data-id="${id}">Preview</button>
          <button type="button" class="um-btn sm primary" data-act="upload" data-id="${id}">Upload</button>
          <button type="button" class="um-btn sm" data-act="reset" data-id="${id}">Resync</button>
          <button type="button" class="um-btn sm" data-act="verify" data-id="${id}">Verify HIE</button>`;
      return `<tr class="${unstaged ? 'um-row-unstaged' : ''}">
        <td>${esc(row.visit_date)}</td>
        <td>
          <div>${esc(row.patient_name || '—')}</div>
          <div class="muted" style="color:var(--muted);font-size:0.75rem">${esc(row.upid || '')}${unstaged && row.referral_id ? ` · ref #${esc(row.referral_id)}` : ''}</div>
        </td>
        <td><code style="font-size:0.75rem">${esc(row.transfer_id || '—')}</code></td>
        <td><span class="status-chip ${chip}">${esc(row.status_label)}</span></td>
        <td><span class="um-duration ${durState}">${esc(row.upload_duration_label || '—')}</span></td>
        <td>${unstaged ? '—' : esc(row.rhie_last_sync_action || '—')}
          ${!unstaged && row.rhie_last_http_status != null ? `<div class="muted" style="color:var(--muted);font-size:0.72rem">HTTP ${esc(row.rhie_last_http_status)}</div>` : ''}
        </td>
        <td class="cause">${esc(row.cause || '')}</td>
        <td class="um-actions">${actions}</td>
      </tr>`;
    }).join('');
  }

  function renderLog(rows) {
    if (!rows.length) {
      els.logBody.innerHTML = '<tr><td colspan="6">No sync log yet (run migration + upload)</td></tr>';
      return;
    }
    els.logBody.innerHTML = rows.map((r) => `<tr>
      <td>${esc(r.created_at)}</td>
      <td><code style="font-size:0.7rem">${esc((r.encount_id || '').slice(0, 8))}…</code></td>
      <td>${esc(r.sync_action)}</td>
      <td>${esc(r.http_status ?? '—')}</td>
      <td>${Number(r.success) === 1 ? '✓' : '✗'}</td>
      <td class="cause">${esc(r.error_message || '')}</td>
    </tr>`).join('');
  }

  let queuePage = 1;
  const QUEUE_PAGE_SIZE = 25;

  function renderPager(list) {
    if (!els.queuePager) return;
    const total = Number(list.total || 0);
    const pages = Math.max(1, Number(list.pages || 1));
    const page = Math.max(1, Math.min(pages, Number(list.page || queuePage)));
    queuePage = page;
    els.queuePager.hidden = total <= QUEUE_PAGE_SIZE;
    if (els.queuePageLabel) {
      els.queuePageLabel.textContent = `Page ${page} / ${pages} · ${total} rows`;
    }
    if (els.btnPagePrev) els.btnPagePrev.disabled = page <= 1;
    if (els.btnPageNext) els.btnPageNext.disabled = page >= pages;
  }

  function reloadFromPageOne() {
    queuePage = 1;
    return loadAll();
  }

  let loadAllSeq = 0;   // typing searches fast: only the newest answer may draw
  async function loadAll() {
    const mySeq = ++loadAllSeq;
    const listParams = {
      status: els.filterStatus.value,
      from: els.filterFrom.value,
      to: els.filterTo.value,
      q: els.filterQ.value,
      limit: QUEUE_PAGE_SIZE,
      offset: (queuePage - 1) * QUEUE_PAGE_SIZE,
    };

    const list = await api('list', { params: listParams });
    if (mySeq !== loadAllSeq) return;
    renderSummary(list.summary || {});
    renderQueue(list.items || [], list.referral_bridge || {});
    renderPager(list);

    api('bridge', { params: { from: listParams.from, to: listParams.to } })
      .then((bridgeData) => {
        const bridge = bridgeData.referral_bridge || bridgeData || {};
        renderBridge(bridge);
        renderQueue(list.items || [], bridge);
      })
      .catch(() => {});

    Promise.all([
      api('overview'),
      api('sync_log', { params: { limit: 40 } }),
    ]).then(([overview, log]) => {
      renderUploadHealth(overview.upload_health || {});
      renderServices(overview);
      renderLiveAndLogs(overview);
      renderLog(log || []);
      return api('hie_ping').then((data) => {
        if (data && data.hie) {
          overview.hie = data.hie;
          renderServices(overview);
        }
      }).catch(() => {
        overview.hie = { connection_status: 'offline', reachable: false };
        renderServices(overview);
      });
    }).catch((e) => showConsole(e.message));
  }

  function renderLiveAndLogs(overview) {
    const live = overview.live_sync || {};
    const all = overview.summary_all_pending || {};
    const bits = [];
    if (live.display_status || live.phase) {
      bits.push(`Sync: ${live.display_status || live.phase}${live.alive ? '' : ' (stale?)'}`);
    }
    if (all.pending != null) {
      bits.push(`All-time FULL_E_TRANSFER pending: ${all.pending} · uploaded: ${all.uploaded || 0}`);
    }
    if (bits.length) {
      showConsole(bits.join('\n')
        + (overview.sync_tail ? `\n\n--- sync.log (tail) ---\n${overview.sync_tail}` : ''));
    }
  }

  function mark(on) {
    return on
      ? '<span class="xfer-radio on" aria-checked="true">●</span>'
      : '<span class="xfer-radio" aria-checked="false">○</span>';
  }

  function line(v, cls) {
    const t = String(v ?? '').trim();
    return `<span class="xfer-line${cls ? ` ${cls}` : ''}">${esc(t || '\u00a0')}</span>`;
  }

  function fullLine(v) {
    const t = String(v ?? '').trim();
    return `<div class="xfer-full">${esc(t || '\u00a0')}</div>`;
  }

  function providerLabel(form) {
    const name = String(form.provider_name || '').trim();
    const lic = String(form.provider_license || '').trim();
    if (!lic) return name;
    if (name.includes(lic)) return name;
    return `${name}(${lic})`;
  }

  function transportRadios(form) {
    const code = String(form.transport_code || '').toUpperCase();
    const label = String(form.transport_type || '').toLowerCase();
    const isAmb = code === 'AMBULANCE' || label.includes('ambulance');
    const isNa = code === 'NA' || code === 'NONE' || label === 'na' || label === 'n/a';
    const isOther = !isAmb && !isNa && (code !== '' || label !== '');
    const otherText = isOther ? (form.transport_type || 'Other') : '';
    return `
      ${mark(isAmb)} Ambulance
      ${mark(isOther)} Other (specify): ${line(otherText, 'sm')}
      ${mark(isNa)} NA
    `;
  }

  function insuranceRadios(form) {
    const code = String(form.insurance_code || '').toUpperCase();
    const label = String(form.insurance || '').toUpperCase();
    const hit = (keys) => keys.some((k) => code === k || label === k || label.includes(k));
    const isCbhi = hit(['CBHI']);
    const isRssb = hit(['RSSB']);
    const isMmi = hit(['MMI']);
    const isNone = hit(['NONE', 'NA', 'N/A']);
    const isOther = !isCbhi && !isRssb && !isMmi && !isNone && (code !== '' || label !== '');
    const otherText = isOther ? (form.insurance || '') : '';
    return `
      ${mark(isCbhi)} CBHI
      ${mark(isRssb)} RSSB
      ${mark(isMmi)} MMI
      ${mark(isOther)} Other (Specify): ${line(otherText, 'sm')}
      ${mark(isNone)} None
    `;
  }

  function qrBlock(form) {
    const payload = String(form.qr_code || form.transfer_id || '').trim();
    if (!payload) return '';
    const src = `https://api.qrserver.com/v1/create-qr-code/?size=120x120&margin=4&data=${encodeURIComponent(payload)}`;
    return `
      <div class="xfer-qr">
        <img src="${esc(src)}" alt="Transfer QR" width="110" height="110"
             onerror="this.style.display='none';this.nextElementSibling.hidden=false;">
        <div class="xfer-qr-fallback" hidden>${esc(form.transfer_id || payload.slice(0, 40))}</div>
      </div>
    `;
  }

  function renderTransferForm(f) {
    const form = f || {};
    const patientPhone = form.patient_phone || form.caregiver_phone || '';
    return `
      <div class="xfer-header">
        <div class="xfer-brand">
          <img class="xfer-seal" src="assets/img/moh.png" alt="Republic of Rwanda">
          <div>
            <div class="xfer-brand-title">REPUBLIC OF RWANDA</div>
            <div class="xfer-brand-sub">MINISTRY OF HEALTH</div>
          </div>
        </div>
        <div class="xfer-box">
          <div><span class="xfer-k">Province:</span> ${line(form.province)}</div>
          <div><span class="xfer-k">District:</span> ${line(form.district)}</div>
          <div><span class="xfer-k">Name of Hospital:</span> ${line(form.hospital, 'fill')}</div>
          <div><span class="xfer-k">Name of Referring Facility:</span> ${line(form.referring_facility, 'fill')}</div>
          <div><span class="xfer-k">Referring Unit:</span> ${line(form.referring_unit, 'fill')}</div>
          <div><span class="xfer-k">Receiving Clinician/Phone:</span> ${line(form.receiving_clinician_line, 'fill')}</div>
        </div>
      </div>

      <div class="xfer-title">EXTERNAL TRANSFER FORM</div>

      <div class="xfer-row">
        <span class="xfer-k">Client Name:</span> ${line(form.client_name, 'md')}
        <span class="xfer-k">Serial number in register/EMR ID:</span> ${line(form.upid, 'md')}
        <span class="xfer-k">Telephone:</span> ${line(patientPhone, 'sm')}
      </div>
      <div class="xfer-row">
        <span class="xfer-k">Age(DOB):</span> ${line(form.age_dob, 'sm')}
        <span class="xfer-k">Sex:</span> ${line(form.sex, 'xs')}
        <span class="xfer-k">Name of caregiver:</span> ${line(form.caregiver_name, 'md')}
        <span class="xfer-k">Telephone:</span> ${line(form.caregiver_phone, 'sm')}
      </div>
      <div class="xfer-row">
        <span class="xfer-k">District:</span> ${line(form.patient_district, 'sm')}
        <span class="xfer-k">Sector:</span> ${line(form.patient_sector, 'sm')}
        <span class="xfer-k">Cell:</span> ${line(form.patient_cell, 'sm')}
        <span class="xfer-k">Village:</span> ${line(form.patient_village, 'sm')}
      </div>

      <div class="xfer-row">
        <span class="xfer-k">Date and time of Admission:</span> ${line(form.admission_datetime, 'md')}
        <span class="xfer-k">Date and Time of decision to transfer:</span> ${line(form.decision_datetime, 'md')}
      </div>
      <div class="xfer-row">
        <span class="xfer-k">Receiving Facility:</span> ${line(form.receiving_facility, 'md')}
        <span class="xfer-k">Receiving Service:</span> ${line(form.receiving_service, 'sm')}
        <span class="xfer-k">Calling Time:</span> ${line(form.calling_time, 'sm')}
      </div>
      <div class="xfer-row">
        <span class="xfer-k">Staff contacted at receiving facility:</span> ${line(form.staff_contacted, 'md')}
        <span class="xfer-k">Phone:</span> ${line(form.staff_phone, 'sm')}
      </div>
      <div class="xfer-row">
        <span class="xfer-k">Type of transfer:</span>
        ${mark(form.is_emergency)} Emergency
        ${mark(form.is_non_emergency)} Not- Emergency
        ${mark(form.is_follow_up)} Follow up
      </div>
      <div class="xfer-row">
        <span class="xfer-k">If emergency:</span>
        <span class="xfer-k">Time ambulance called:</span> ${line(form.ambulance_call_time, 'sm')}
        <span class="xfer-k">Time of departure:</span> ${line(form.departure_time, 'sm')}
      </div>
      <div class="xfer-row xfer-stack">
        <span class="xfer-k">Reason for Transfer:</span>
        ${fullLine(form.reason)}
      </div>

      <div class="xfer-section-title">Significant Findings</div>
      <div class="xfer-row xfer-stack">
        <span class="xfer-k">Clinical Presentation:</span>
        ${fullLine(form.clinical_presentation)}
      </div>
      <div class="xfer-row xfer-stack">
        <span class="xfer-k">Vital Signs:</span>
        ${fullLine(form.vital_signs)}
      </div>
      <div class="xfer-row xfer-stack">
        <span class="xfer-k">Laboratory:</span>
        ${fullLine(form.lab_results)}
      </div>
      <div class="xfer-row xfer-stack">
        <span class="xfer-k">Others:</span>
        ${fullLine(form.others)}
      </div>
      <div class="xfer-row xfer-stack">
        <span class="xfer-k">Diagnosis:</span>
        ${fullLine(form.diagnosis)}
      </div>
      <div class="xfer-row xfer-stack">
        <span class="xfer-k">Procedures and Treatments:</span>
        ${fullLine(form.procedures_treatments)}
      </div>

      <div class="xfer-row">
        <span class="xfer-k">Type of Transportation:</span>
        ${transportRadios(form)}
      </div>
      <div class="xfer-row">
        <span class="xfer-k">Health insurance:</span>
        ${insuranceRadios(form)}
      </div>

      <div class="xfer-footer">
        <div class="xfer-provider">
          <div class="xfer-row">
            <span class="xfer-k">Referring Provider:</span> ${line(providerLabel(form), 'md')}
            <span class="xfer-k">Qualification:</span> ${line(form.provider_qualification, 'sm')}
          </div>
          <div class="xfer-row">
            <span class="xfer-k">Date:</span> ${line(form.provider_date, 'sm')}
            <span class="xfer-k">Time:</span> ${line(form.provider_time, 'xs')}
            <span class="xfer-k">Phone:</span> ${line(form.provider_phone, 'sm')}
          </div>
        </div>
        ${qrBlock(form)}
      </div>
    `;
  }

  function prereqLabel(pr) {
    if (!pr || !pr.found) return '';
    const bits = [
      pr.patient_uploaded ? 'Client registry ✓' : 'Client registry ✗',
      pr.visit_uploaded ? 'Visit ✓' : 'Visit ✗',
      pr.transfer_status === 1 ? 'Transfer ✓' : 'Transfer pending',
    ];
    return `<span class="um-prereq">${bits.map(esc).join(' · ')}</span>`;
  }

  function formHasData(form) {
    if (!form || typeof form !== 'object') return false;
    return Boolean(
      form.client_name || form.upid || form.diagnosis || form.reason
      || form.hospital || form.receiving_facility || form.transfer_id
    );
  }

  function showPreviewTab(tab) {
    const formTab = tab !== 'json';
    if (els.btnTabForm) els.btnTabForm.classList.toggle('active', formTab);
    if (els.btnTabJson) els.btnTabJson.classList.toggle('active', !formTab);
    if (els.previewFormWrap) els.previewFormWrap.hidden = !formTab;
    if (els.previewJson) els.previewJson.hidden = formTab;
  }

  async function openPreview(encountId) {
    els.previewTitle.textContent = 'Available Transfer Preview';
    els.previewMeta.textContent = 'Building…';
    els.previewJson.textContent = '';
    if (els.previewForm) els.previewForm.innerHTML = '';
    showPreviewTab('form');
    els.previewModal.hidden = false;
    try {
      const data = await api('preview', { params: { encount_id: encountId } });
      const sum = data.payload_summary || {};
      const form = data.form_view || {};
      const warn = Array.isArray(data.warnings) ? data.warnings : [];
      const errs = Array.isArray(data.errors) ? data.errors : [];
      els.previewMeta.innerHTML = `
        <span>Stage: <strong>${esc(data.stage || '—')}</strong></span>
        <span>Hash: <code>${esc((data.content_hash || '').slice(0, 12) || '—')}${data.content_hash ? '…' : ''}</code></span>
        <span>Patient: <strong>${esc(form.client_name || sum.subject || '—')}</strong></span>
        <span>Diagnosis: <strong>${esc((sum.diagnosis_displays || []).join(', ') || form.diagnosis || 'none')}</strong></span>
        ${prereqLabel(data.prerequisites)}
        ${warn.length ? `<span class="um-warn">${esc(warn.join('; '))}</span>` : ''}
        ${errs.length ? `<span class="um-err">${esc(errs.join('; '))}</span>` : ''}
      `;
      if (els.previewForm) {
        if (formHasData(form) || data.payload) {
          els.previewForm.innerHTML = renderTransferForm(form);
        } else {
          els.previewForm.innerHTML = `
            <div class="xfer-row" style="color:#b91c1c">
              Preview has no form data yet.
              ${errs.length ? esc(errs.join('; ')) : 'Check referral/visit staging for this transfer.'}
            </div>`;
        }
      }
      els.previewJson.textContent = JSON.stringify({
        success: data.success,
        stage: data.stage,
        errors: errs,
        warnings: warn,
        prerequisites: data.prerequisites || null,
        payload_summary: sum,
        payload: data.payload || null,
      }, null, 2);
      showPreviewTab('form');
    } catch (e) {
      els.previewMeta.textContent = e.message;
      if (els.previewForm) {
        els.previewForm.innerHTML = `<div class="xfer-row" style="color:#b91c1c">${esc(e.message)}</div>`;
      }
      showPreviewTab('form');
    }
  }

  function renderFixDetail(data) {
    if (!els.fixModal) return;
    currentFixReferralId = Number(data.referral_id || 0) || null;
    if (els.fixTitle) {
      els.fixTitle.textContent = `View / Fix · ${data.patient_name || 'Referral'} #${data.referral_id || ''}`;
    }
    if (els.fixMeta) {
      els.fixMeta.innerHTML = [
        `<strong>${esc(data.transfer_id || '—')}</strong>`,
        `UPID ${esc(data.upid || '—')}`,
        `visit ${esc(data.visit_date || '—')}`,
        `<span class="status-chip ${statusClass(data.status_label)}">${esc(data.status_label || 'Not staged')}</span>`,
      ].join(' · ');
    }
    if (els.fixNext) {
      els.fixNext.textContent = data.next_step || data.cause || '';
    }
    if (els.fixChecks) {
      const checks = data.checks || [];
      els.fixChecks.innerHTML = checks.map((c) => `
        <li class="${c.ok ? 'ok' : 'fail'}">
          <span class="um-fix-mark">${c.ok ? '✓' : '!'}</span>
          <div>
            <strong>${esc(c.label)}</strong>
            <div class="muted">${esc(c.detail || '')}</div>
            ${c.ok ? '' : `<div class="um-fix-hint">${esc(c.fix_hint || '')}</div>`}
          </div>
        </li>`).join('') || '<li class="muted">No checklist</li>';
    }
    if (els.fixLinks) {
      const links = data.fix_links || [];
      els.fixLinks.innerHTML = links.map((l) => `
        <a class="um-btn sm ${l.primary ? 'primary' : ''}" href="${esc(l.url)}" target="_blank" rel="noopener">${esc(l.label)}</a>
      `).join('');
    }
    els.fixModal.hidden = false;
  }

  async function openFix(referralId, encountId) {
    let id = Number(referralId || 0);
    if (!id && String(encountId || '').startsWith('unstaged:')) {
      id = Number(String(encountId).slice('unstaged:'.length));
    }
    if (!id) throw new Error('referral_id required');
    if (els.fixMeta) els.fixMeta.textContent = 'Loading checklist…';
    if (els.fixChecks) els.fixChecks.innerHTML = '';
    if (els.fixLinks) els.fixLinks.innerHTML = '';
    if (els.fixModal) els.fixModal.hidden = false;
    const data = await api('unstaged_fix', { params: { referral_id: id } });
    renderFixDetail(data);
  }

  els.queueBody.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('button[data-act]');
    if (!btn) return;
    const id = btn.getAttribute('data-id');
    const act = btn.getAttribute('data-act');
    btn.disabled = true;
    try {
      if (act === 'fix') {
        await openFix(btn.getAttribute('data-ref'), id);
      } else if (act === 'preview') {
        await openPreview(id);
      } else if (act === 'upload') {
        const data = await api('upload', { method: 'POST', body: { encount_id: id } });
        showConsole(JSON.stringify(data, null, 2));
        await loadAll();
      } else if (act === 'reset') {
        const data = await api('reset', { method: 'POST', body: { encount_id: id } });
        showConsole(JSON.stringify(data, null, 2));
        await loadAll();
      } else if (act === 'verify') {
        const data = await api('verify', { params: { encount_id: id } });
        showConsole(JSON.stringify({
          encount_id: data.encount_id,
          found_on_hie: data.found_on_hie,
          http_status: data.http_status,
        }, null, 2));
      }
    } catch (e) {
      showConsole('Error: ' + e.message);
    } finally {
      btn.disabled = false;
    }
  });

  if (els.btnCloseFix) {
    els.btnCloseFix.addEventListener('click', () => {
      if (els.fixModal) els.fixModal.hidden = true;
    });
  }
  if (els.fixModal) {
    els.fixModal.addEventListener('click', (ev) => {
      if (ev.target === els.fixModal) els.fixModal.hidden = true;
    });
  }
  if (els.btnFixRefresh) {
    els.btnFixRefresh.addEventListener('click', async () => {
      if (!currentFixReferralId) return;
      els.btnFixRefresh.disabled = true;
      try {
        await openFix(currentFixReferralId);
        await loadAll();
      } catch (e) {
        showConsole('Error: ' + e.message);
      } finally {
        els.btnFixRefresh.disabled = false;
      }
    });
  }
  if (els.btnFixGenerate) {
    els.btnFixGenerate.addEventListener('click', async () => {
      els.btnFixGenerate.disabled = true;
      try {
        await serviceAction('run_generate');
        if (currentFixReferralId) await openFix(currentFixReferralId);
        await loadAll();
      } catch (e) {
        showConsole('Error: ' + e.message);
      } finally {
        els.btnFixGenerate.disabled = false;
      }
    });
  }

  function formatServiceResult(data) {
    if (!data || typeof data !== 'object') return String(data);
    if (data.success === false && data.message) {
      return 'FAIL: ' + data.message;
    }
    if (data.message) {
      const bits = [data.message];
      if (data.pid) bits.push('pid ' + data.pid);
      if (data.method && data.method !== 'web_spawn') bits.push('(' + data.method + ')');
      return bits.join(' · ');
    }
    return JSON.stringify(data, null, 2);
  }

  async function serviceAction(service_action) {
    showConsole(`Running ${service_action}…`);
    const data = await api('service', { method: 'POST', body: { service_action } });
    if (service_action === 'status') {
      showConsole(formatStatusSummary(data));
    } else if (service_action === 'restart_sync' || service_action === 'start_sync') {
      showConsole(formatServiceResult(data));
    } else if (data.message && !data.tried) {
      showConsole(formatServiceResult(data));
    } else if (data.output) {
      showConsole((data.label || service_action) + ' exit=' + data.exit_code + '\n' + data.output);
    } else {
      showConsole(JSON.stringify(data, null, 2));
    }
    await loadAll();
  }

  function formatStatusSummary(data) {
    const lines = [];
    const bridge = data.referral_bridge || {};
    const why = bridge.why_not_staged || {};
    const services = data.services || [];
    const alive = services.filter((s) => s.process_alive).length;
    const sync = services.find((s) => s.service === 'rhie-sync') || {};

    lines.push(`HIE: ${(data.hie && data.hie.connection_status) || '?'} · ${alive}/${services.length} services alive`);
    lines.push(`EMR referrals today: ${bridge.referrals ?? 0} · staged: ${bridge.staged ?? 0} · not staged: ${bridge.not_staged ?? 0}`);
    if (Number(why.ready_to_stage || 0) > 0) {
      lines.push(`→ ${why.ready_to_stage} ready to stage — click “Run generate now” then “Upload pending now”`);
    }
    ['no_visit_encounter', 'no_same_day_visit', 'no_same_day_diagnosis', 'no_same_day_vitals', 'placeholder_upid'].forEach((k) => {
      if (Number(why[k] || 0) > 0) lines.push(`→ ${why[k]} blocked: ${k}`);
    });
    lines.push(`rhie-sync: ${sync.process_alive ? 'running' : 'STOPPED'} · ${sync.message || ''} · cycle ${sync.cycle || '?'}`);
    if (sync.last_cycle_results) {
      const fails = Object.entries(sync.last_cycle_results)
        .filter(([, r]) => r && r.ok === false && !r.skipped)
        .map(([name, r]) => `${name}(exit ${r.exit_code})`);
      if (fails.length) {
        lines.push('Last cycle failures: ' + fails.join(', '));
        if (fails.every((f) => f.includes('exit -1'))) {
          lines.push('Note: exit -1 was a status bug (fixed in latest code) — redeploy sync and restart services.');
        }
        if (fails.some((f) => f.includes('exit 66'))) {
          lines.push('exit 66 = flock cannot open lock file. On HC run:');
          lines.push('  sudo mkdir -p rhie-local/logs/locks && sudo chown -R $(ps -o user= -C httpd | head -1) rhie-local/logs');
          lines.push('  Set RHIE_LOCK_DIR=.../rhie-local/logs/locks in /etc/rhie/rhie.env (not /tmp)');
          lines.push('  Then: sudo ./allow-web-control.sh && Start / restart all services');
        }
      }
    }
    if (data.upload_health && data.upload_health.last_success) {
      lines.push(`Last FULL_E_TRANSFER upload: ${data.upload_health.last_success.at}`);
    }
    return lines.join('\n');
  }

  document.getElementById('btnRefresh').addEventListener('click', () => loadAll().catch((e) => showConsole(e.message)));
  document.getElementById('btnFilter').addEventListener('click', () => reloadFromPageOne().catch((e) => showConsole(e.message)));
  /* Search as you type: the queue is reloaded 0.4 s after the last keystroke (also when the box is cleared); Enter searches at once. */
  let filterQTimer = null;
  els.filterQ.addEventListener('input', () => {
    window.clearTimeout(filterQTimer);
    filterQTimer = window.setTimeout(() => reloadFromPageOne().catch((e) => showConsole(e.message)), 400);
  });
  els.filterQ.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      window.clearTimeout(filterQTimer);
      reloadFromPageOne().catch((er) => showConsole(er.message));
    }
  });
  if (els.btnPagePrev) {
    els.btnPagePrev.addEventListener('click', () => {
      if (queuePage > 1) {
        queuePage -= 1;
        loadAll().catch((e) => showConsole(e.message));
      }
    });
  }
  if (els.btnPageNext) {
    els.btnPageNext.addEventListener('click', () => {
      queuePage += 1;
      loadAll().catch((e) => showConsole(e.message));
    });
  }
  document.getElementById('btnRangeToday').addEventListener('click', () => {
    const t = todayYmd();
    els.filterFrom.value = t;
    els.filterTo.value = t;
    reloadFromPageOne().catch((e) => showConsole(e.message));
  });
  document.getElementById('btnRange30').addEventListener('click', () => {
    const to = new Date();
    const from = new Date();
    from.setDate(from.getDate() - 30);
    const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    els.filterFrom.value = ymd(from);
    els.filterTo.value = ymd(to);
    reloadFromPageOne().catch((e) => showConsole(e.message));
  });
  document.getElementById('btnRangePending').addEventListener('click', () => {
    els.filterFrom.value = '';
    els.filterTo.value = '';
    els.filterStatus.value = 'pending';
    reloadFromPageOne().catch((e) => showConsole(e.message));
  });
  document.getElementById('btnRangeAll').addEventListener('click', () => {
    els.filterFrom.value = '';
    els.filterTo.value = '';
    els.filterStatus.value = '';
    reloadFromPageOne().catch((e) => showConsole(e.message));
  });
  const notStagedCard = els.cNotStaged && els.cNotStaged.closest('.um-card');
  if (notStagedCard) {
    notStagedCard.style.cursor = 'pointer';
    notStagedCard.title = 'Show Not staged referrals with causes';
    notStagedCard.addEventListener('click', () => {
      els.filterStatus.value = 'not_staged';
      reloadFromPageOne().catch((e) => showConsole(e.message));
    });
  }
  document.getElementById('btnCheckStatus').addEventListener('click', () => serviceAction('status').catch((e) => showConsole(e.message)));
  document.getElementById('btnRestart').addEventListener('click', () => {
    if (confirm('Start / restart ALL RHIE services (sync + health + monitor + dashboard)?')) {
      serviceAction('start_sync').catch((e) => showConsole(e.message));
    }
  });
  document.getElementById('btnPause').addEventListener('click', () => serviceAction('pause').catch((e) => showConsole(e.message)));
  document.getElementById('btnResume').addEventListener('click', () => serviceAction('resume').catch((e) => showConsole(e.message)));
  document.getElementById('btnGenerate').addEventListener('click', () => serviceAction('run_generate').catch((e) => showConsole(e.message)));
  document.getElementById('btnRunUpload').addEventListener('click', () => serviceAction('run_upload').catch((e) => showConsole(e.message)));
  document.getElementById('btnResetErrors').addEventListener('click', async () => {
    if (!confirm('Reset all ERROR transfers to PENDING for resync?')) return;
    try {
      const data = await api('reset_errors', { method: 'POST', body: { limit: 200 } });
      showConsole(JSON.stringify(data, null, 2));
      await loadAll();
    } catch (e) {
      showConsole(e.message);
    }
  });
  document.getElementById('btnClosePreview').addEventListener('click', () => {
    els.previewModal.hidden = true;
  });
  if (els.btnTabForm) {
    els.btnTabForm.addEventListener('click', () => showPreviewTab('form'));
  }
  if (els.btnTabJson) {
    els.btnTabJson.addEventListener('click', () => showPreviewTab('json'));
  }

  // Default filters to today so HC operators see today's work first
  const today = todayYmd();
  els.filterFrom.value = today;
  els.filterTo.value = today;
  loadAll().catch((e) => showConsole(e.message));
})();
