/* =============================================================================
   picker.js - starting a consultation (same idea as the FP "New FP Consultation" button)
   -----------------------------------------------------------------------------
   eyStartConsultation(patientId)  puts the client in today's Eye-care queue when needed (after asking), then opens
                                   the consultation of today. Resolves true when the consultation was opened.
   openQueuePicker()               the "Today's Eye-care queue" pop-up: pick a client of today's queue (filter All /
                                   Not started / In progress / Completed) or search the whole register.
   eyNewConsultation()             the "New consultation" button: the Consultation page + the picker.
   Adding a client to the queue writes a clientts row, exactly as reception does (api/queue.php).
   ============================================================================= */

function eyCanWrite() { return !!(window.EYE_SESSION && window.EYE_SESSION.canWrite); }

async function eyStartConsultation(patientId) {
  var today = eyToday();
  var c;
  try { c = (await EYE_API.client(patientId, today)).client; }
  catch (e) { eyToast('The client could not be read: ' + e.message, 'error'); return false; }
  if (!c.queued) {
    if (!eyCanWrite()) { eyToast(c.name + ' is not in today\'s Eye-care queue, and your role cannot add clients to it.', 'error'); return false; }
    var ok = await eyConfirm({
      title: 'Add to today\'s Eye-care queue?',
      bodyHtml: '<p><b>' + eyEsc(c.name) + '</b> (' + eyEsc(c.upid) + ') is not in today\'s Eye-care queue. A consultation needs a queue entry for today; add the client now?</p>',
      confirmLabel: 'Add and open'
    });
    if (!ok) return false;
    try { await EYE_API.addToQueue(patientId); }
    catch (e) { eyToast('Not added to the queue: ' + e.message, 'error'); return false; }
    eyToast(c.name + ' added to today\'s Eye-care queue', 'success');
  }
  openConsultation(patientId, today);
  return true;
}
window.eyStartConsultation = eyStartConsultation;

/* ---------------------------------------------------------------- the picker pop-up */
var QP = { filter: 'all', q: '', rows: [], hits: [], loading: false, error: null, seq: 0 };

function qpStatus(r) {
  if (r.record === 'completed') return '<span class="badge b-done">Completed</span>';
  if (r.record === 'draft') return '<span class="badge b-waiting">In progress</span>';
  return '<span class="badge b-discont">Not started</span>';
}

function qpPaint() {
  var host = document.getElementById('qp-list'); if (!host) return;
  var counts = { all: QP.rows.length, none: 0, draft: 0, completed: 0 };
  QP.rows.forEach(function (r) { var k = r.record === 'completed' ? 'completed' : (r.record === 'draft' ? 'draft' : 'none'); counts[k]++; });
  ['all', 'none', 'draft', 'completed'].forEach(function (k) { var e = document.getElementById('qp-c-' + k); if (e) e.textContent = counts[k]; });
  document.querySelectorAll('#qp-pills .queue-pill').forEach(function (p) { p.classList.toggle('active', p.dataset.filter === QP.filter); });

  if (QP.loading) { host.innerHTML = '<div class="fu-none">Loading today\'s queue...</div>'; return; }
  if (QP.error) { host.innerHTML = '<div class="fu-none" style="color:var(--danger);">Could not load the queue: ' + eyEsc(QP.error) + '</div>'; return; }

  var q = QP.q.toLowerCase();
  var rows = QP.rows.filter(function (r) {
    if (QP.filter !== 'all' && r.record !== QP.filter) return false;
    if (!q) return true;
    return [r.name, r.upid, r.contact, String(r.patientId), String(r.token)].join(' ').toLowerCase().indexOf(q) !== -1;
  });
  var html = '';
  if (rows.length) {
    html += rows.map(function (r) {
      return '<div class="fu-row" style="align-items:center;"><div class="fu-row-main">' +
        '<div><b>' + eyEsc(r.name) + '</b> <span class="wl-upid">' + eyEsc(r.upid) + '</span></div>' +
        '<div class="meta">#' + r.token + ' · ' + (r.age == null ? 'age -' : r.age + ' y') + ' · ' + eyEsc(r.sex || '-') + (r.contact ? ' · ' + eyEsc(r.contact) : '') + '</div></div>' +
        qpStatus(r) + '<button class="btn btn-sm btn-blue" type="button" data-qp-open="' + r.patientId + '">' + (r.record === 'completed' ? 'Review' : (r.record === 'draft' ? 'Continue' : 'Start')) + '</button></div>';
    }).join('');
  } else {
    html += '<div class="fu-none">' + (QP.rows.length ? 'No client of today\'s queue matches.' : 'Nobody is in today\'s Eye-care queue yet.') + '</div>';
  }
  /* register hits: only for clients who are NOT in today's queue (the others are listed above) */
  if (QP.q.length >= 2) {
    var inQueue = {}; QP.rows.forEach(function (r) { inQueue[r.patientId] = true; });
    var others = QP.hits.filter(function (h) { return !inQueue[h.patientId]; });
    if (others.length) {
      html += '<div class="qp-sep">Not in today\'s queue - found in the register</div>' + others.map(function (h) {
        return '<div class="fu-row" style="align-items:center;"><div class="fu-row-main">' +
          '<div><b>' + eyEsc(h.name) + '</b> <span class="wl-upid">' + eyEsc(h.upid) + '</span></div>' +
          '<div class="meta">' + (h.age == null ? 'age -' : h.age + ' y') + ' · ' + eyEsc(h.sex || '-') + (h.phone ? ' · ' + eyEsc(h.phone) : '') +
          (h.lastVisit ? ' · last Eye-care visit ' + eyEsc(eyFmtDate(h.lastVisit)) : ' · new to Eye-care') + '</div></div>' +
          (eyCanWrite() ? '<button class="btn btn-sm btn-blue" type="button" data-qp-open="' + h.patientId + '">Add to queue &amp; start</button>' : '<span class="badge b-neutral">not queued</span>') + '</div>';
      }).join('');
    }
  }
  host.innerHTML = html;
}

