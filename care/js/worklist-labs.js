/* care/js/worklist-labs.js - the worklist "Labs" chip opens the laboratory detail (3 Dec 2026).
   A click on the chip still filters the list (worklist.js); this also opens a window with, for every
   patient of the queue that has laboratory orders that day: each examination, its result or the
   lab's rejection, and an Open care button. Data: api/worklist_labs.php. Plain ASCII on purpose. */
(function () {
  'use strict';
  var WLc = window.HZ_WL || {};
  var SERVICE = WLc.service || 0;
  var CARE = (WLc.profile && WLc.profile.care) || '../opd/opd-adult.php';
  function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  var css = document.createElement('style');
  css.textContent =
    '.hz-lbx-ov{position:fixed;inset:0;z-index:2000;background:rgba(15,23,42,.45);display:flex;align-items:flex-start;justify-content:center;padding:5vh 16px;overflow:auto}' +
    '.hz-lbx{background:#fff;border-radius:12px;width:min(860px,100%);box-shadow:0 20px 50px rgba(15,23,42,.3);display:flex;flex-direction:column;max-height:90vh}' +
    '.hz-lbx-h{display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid #e5e9f0}' +
    '.hz-lbx-h h3{margin:0;font-size:17px;font-weight:700;color:#1f3b70;flex:1}' +
    '.hz-lbx-h small{display:block;font-size:12px;font-weight:500;color:#64748b;margin-top:2px}' +
    '.hz-lbx-x{border:0;background:none;font-size:24px;line-height:1;color:#94a3b8;cursor:pointer}' +
    '.hz-lbx-b{padding:12px 18px 16px;overflow:auto}' +
    '.hz-lbx-p{border:1px solid #e5e9f0;border-radius:10px;margin-bottom:12px;overflow:hidden}' +
    '.hz-lbx-ph{display:flex;align-items:center;gap:10px;padding:9px 12px;background:#f7f9fc;border-bottom:1px solid #e5e9f0}' +
    '.hz-lbx-ph b{font-size:14px;color:#0f172a}' +
    '.hz-lbx-code{font-size:11.5px;font-weight:600;background:#e8eef8;color:#1f3b70;border-radius:999px;padding:1px 8px}' +
    '.hz-lbx-st{font-size:11.5px;font-weight:700;border-radius:999px;padding:2px 9px;margin-left:auto}' +
    '.hz-lbx-st.all{background:#e7f6ec;color:#16a34a}.hz-lbx-st.part{background:#e8f0fe;color:#2563eb}.hz-lbx-st.none{background:#fff4e0;color:#b45309}' +
    '.hz-lbx-go{font-size:12px;font-weight:600;border-radius:6px;padding:4px 10px;background:#1f3b70;color:#fff;text-decoration:none}' +
    '.hz-lbx-t{width:100%;border-collapse:collapse;font-size:12.5px}' +
    '.hz-lbx-t th{text-align:left;font-size:10.5px;text-transform:uppercase;letter-spacing:.4px;color:#64748b;font-weight:700;padding:6px 12px;border-bottom:1px solid #eef1f6}' +
    '.hz-lbx-t td{padding:6px 12px;border-bottom:1px solid #f1f4f8;vertical-align:top;color:#334155}' +
    '.hz-lbx-t tr:last-child td{border-bottom:0}' +
    '.hz-lbx-r{display:block;font-weight:600;color:#0f172a}.hz-lbx-r.pos{color:#dc2626}.hz-lbx-r.neg{color:#16a34a}' +
    '.hz-lbx-wait{color:#b45309;font-weight:600}.hz-lbx-rej{color:#dc2626;font-weight:600}' +
    '.hz-lbx-m{color:#94a3b8;font-size:11px}' +
    '.hz-lbx-msg{padding:24px;text-align:center;color:#64748b}' +
    '@media print{.hz-lbx-ov{position:static;background:none;padding:0}.hz-lbx{box-shadow:none;max-height:none}.hz-lbx-x,.hz-lbx-go{display:none}}';
  document.head.appendChild(css);

  var ov = null;
  function close() { if (ov) { ov.remove(); ov = null; document.removeEventListener('keydown', onKey); } }
  function onKey(e) { if (e.key === 'Escape') close(); }
  function open() {
    close();
    var dateEl = document.getElementById('hzWlDate');
    var date = dateEl ? dateEl.value : '';
    ov = document.createElement('div');
    ov.className = 'hz-lbx-ov';
    ov.innerHTML = '<div class="hz-lbx" role="dialog" aria-modal="true" aria-labelledby="hzLbxT">' +
      '<div class="hz-lbx-h"><h3 id="hzLbxT">Laboratory &middot; ' + esc(date) + '<small id="hzLbxS">Loading&hellip;</small></h3>' +
      '<button type="button" class="hz-lbx-x" aria-label="Close" data-lbx-close>&times;</button></div>' +
      '<div class="hz-lbx-b" id="hzLbxB"><div class="hz-lbx-msg">Loading the laboratory detail&hellip;</div></div></div>';
    ov.addEventListener('click', function (e) { if (e.target === ov || e.target.closest('[data-lbx-close]')) close(); });
    document.body.appendChild(ov);
    document.addEventListener('keydown', onKey);
    var base = (typeof base_url === 'string' ? base_url : '');
    fetch(base + 'api/worklist_labs.php?service=' + encodeURIComponent(SERVICE) + '&date=' + encodeURIComponent(date), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!ov) return;
        var B = document.getElementById('hzLbxB'), S = document.getElementById('hzLbxS');
        if (!d || !d.ok) { B.innerHTML = '<div class="hz-lbx-msg">' + esc((d && d.error) || 'The laboratory detail could not be loaded.') + '</div>'; S.textContent = ''; return; }
        var P = d.patients || [];
        var allBack = P.filter(function (p) { return p.back + p.rejected >= p.n; }).length;
        S.textContent = P.length ? P.length + ' patient' + (P.length > 1 ? 's' : '') + ' with laboratory orders - ' + allBack + ' with every result back' : 'No laboratory orders in this queue on this day';
        if (!P.length) { B.innerHTML = '<div class="hz-lbx-msg">No laboratory examination was ordered for this queue on this day.</div>'; return; }
        /* waiting first, then partly back, then complete */
        P.sort(function (a, b) { var ka = a.back + a.rejected >= a.n ? 2 : (a.back ? 1 : 0), kb = b.back + b.rejected >= b.n ? 2 : (b.back ? 1 : 0); return ka - kb || a.name.localeCompare(b.name); });
        B.innerHTML = P.map(function (p) {
          var done = p.back + p.rejected, st = done >= p.n ? ['all', 'All ' + p.n + ' back'] : p.back ? ['part', p.back + ' of ' + p.n + ' back'] : ['none', 'Waiting for the lab'];
          var href = CARE + '?service=' + encodeURIComponent(SERVICE) + '&client_id=' + encodeURIComponent(p.client_id) + '&date=' + encodeURIComponent(date);
          var rows = p.exams.map(function (e) {
            var res;
            if (e.results.length) res = e.results.map(function (x) { return '<span class="hz-lbx-r ' + x.flag + '">' + esc(x.text) + '</span>'; }).join('');
            else if (e.rejected !== null) res = '<span class="hz-lbx-rej">Rejected</span>' + (e.rejected ? ' <span class="hz-lbx-m">' + esc(e.rejected) + '</span>' : '');
            else res = '<span class="hz-lbx-wait">Waiting</span>';
            var last = e.results.length ? e.results[e.results.length - 1] : null;
            return '<tr><td>' + esc(e.exam) + (e.orderer ? '<div class="hz-lbx-m">ordered ' + esc(e.ordered_at) + ' by ' + esc(e.orderer) + '</div>' : '') + '</td>' +
              '<td>' + res + '</td><td>' + (last ? esc(last.at) + (last.tech ? '<div class="hz-lbx-m">' + esc(last.tech) + '</div>' : '') : '<span class="hz-lbx-m">-</span>') + '</td></tr>';
          }).join('');
          return '<div class="hz-lbx-p"><div class="hz-lbx-ph"><b>' + esc(p.name) + '</b><span class="hz-lbx-code">Code ' + esc(p.client_id) + '</span>' +
            '<span class="hz-lbx-st ' + st[0] + '">' + st[1] + '</span><a class="hz-lbx-go" href="' + esc(href) + '">Open care</a></div>' +
            '<table class="hz-lbx-t"><thead><tr><th style="width:38%">Examination</th><th>Result</th><th style="width:22%">Result time</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
        }).join('');
      })
      .catch(function () { if (ov) { document.getElementById('hzLbxB').innerHTML = '<div class="hz-lbx-msg">The laboratory detail could not be loaded. Check the connection and try again.</div>'; } });
  }
  /* capture phase: worklist.js redraws the chip bar on the same click, so the button is gone by the
     time the click would bubble up to the document */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('#hzWlBar button[data-v="labs"]');
    if (b) setTimeout(open, 0);   // the list filter (worklist.js) still runs
  }, true);
})();
