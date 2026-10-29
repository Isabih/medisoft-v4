/* =============================================================================
   clientpopup.js - the "New / search client" pop-up (same as FP's openEnrollPatientModal)
   -----------------------------------------------------------------------------
   Two faces: a search box over the Medisoft register (api/patients.php) and, behind the "Register new client" link,
   the registration form (client-register.js). Built once, on demand.
   Search result actions: "Add to today's queue" (when not queued) and "Open consultation".
   A registered client is in Medisoft, the Eye-care list and today's Eye-care queue; the Worklist is shown.
   ============================================================================= */

function openClientModal(opts) {
  var overlay = document.getElementById('clientModal');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.id = 'clientModal';
    overlay.innerHTML =
      '<div class="modal wide">' +
      '<div class="modal-header"><div class="ava-lg">' + eyIcon('users', 20) + '</div>' +
      '<div><div class="pat-name" id="ep-title">New / search client</div>' +
      '<div class="pat-sub" id="ep-sub">Search the Medisoft register, or register a new client.</div></div>' +
      '<button class="close-btn" id="ep-close" type="button" aria-label="Close">&times;</button></div>' +
      '<div class="modal-body"><div class="modal-content">' +
      '<div class="ep-switch"><span></span><button class="ep-link" id="ep-toggle" type="button">&#10133; Register new client</button></div>' +
      '<div id="ep-search-wrap">' +
      '<div class="field field-wide"><label for="ep-search">Search by name, UPID or phone</label>' +
      '<input id="ep-search" autocomplete="off" placeholder="Type at least 2 characters..." type="text"/></div>' +
      '<div id="ep-results" style="margin-top:10px;max-height:340px;overflow-y:auto;"></div></div>' +
      '<div id="ep-reg-host" style="display:none;"></div>' +
      '</div></div></div>';
    document.body.appendChild(overlay);
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay || e.target.closest('#ep-close')) { overlay.classList.remove('open'); return; }
      if (e.target.closest('#ep-toggle')) { setClientMode(overlay.dataset.mode === 'register' ? 'search' : 'register'); return; }
      var b = e.target.closest('[data-ep-queue],[data-ep-open]');
      if (b) epAct(b, overlay);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && overlay.classList.contains('open') && !document.querySelector('.fp-confirm-overlay')) overlay.classList.remove('open'); });
    var run = eyDebounce(function (q) {
      EYE_API.patients(q).then(function (rows) { if (q === epQ) epResults(rows || [], q); }).catch(function (err) { if (q === epQ) epResults(null, q, err); });
    }, 300);
    overlay.querySelector('#ep-search').addEventListener('input', function (e) {
      epQ = e.target.value.trim();
      if (epQ.length < 2) { epResults([], ''); return; }
      run(epQ);
    });
  }
  epQ = '';
  epResults([], '');
  overlay.classList.add('open');
  overlay.querySelector('#ep-search').value = '';
  setClientMode(opts && opts.register ? 'register' : 'search');
}
window.openClientModal = openClientModal;

var epQ = '', epRows = [];

function setClientMode(mode) {
  var overlay = document.getElementById('clientModal'); if (!overlay) return;
  var reg = mode === 'register' && window.EyeRegister;
  overlay.dataset.mode = reg ? 'register' : 'search';
  overlay.querySelector('#ep-search-wrap').style.display = reg ? 'none' : '';
  overlay.querySelector('#ep-reg-host').style.display = reg ? '' : 'none';
  overlay.querySelector('#ep-toggle').innerHTML = reg ? '&#128269; Search instead' : '&#10133; Register new client';
  overlay.querySelector('#ep-title').textContent = reg ? 'Register new client' : 'New / search client';
  overlay.querySelector('#ep-sub').textContent = reg
    ? 'Capture identity, ID document and address. The client is added to Medisoft, the Eye-care list and today\'s Eye-care queue.'
    : 'Search the Medisoft register, or register a new client.';
  var box = overlay.querySelector('.modal'); if (box) box.classList.toggle('ep-register-mode', !!reg);
  if (reg) {
    EyeRegister.mount(overlay.querySelector('#ep-reg-host'), {
      onRegistered: function (c, res) {
        overlay.classList.remove('open');
        var q = res && res.queue;
        eyToast(c.name + ' registered (' + c.upid + '): added to Medisoft' + (q && q.token ? ' and today\'s Eye-care queue (#' + q.token + ').' : '.'), 'success');
        WLS.date = eyToday();
        showEyePage('Worklist');
      },
      onUseMedisoft: function (p) {
        setClientMode('search');
        var inp = overlay.querySelector('#ep-search');
        inp.value = p.upid || p.name || '';
        inp.dispatchEvent(new Event('input', { bubbles: true }));
      },
      onBack: function () { setClientMode('search'); }
    });
  } else {
    setTimeout(function () { var s = overlay.querySelector('#ep-search'); if (s) s.focus(); }, 30);
  }
}