async function qpLoad() {
  var seq = ++QP.seq;
  QP.loading = true; QP.error = null; qpPaint();
  try { var d = await EYE_API.worklist(eyToday()); if (seq !== QP.seq) return; QP.rows = d.rows || []; }
  catch (e) { if (seq !== QP.seq) return; QP.rows = []; QP.error = e.message; }
  QP.loading = false; qpPaint();
}

var qpSearch = eyDebounce(async function () {
  if (QP.q.length < 2) { QP.hits = []; qpPaint(); return; }
  var q = QP.q;
  try { var rows = await EYE_API.patients(q); if (q === QP.q) { QP.hits = rows || []; qpPaint(); } }
  catch (e) { QP.hits = []; qpPaint(); }
}, 300);

function openQueuePicker() {
  var overlay = document.getElementById('queuePickerModal');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.id = 'queuePickerModal';
    overlay.innerHTML =
      '<div class="modal wide">' +
      '<div class="modal-header"><div class="ava-lg">' + eyIcon('eye', 20) + '</div>' +
      '<div><div class="pat-name">New consultation</div><div class="pat-sub">Pick a client of today\'s Eye-care queue, or search the register.</div></div>' +
      '<button class="close-btn" id="qp-close" type="button" aria-label="Close">&times;</button></div>' +
      '<div class="modal-body"><div class="modal-content">' +
      '<div class="queue-pills" id="qp-pills">' +
      '<button class="queue-pill active" data-filter="all" type="button">All <span class="count" id="qp-c-all">0</span></button>' +
      '<button class="queue-pill" data-filter="none" type="button">Not started <span class="count" id="qp-c-none">0</span></button>' +
      '<button class="queue-pill" data-filter="draft" type="button">In progress <span class="count" id="qp-c-draft">0</span></button>' +
      '<button class="queue-pill" data-filter="completed" type="button">Completed <span class="count" id="qp-c-completed">0</span></button></div>' +
      '<div class="today-picker-search"><label for="qp-search">Search name, UPID or phone</label>' +
      '<input id="qp-search" autocomplete="off" placeholder="Filters today\'s queue; 2+ characters also search the whole register..." type="text"/></div>' +
      '<div id="qp-list" style="max-height:380px;overflow-y:auto;"></div>' +
      '<div class="ey-muted" style="margin-top:10px;">Client not registered yet? <button class="ep-link" id="qp-register" type="button" style="border:0;background:none;color:var(--primary-dark);font-weight:700;cursor:pointer;">Register a new client</button></div>' +
      '</div></div></div>';
    document.body.appendChild(overlay);
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay || e.target.closest('#qp-close')) { overlay.classList.remove('open'); return; }
      var p = e.target.closest('#qp-pills .queue-pill');
      if (p) { QP.filter = p.dataset.filter; qpPaint(); return; }
      if (e.target.closest('#qp-register')) { overlay.classList.remove('open'); if (typeof openClientModal === 'function') openClientModal({ register: true }); return; }
      var b = e.target.closest('[data-qp-open]');
      if (b) {
        b.disabled = true;
        eyStartConsultation(Number(b.dataset.qpOpen)).then(function (ok) { b.disabled = false; if (ok) overlay.classList.remove('open'); }, function () { b.disabled = false; });
      }
    });
    overlay.querySelector('#qp-search').addEventListener('input', function (e) { QP.q = e.target.value.trim(); qpPaint(); qpSearch(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && overlay.classList.contains('open')) overlay.classList.remove('open'); });
  }
  QP.filter = 'all'; QP.q = ''; QP.hits = [];
  overlay.querySelector('#qp-search').value = '';
  overlay.classList.add('open');
  qpLoad();
  setTimeout(function () { overlay.querySelector('#qp-search').focus(); }, 30);
}
window.openQueuePicker = openQueuePicker;

function eyNewConsultation() {
  showEyePage('Consultation');
  openQueuePicker();
}
window.eyNewConsultation = eyNewConsultation;

/* header buttons ("New consultation") on every page that has one */
document.addEventListener('click', function (e) {
  if (e.target.closest('[data-action="new-consultation"]')) eyNewConsultation();
});