function epResults(rows, q, err) {
  var host = document.getElementById('ep-results'); if (!host) return;
  epRows = rows || [];
  if (err) { host.innerHTML = '<div class="fu-none">Search failed: ' + eyEsc(err.message) + '</div>'; return; }
  if (!q) { host.innerHTML = '<div class="fu-none">Results appear here. Clients already in today\'s Eye-care queue show their token.</div>'; return; }
  if (!rows.length) { host.innerHTML = '<div class="fu-none">No client matches "' + eyEsc(q) + '". Use "Register new client" above to add them.</div>'; return; }
  var w = eyCanWrite();
  host.innerHTML = rows.map(function (c) {
    var flag = c.queuedToday ? '<span class="badge b-active">In today\'s queue #' + c.token + '</span>' : '';
    var act = (c.queuedToday ? '' : (w ? '<button class="btn btn-sm" type="button" data-ep-queue="' + c.patientId + '">Add to today\'s queue</button>' : '')) +
      '<button class="btn btn-sm btn-blue" type="button" data-ep-open="' + c.patientId + '">' + (c.queuedToday || !w ? 'Open consultation' : 'Add &amp; start') + '</button>';
    return '<div class="fu-row" style="align-items:center;"><div class="fu-row-main">' +
      '<div><b>' + eyEsc(c.name) + '</b> <span class="wl-upid">' + eyEsc(c.upid) + '</span> ' + flag + '</div>' +
      '<div class="meta">' + (c.age != null ? eyEsc(c.age) + ' yrs' : 'age -') + ' · ' + eyEsc(c.sex || '-') + (c.phone ? ' · ' + eyEsc(c.phone) : '') +
      (c.lastVisit ? ' · last Eye-care visit ' + eyEsc(eyFmtDate(c.lastVisit)) : ' · new to Eye-care') + '</div></div>' +
      '<div class="ep-acts">' + act + '</div></div>';
  }).join('');
}

async function epAct(btn, overlay) {
  var pid = Number(btn.dataset.epQueue || btn.dataset.epOpen);
  var row = epRows.filter(function (c) { return c.patientId === pid; })[0];
  btn.disabled = true;
  try {
    if (btn.dataset.epQueue) {
      await EYE_API.addToQueue(pid);
      eyToast((row ? row.name : 'Client') + ' added to today\'s Eye-care queue', 'success');
      var q = overlay.querySelector('#ep-search').value.trim();
      if (q.length >= 2) epResults(await EYE_API.patients(q), q);
      if (!document.getElementById('page-worklist').classList.contains('hidden')) renderWorklist();
      return;
    }
    if (row && row.queuedToday) { overlay.classList.remove('open'); openConsultation(pid, eyToday()); return; }
    /* not queued: the same ask-then-add as everywhere else */
    var ok = await eyStartConsultation(pid);
    if (ok) overlay.classList.remove('open');
  } catch (e) { eyToast('Not done: ' + e.message, 'error'); }
  btn.disabled = false;
}

/* header buttons "New / search client" */
document.addEventListener('click', function (e) {
  if (e.target.closest('[data-action="new-client"]')) openClientModal();
});
