/* =============================================================================
   lab.js - Laboratory results page behaviour
   -----------------------------------------------------------------------------
   Talks to the SAME endpoints with the SAME fields as before:
     process.php                       (dataResult, dataComment, dataId, dataDate,
                                        dataAct, dataUser, dataService)
     php/manage_card_refresh.php       (type=consum | comment_result | msg_result)
     search/labsearch.php              (keyword, type, code, insu, date, service)
     search/addLaboratory.php          (act, actid, labo, code, insu, date, service)
   What changed is only when they are called (debounced, on change) and how
   the answer is shown (row state + toast instead of a silent refresh).
   ============================================================================= */
(function (global) {
  'use strict';
  var D = document;
  var LOCK_MSG = 'This private patient must pay before laboratory results can be entered.';

  /* ------------------------------------------------------------ utils --- */
  function q(sel, root) { return (root || D).querySelector(sel); }
  function val(id) { var el = D.getElementById(id); return el ? el.value : ''; }
  function enc(o) { return Object.keys(o).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k] == null ? '' : o[k]); }).join('&'); }
  function strip(s) { return String(s || '').replace(/<script[\s\S]*?<\/script>/gi, '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim(); }
  function hydrate(el) { if (global.Icons) Icons.hydrate(el); }
  function toast(t, x, o) { if (global.UI && UI.toast) UI.toast(t, x, o); }
  function debounce(fn, ms) {
    var t;
    var d = function () { var c = this, a = arguments; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); };
    d.cancel = function () { clearTimeout(t); };
    return d;
  }
  function request(method, url, body) {
    var opt = { method: method, credentials: 'same-origin', headers: {} };
    if (body != null) { opt.headers['Content-Type'] = 'application/x-www-form-urlencoded'; opt.body = body; }
    return fetch(url, opt).then(function (r) {
      if (r.status === 401) sessionExpired();
      return r.text().then(function (t) { return { status: r.status, text: t }; });
    });
  }
  var expiring = false;
  function sessionExpired() {
    if (expiring) return; expiring = true;
    toast('Session expired', 'You have been signed out. Redirecting to the login page.', { type: 'warning', ms: 4000 });
    setTimeout(function () { global.location.href = location.pathname.indexOf('/reporting/') > -1 ? '../../login.php' : '../login.php'; }, 1800);
  }
  function ctx() { var s = q('#search-box-consum'); return s ? s.dataset : null; }

  /* ----------------------------------------------------- queue filter --- */
  var search = q('#searchInput'), tbody = q('#tableBody'), queueRefilter = null;
  if (search && tbody) {
    var tabs = q('#queueTabs'), showing = q('#queueShowing');
    var queueStatus = tbody.dataset.default || 'all';
    function applyQueueFilter() {
      var v = search.value.trim().toLowerCase(), shown = 0, total = 0, empty = tbody.querySelector('.lab-queue-empty');
      Array.prototype.forEach.call(tbody.querySelectorAll('tr[data-code]'), function (r) {
        total++;
        var ok = (queueStatus === 'all' || r.dataset.status === queueStatus) && (!v || r.textContent.toLowerCase().indexOf(v) > -1);
        r.hidden = !ok; if (ok) shown++;
      });
      if (empty) {
        empty.hidden = shown > 0;
        var t = empty.querySelector('[data-empty-text]');
        if (t && total) t.textContent = v ? 'No patient matches "' + search.value.trim() + '".'
          : { pending: 'Nothing pending. Every visit has been received.', progress: 'No visit in progress.', completed: 'No completed visit on this day.', rejected: 'No rejected visit on this day.' }[queueStatus] || 'No patient in this list.';
      }
      if (showing) showing.innerHTML = 'Showing <b>' + shown + '</b> of <b>' + total + '</b>';
    }
    search.addEventListener('input', applyQueueFilter);
    if (tabs) tabs.addEventListener('tab:change', function (e) { queueStatus = e.detail.value || 'all'; applyQueueFilter(); });
    applyQueueFilter();
    queueRefilter = applyQueueFilter;
    // Backdated queue: pick a day -> reload the list for that day (today = no parameter)
    var day = q('#queueDay');
    if (day) day.addEventListener('change', function () {
      var v = this.value, n = new Date(), today = n.getFullYear() + '-' + ('0' + (n.getMonth() + 1)).slice(-2) + '-' + ('0' + n.getDate()).slice(-2);
      if (!v) return;
      if (v > today) { this.value = today; v = today; }
      global.location.href = this.dataset.base + (v === today ? '' : '?day=' + encodeURIComponent(v));
    });
    // whole row opens the patient (the button still works on its own)
    tbody.addEventListener('click', function (e) {
      if (e.target.closest('button, a, input')) return;
      var tr = e.target.closest('tr[data-code]'); if (!tr) return;
      var btn = tr.querySelector('button[name="submit"]'); if (btn) btn.click();
    });
  }

  /* ------------------------------------------------ result auto-save --- */
  var seq = {}, timers = {}, visitRefresh = null;   // visitRefresh is set by the status block below
  function rowEl(i) { return q('.lab-row[data-i="' + i + '"]'); }
  function setState(row, cls) { if (!row) return; row.classList.remove('is-saving', 'is-saved', 'is-error'); if (cls) row.classList.add(cls); }

  function saveRow(i) {
    if (global.LABORATORY_ANSWERS_LOCKED === true) { toast('Payment required', LOCK_MSG, { type: 'warning' }); return; }
    var row = rowEl(i);
    var result = val('dataResult' + i), comment = val('dataComment' + i);
    if (result === '' && comment.trim() === '') return;           // nothing to save yet
    var payload = {
      dataResult: result, dataComment: comment,
      dataId: val('dataId'), dataDate: val('dataDate'), dataAct: val('dataAct' + i),
      dataUser: val('dataUser' + i) || val('dataUser'), dataService: val('dataService')
    };
    setState(row, 'is-saving');
    /* 17 Dec 2026: the badge on the right changes at once (it used to wait for the save and then a second request, and
       showed "Pending" meanwhile); the server's own badge replaces it when the save is confirmed, the previous one comes
       back if the save fails. */
    var cell = D.getElementById('cmt_result' + i), before = cell ? cell.innerHTML : null;
    if (cell) { var qb = quickBadge(result, comment, payload.dataAct); if (qb !== null) cell.innerHTML = qb; }
    var undo = function () { if (cell && before !== null) cell.innerHTML = before; };
    var mine = (seq[i] = (seq[i] || 0) + 1);
    request('POST', 'process.php', enc(payload)).then(function (r) {
      if (mine !== seq[i]) return;                                  // a newer save superseded this one
      if (r.status === 403) { undo(); setState(row, 'is-error'); toast('Payment required', LOCK_MSG, { type: 'danger' }); return; }
      if (r.status === 409) { undo(); setState(row, 'is-error'); var j = null; try { j = JSON.parse(r.text); } catch (e) {} toast('Not allowed yet', (j && j.message) || 'Receive the patient first.', { type: 'warning', ms: 3500 }); return; }
      var txt = strip(r.text);
      if (r.status !== 200 || /\bError\b|failed/i.test(txt)) {
        undo();
        setState(row, 'is-error');
        toast('Result not saved', txt.slice(0, 180) || 'The server returned an error.', { type: 'danger' });
        return;
      }
      setState(row, 'is-saved'); if (row) row.classList.add('has-result');
      setTimeout(function () { if (row && row.classList.contains('is-saved')) row.classList.remove('is-saved'); }, 1600);
      refreshCell(payload.dataId, payload.dataDate, payload.dataAct, i);
      refreshFooter(payload.dataId, payload.dataDate, payload.dataAct);
      if (visitRefresh) visitRefresh();
    }).catch(function () {
      undo();
      setState(row, 'is-error');
      toast('Network error', 'The result could not reach the server. Check the connection and try again.', { type: 'danger' });
    });
  }
  /* The same badge sections/manage_laboratory.php result() draws, built in the browser (1 Positif, 3 Negatif, 4 Not done,
     a blood group, or the value typed for "Others"). null = leave the cell as it is. */
  function quickBadge(result, comment, act) {
    var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    if (String(act) === '14' || String(act) === '241') return result ? '<span class="badge b-neutral">' + esc(result) + '</span>' : null;
    if (result === '1') return '<span class="badge b-danger"><span class="dot"></span>Positif</span>';
    if (result === '3') return '<span class="badge b-neutral"><span class="dot"></span>Negatif</span>';
    if (result === '4') return '<span class="badge b-neutral">Not done</span>';
    if (result === '2') return comment.trim() !== '' ? '<span class="lab-val">' + esc(comment) + '</span>' : null;
    return null;
  }
  function refreshCell(code, date, item, i) {
    var mine = seq[i];   // 17 Dec 2026: an answer for an older save never replaces the badge of a newer one
    request('POST', 'php/manage_card_refresh.php', enc({ type: 'comment_result', code: code, date: date, item: item })).then(function (r) {
      if (mine !== seq[i]) return;
      var el = D.getElementById('cmt_result' + i); if (el && r.status === 200) { el.innerHTML = r.text; hydrate(el); }
    });
  }
  function refreshFooter(code, date, item) {
    request('POST', 'php/manage_card_refresh.php', enc({ type: 'msg_result', code: code, date: date, item: item })).then(function (r) {
      var el = D.getElementById('sms_result'); if (el && r.status === 200) { el.innerHTML = r.text; hydrate(el); }
    });
  }

  D.addEventListener('change', function (e) {
    var t = e.target;
    if (t.matches('[data-lab-result]')) { t.dataset.v = t.value === '' ? '' : (t.closest('.lab-row-input') && /^[ABO]/.test(t.value) ? 'group' : t.value); saveRow(t.dataset.labResult); }
    else if (t.matches('[data-lab-comment]')) { var i = t.dataset.labComment; if (timers[i]) timers[i].cancel(); saveRow(i); }
  });
  D.addEventListener('input', function (e) {
    var t = e.target;
    if (!t.matches('[data-lab-comment]')) return;
    var i = t.dataset.labComment;
    (timers[i] = timers[i] || debounce(function () { saveRow(i); }, 700))();
  });
  D.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.matches('[data-lab-comment]')) { e.preventDefault(); e.target.blur(); }
  });

  /* -------------------------------------------------- exam typeahead --- */
  var box = q('#search-box-consum'), sugg = q('#suggesstion-box-consum'), wrap = box && box.closest('.typeahead');
  var active = -1;
  function items() { return sugg ? Array.prototype.slice.call(sugg.querySelectorAll('.ta-item')) : []; }
  function closeSugg() { if (wrap) wrap.classList.remove('open'); active = -1; }
  function highlight(n) { var it = items(); if (!it.length) return; active = Math.max(0, Math.min(it.length - 1, n)); it.forEach(function (el, i) { el.classList.toggle('active', i === active); }); }
  function getconsum(kw) {
    if (!box || !sugg) return;
    var c = box.dataset; kw = String(kw || '').trim();
    if (kw.length < 2) { closeSugg(); return; }
    sugg.innerHTML = '<div class="ta-status">Searching...</div>'; wrap.classList.add('open');
    request('GET', 'search/labsearch.php?' + enc({ keyword: kw, type: c.type || 'consum', code: c.code, insu: c.insu, date: c.date, service: c.service })).then(function (r) {
      if (box.value.trim() !== kw) return;                            // typed on since
      sugg.innerHTML = r.status === 200 ? r.text : '<div class="ta-status">Search failed</div>';
      wrap.classList.add('open'); active = -1;
    });
  }
  function selectLaboratoryAct(act, actid) {
    if (!box) return;
    var c = box.dataset;
    box.value = ''; closeSugg();
    request('POST', 'search/addLaboratory.php', enc({ act: act, actid: actid, labo: c.type || 'consum', code: c.code, insu: c.insu, date: c.date, service: c.service })).then(function (r) {
      var txt = strip(r.text);
      if (/already/i.test(txt)) { toast('Already requested', act + ' is already on this patient\'s list.', { type: 'warning', ms: 3500 }); }
      else if (r.status !== 200 || /\bError\b|Could not/i.test(txt)) { toast('Could not add examination', txt.slice(0, 160) || 'Server error', { type: 'danger' }); return; }
      else { toast('Examination added', act, { type: 'success', ms: 2500 }); }
      refreshList();
    }).catch(function () { toast('Network error', 'The examination could not be added.', { type: 'danger' }); });
  }
  function refreshList() {
    var c = ctx(); if (!c) return;
    request('POST', 'php/manage_card_refresh.php', enc({ type: 'consum', code: c.code, insu: c.insu, date: c.date, service: c.service })).then(function (r) {
      var cur = D.getElementById('laboratory_res'); if (!cur || r.status !== 200) return;
      var tmp = D.createElement('div'); tmp.innerHTML = r.text;
      var fresh = tmp.querySelector('#laboratory_res'); if (!fresh) return;
      cur.parentNode.replaceChild(fresh, cur); hydrate(fresh); initPanels(fresh); updateCount();
    });
  }
  function updateCount() {
    var list = D.getElementById('laboratory_res'); if (!list) return;
    var rows = list.querySelectorAll('.lab-row'), n = rows.length;
    var c = q('.lab-count'); if (c) c.textContent = n;
    var empty = list.querySelector('.empty-state-small');
    if (!n && !empty) { list.innerHTML = '<div class="empty-state-small"><span class="h-icon" data-icon="flask"></span> No examination requested yet. Search the catalogue above to add one.</div>'; hydrate(list); }
    else if (n && empty) { empty.remove(); }
  }
  if (box && sugg) {
    box.addEventListener('input', debounce(function () { getconsum(box.value); }, 220));
    box.addEventListener('keydown', function (e) {
      if (!wrap.classList.contains('open')) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); highlight(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(active - 1); }
      else if (e.key === 'Enter') { e.preventDefault(); var it = items()[active < 0 ? 0 : active]; if (it) selectLaboratoryAct(it.dataset.act, it.dataset.actid); }
      else if (e.key === 'Escape') { closeSugg(); }
    });
    box.addEventListener('blur', function () { setTimeout(closeSugg, 150); });
    sugg.addEventListener('mousedown', function (e) { var it = e.target.closest('.ta-item'); if (it) { e.preventDefault(); selectLaboratoryAct(it.dataset.act, it.dataset.actid); } });
  }

  /* ------------------------------------------------- complete visit --- */
  D.addEventListener('click', function (e) {
    var b = e.target.closest('button[name="discharge"]'); if (!b || b.disabled) return;
    e.preventDefault();
    var form = b.closest('form');
    var open = D.querySelectorAll('#laboratory_res .lab-row:not(.has-result)').length;
    var go = function () { if (form.requestSubmit) form.requestSubmit(b); else { var h = D.createElement('input'); h.type = 'hidden'; h.name = 'discharge'; h.value = '1'; form.appendChild(h); form.submit(); } };
    if (!(global.UI && UI.confirm)) { go(); return; }
    UI.confirm({
      title: 'Complete this laboratory visit?',
      text: open ? open + ' examination' + (open > 1 ? 's have' : ' has') + ' no result yet. The patient will leave today\'s queue.' : 'The patient will leave today\'s queue.',
      ok: 'Complete visit', danger: !!open
    }).then(function (ok) { if (ok) go(); });
  });

  /* ----------------------------------------------------- visit status --- */
  var stat = q('#labStatus');
  if (stat) {
    var rejectModal = q('#rejectModal'), rejectOk = q('#rejectConfirm'), rejectNote = q('#rejectNote'), rejectExam = 0;
    function recountTabs() {
      var tabs = q('#queueTabs'); if (!tabs) return;
      var rows = D.querySelectorAll('#tableBody tr[data-code]');
      tabs.querySelectorAll('.status-tab').forEach(function (t) {
        var v = t.dataset.value, n = 0;
        rows.forEach(function (r) { if (v === 'all' || r.dataset.status === v) n++; });
        var c = t.querySelector('.pill-count'); if (c) { c.textContent = n; if (v === 'rejected') c.classList.toggle('is-hot', n > 0); }
      });
      if (queueRefilter) queueRefilter();
    }
    // Strip + queue row from the visit summary the endpoint returns; the queue tab follows the visit.
    function applyVisit(v) {
      stat.dataset.status = v.status; stat.dataset.received = v.received ? '1' : '0';
      var badge = stat.querySelector('.lab-status-badge'); if (badge) { badge.outerHTML = v.badge; hydrate(stat); }
      q('#labStatusText').textContent = v.text;
      var recv = stat.querySelector('[data-status-set="progress"]'); if (recv) recv.hidden = !!v.received || v.status === 'completed';
      var tr = q('#tableBody tr[data-code="' + stat.dataset.code + '"]');
      if (tr) {
        tr.dataset.status = v.status;
        var cell = tr.querySelector('.lab-queue-status');
        if (cell) {
          cell.innerHTML = v.badge + (v.status === 'rejected' ? '<div class="sub">All ' + v.ordered + ' test' + (v.ordered > 1 ? 's' : '') + '</div>'
                         : (v.rejected ? '<div class="sub lab-rej-sub">' + v.rejected + ' test' + (v.rejected > 1 ? 's' : '') + ' rejected</div>' : ''));
          hydrate(cell);
        }
        recountTabs();
        var tabs = q('#queueTabs'), on = tabs && tabs.querySelector('.status-tab.active');
        if (on && on.dataset.value !== 'all' && on.dataset.value !== v.status) { var next = tabs.querySelector('.status-tab[data-value="' + v.status + '"]'); if (next && global.UI && UI.activateTab) UI.activateTab(next); }
      }
    }
    visitRefresh = function () {
      request('GET', 'php/lab_status_get.php?code=' + encodeURIComponent(stat.dataset.code) + '&date=' + encodeURIComponent(stat.dataset.date)).then(function (r) {
        var d = null; try { d = JSON.parse(r.text); } catch (e) {}
        if (r.status === 200 && d && d.visit) applyVisit(d.visit);
      });
    };
    function setStatus(payload) {
      payload.code = stat.dataset.code; payload.date = stat.dataset.date;
      return request('POST', 'php/lab_status_set.php', enc(payload)).then(function (r) {
        var d = null; try { d = JSON.parse(r.text); } catch (e) { d = null; }
        if (r.status !== 200 || !d || d.status === 'error') { toast('Not saved', (d && d.message) || 'The status could not be saved.', { type: 'danger' }); return null; }
        applyVisit(d.visit); return d;
      }).catch(function () { toast('Network error', 'The status could not reach the server.', { type: 'danger' }); return null; });
    }
    // Receive and collect samples: unlocks result entry (rows are re-rendered by the server).
    stat.addEventListener('click', function (e) {
      var b = e.target.closest('[data-status-set="progress"]'); if (!b) return;
      b.disabled = true;
      setStatus({ status: 'progress' }).then(function (d) {
        b.disabled = false;
        if (d) { toast('Samples collected', 'The patient is received. Results can be entered now.', { type: 'success', ms: 2500 }); refreshList(); }
      });
    });
    // Reject one examination (reason required) / reopen it.
    function rejectValid() {
      var r = rejectModal.querySelector('input[name="rejectReason"]:checked');
      rejectOk.disabled = !r || (r.value === 'other' && !rejectNote.value.trim());
    }
    rejectModal.addEventListener('change', rejectValid);
    rejectNote.addEventListener('input', rejectValid);
    D.addEventListener('click', function (e) {
      var rj = e.target.closest('[data-test-reject]');
      if (rj) {
        rejectExam = parseInt(rj.dataset.testReject, 10) || 0;
        q('#rejectTitle').textContent = 'Reject: ' + (rj.dataset.testName || 'this examination');
        rejectModal.querySelectorAll('input[name="rejectReason"]').forEach(function (i) { i.checked = false; });
        rejectNote.value = ''; rejectValid(); UI.openModal('#rejectModal');
        return;
      }
      var ro = e.target.closest('[data-test-reopen]');
      if (ro) {
        var exam = parseInt(ro.dataset.testReopen, 10) || 0; ro.disabled = true;
        setStatus({ status: 'pending', exam_id: exam }).then(function (d) { ro.disabled = false; if (d) { toast('Reopened', 'The examination can be processed again.', { type: 'success', ms: 2500 }); refreshList(); } });
      }
    });
    rejectOk.addEventListener('click', function () {
      var r = rejectModal.querySelector('input[name="rejectReason"]:checked'); if (!r || !rejectExam) return;
      rejectOk.disabled = true;
      setStatus({ status: 'rejected', exam_id: rejectExam, reason: r.value, note: rejectNote.value.trim() }).then(function (d) {
        rejectOk.disabled = false;
        if (d) { UI.closeModal('#rejectModal'); toast('Examination rejected', d.test.reason_label, { type: 'warning', ms: 3000 }); refreshList(); }
      });
    });
  }

  /* --------------------------------------------- reception (pending) --- */
  var rcv = q('#labReception');
  if (rcv) {
    function rcvRows() { return rcv.querySelectorAll('.lab-rcv-row'); }
    function rcvSummary() {
      var total = 0, rej = 0;
      rcvRows().forEach(function (r) { total++; if (r.dataset.choice === 'reject') rej++; });
      var el = q('#labRcvSummary');
      if (el) el.textContent = rej ? (total - rej) + ' to perform, ' + rej + ' rejected' : total + ' to perform';
      var btn = q('#labReceive'); if (btn) btn.textContent = '';
      if (btn) { btn.innerHTML = '<span class="h-icon" data-icon="check"></span> ' + (rej === total && total ? 'Receive and reject all' : 'Receive and collect samples'); hydrate(btn); }
    }
    rcv.addEventListener('tab:change', function (e) {
      var row = e.target.closest('.lab-rcv-row'); if (!row) return;
      row.dataset.choice = e.detail.value;
      var why = row.querySelector('.lab-rcv-why'); why.hidden = e.detail.value !== 'reject';
      row.classList.toggle('is-reject', e.detail.value === 'reject');
      if (e.detail.value === 'reject') { var sel = row.querySelector('.lab-rcv-reason'); if (sel) sel.focus(); }
      rcvSummary();
    });
    rcvSummary();
    var receiveBtn = q('#labReceive');
    if (receiveBtn) receiveBtn.addEventListener('click', function () {
      var rejects = [], bad = null;
      rcvRows().forEach(function (r) {
        if (r.dataset.choice !== 'reject') return;
        var reason = r.querySelector('.lab-rcv-reason').value, note = r.querySelector('.lab-rcv-note').value.trim();
        if (!reason || (reason === 'other' && !note)) { bad = bad || r; return; }
        rejects.push({ exam_id: parseInt(r.dataset.exam, 10), reason: reason, note: note });
      });
      if (bad) { bad.querySelector(bad.querySelector('.lab-rcv-reason').value ? '.lab-rcv-note' : '.lab-rcv-reason').focus(); toast('Reason missing', 'Give a reason for every rejected examination.', { type: 'warning', ms: 3000 }); return; }
      var go = function () {
        receiveBtn.disabled = true;
        request('POST', 'php/lab_status_set.php', enc({ code: rcv.dataset.code, date: rcv.dataset.date, status: 'receive', rejects: JSON.stringify(rejects) })).then(function (r) {
          var d = null; try { d = JSON.parse(r.text); } catch (e) {}
          if (r.status !== 200 || !d || d.status === 'error') { receiveBtn.disabled = false; toast('Not saved', (d && d.message) || 'The reception could not be saved.', { type: 'danger' }); return; }
          toast('Received', rejects.length ? 'Samples collected, ' + rejects.length + ' examination' + (rejects.length > 1 ? 's' : '') + ' rejected.' : 'Samples collected. Results can be entered now.', { type: 'success', ms: 2000 });
          setTimeout(function () { global.location.href = rcv.dataset.open; }, 400);
        }).catch(function () { receiveBtn.disabled = false; toast('Network error', 'The reception could not reach the server.', { type: 'danger' }); });
      };
      if (rejects.length && global.UI && UI.confirm) {
        UI.confirm({ title: 'Receive the patient?', text: rejects.length + ' examination' + (rejects.length > 1 ? 's' : '') + ' will be rejected with the reason given. The rest can be entered after this.', ok: 'Receive', danger: false }).then(function (ok) { if (ok) go(); });
      } else go();
    });
  }

  /* ------------------------------------------------------- find modal --- */
  var fm = q('#findModal');
  if (fm) fm.addEventListener('modal:open', function () { var f = fm.querySelector('iframe[data-src]'); if (f && !f.getAttribute('src')) f.setAttribute('src', f.dataset.src); });

  /* ------------------------------------------------------ logo fallback --- */
  Array.prototype.forEach.call(D.querySelectorAll('img[data-fallback="text"]'), function (img) {
    img.addEventListener('error', function () { img.style.display = 'none'; var n = img.nextElementSibling; if (n) n.classList.remove('hidden'); });
  });



  /* --------------------------------------- structured panels -> comment --- */
  var PANELS = global.LAB_PANELS || {}, COMMENT_MAX = 250, modalRow = null, modalPanel = null;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function reFromPhp(src) { var m = String(src).match(/^\/([\s\S]*)\/([a-z]*)$/); try { return m ? new RegExp(m[1], m[2].replace(/[^gimsu]/g, '')) : null; } catch (e) { return null; } }
  function escRe(s) { return String(s).replace(/[.*+?^${}()|[\]\\\/]/g, '\\$&'); }
  function panelFor(row) {
    if (row.dataset.kind !== 'std') return null;
    var rhic = (row.dataset.rhic || '').trim().toUpperCase(), name = row.dataset.name || '', keys = Object.keys(PANELS), k, p;
    for (k = 0; k < keys.length; k++) { p = PANELS[keys[k]]; if (p.rhic && p.rhic.map(function (x) { return String(x).toUpperCase(); }).indexOf(rhic) > -1) return p; }
    for (k = 0; k < keys.length; k++) { p = PANELS[keys[k]]; var re = p.match && reFromPhp(p.match); if (re && re.test(name)) return p; }
    var lo = parseFloat(row.dataset.low), hi = parseFloat(row.dataset.high);
    if (!isNaN(lo) || !isNaN(hi)) return { label: name, generic: true, fields: [{ key: 'Value', label: name, unit: row.dataset.unit || '', low: isNaN(lo) ? undefined : lo, high: isNaN(hi) ? undefined : hi }] };
    return null;
  }
  /* "WBC 6.2; Hb 9.1 (L); Note ..." -> {WBC:'6.2', Hb:'9.1', __flags:{Hb:'L'}, __note:'...'} */
  function parseComment(s, panel) {
    var out = { __flags: {} }; s = String(s || '').trim(); if (!s) return out;
    s.split(/;\s*/).forEach(function (part) {
      part = part.trim(); if (!part) return;
      var noteM = part.match(/^Note\s+(.*)$/); if (noteM) { out.__note = noteM[1]; return; }
      for (var i = 0; i < panel.fields.length; i++) {
        var f = panel.fields[i], m = part.match(new RegExp('^' + escRe(f.key) + '\\s+(.+?)(?:\\s\\((H|L)\\))?$'));
        if (m) { out[f.key] = m[1]; if (m[2]) out.__flags[f.key] = m[2]; return; }
      }
      out.__extra = (out.__extra ? out.__extra + '; ' : '') + part;
    });
    if (out.__extra) out.__note = (out.__note ? out.__note + ' ' : '') + out.__extra;
    return out;
  }
  function flagFor(f, v) {
    var n = parseFloat(v); if ((f.type && f.type !== 'number') || isNaN(n)) return '';
    if (f.high != null && n > f.high) return 'H';
    if (f.low != null && n < f.low) return 'L';
    return '';
  }
  function flagField(inp) {
    var wrap = inp && inp.closest('.lp-field'); if (!wrap) return '';
    var lo = parseFloat(inp.dataset.low), hi = parseFloat(inp.dataset.high), fl = flagFor({ type: inp.type === 'number' ? 'number' : 'text', low: isNaN(lo) ? undefined : lo, high: isNaN(hi) ? undefined : hi }, inp.value);
    wrap.classList.remove('lp-high', 'lp-low'); wrap.classList.toggle('has-value', inp.value !== '');
    var tag = wrap.querySelector('.lp-flag'); if (fl) { wrap.classList.add(fl === 'H' ? 'lp-high' : 'lp-low'); if (tag) tag.textContent = fl; }
    return fl;
  }
  /* 12 Nov 2026: every panel exam keeps the Positif / Negatif / Others / Not done selector; on "Others" a
     "Value / comment" box (like Urea) appears. Its text is the panel's Note, so it is stored in the same result
     string as the recorded values ("WBC 6.2; Note ...") through the unchanged process.php. */
  function syncOther(row) {
    var sel = D.getElementById('dataResult' + row.dataset.i);
    row.classList.toggle('is-other', !!sel && sel.value === '2');
  }
  function ensureOther(row, parsed) {
    var input = row.querySelector('.lab-row-input'); if (!input) return;
    var o = input.querySelector('.lp-other');
    if (!o) {
      o = D.createElement('input'); o.type = 'text'; o.className = 'lp-other'; o.placeholder = 'Value / comment'; o.autocomplete = 'off';
      o.setAttribute('aria-label', 'Other result, value or comment'); input.appendChild(o);
    }
    if (D.activeElement !== o) o.value = parsed.__note || '';
    o.disabled = global.LABORATORY_ANSWERS_LOCKED === true || row.classList.contains('is-gated') || row.classList.contains('is-rejected');
    syncOther(row);
  }
  function composeFromParsed(parsed, panel, note) {
    var parts = [];
    panel.fields.forEach(function (f) {
      var v = parsed[f.key]; if (v == null || v === '') return;
      var fl = parsed.__flags[f.key] || flagFor(f, v);
      parts.push(f.key + ' ' + v + (fl ? ' (' + fl + ')' : ''));
    });
    /* 17 Nov 2026: a remark alone is stored as the remark only ("P++++"); the word "Note " is kept only to tell a remark from the values when both are in one string */
    return parts.join('; ') + (note ? (parts.length ? '; Note ' : '') + note : '');
  }
  var otherTimers = {};
  D.addEventListener('input', function (e) {
    var t = e.target; if (!t.matches || !t.matches('.lp-other')) return;
    var row = t.closest('.lab-row'); if (!row || !row._panel) return; var i = row.dataset.i;
    (otherTimers[i] = otherTimers[i] || debounce(function () {
      var o = row.querySelector('.lp-other'), cm = D.getElementById('dataComment' + i); if (!o || !cm) return;
      var text = composeFromParsed(parseComment(cm.value, row._panel), row._panel, String(o.value || '').trim().replace(/;/g, ','));
      if (text.length > COMMENT_MAX) { toast('Too long to save', 'Shorten the comment. The result string must stay under ' + COMMENT_MAX + ' characters.', { type: 'danger', ms: 4000 }); return; }
      cm.value = text; saveRow(i);
    }, 700))();
  });
  D.addEventListener('change', function (e) { var t = e.target; if (t.matches && t.matches('[data-lab-result]')) { var rw = t.closest('.lab-row'); if (rw && rw.classList.contains('has-overall')) syncOther(rw); } });
  /* Row: replace the plain controls with value chips + a Record/Edit button */
  function renderRowSummary(row, panel) {
    var i = row.dataset.i, input = row.querySelector('.lab-row-input'); if (!input) return;
    var parsed = parseComment(val('dataComment' + i), panel), chips = [], n = 0, total = 0;
    panel.fields.forEach(function (f) {
      var v = parsed[f.key]; if (v == null || v === '') return; total++;
      if (n++ >= 6) return;
      var fl = parsed.__flags[f.key] || flagFor(f, v);
      chips.push('<span class="lp-chip' + (fl === 'H' ? ' hi' : fl === 'L' ? ' lo' : '') + '"><b>' + esc(f.key) + '</b> ' + esc(v) + (fl ? '<i>' + fl + '</i>' : '') + '</span>');
    });
    if (total > 6) chips.push('<span class="lp-chip more">+' + (total - 6) + ' more</span>');
    if (parsed.__note) chips.push('<span class="lp-chip note" title="' + esc(parsed.__note) + '">Note</span>');
    var box = input.querySelector('.lp-row') || input.appendChild(D.createElement('div'));
    box.className = 'lp-row';
    box.innerHTML = '<div class="lp-chips">' + (chips.length ? chips.join('') : '<span class="muted small">No values recorded</span>') + '</div>'
      + '<button type="button" class="btn small ' + (total ? '' : 'btn-primary') + '" data-lp-open' + (global.LABORATORY_ANSWERS_LOCKED === true || row.classList.contains('is-gated') || row.classList.contains('is-rejected') ? ' disabled' : '') + '>'
      + '<span class="h-icon" data-icon="' + (total ? 'edit' : 'plus') + '"></span> ' + (total ? 'Edit' : 'Record values') + '</button>';
    hydrate(box);
    row.classList.add('has-panel');
    var sel = D.getElementById('dataResult' + i);
    if (panel.overall !== false) { row.classList.add('has-overall'); ensureOther(row, parsed); }   /* the Positif / Negatif / Others selector stays on the row, with a box for Others */
    else if (sel) { sel.value = '2'; sel.dataset.v = '2'; }
  }
  function initPanels(root) {
    (root || D).querySelectorAll('.lab-row').forEach(function (row) { var p = panelFor(row); if (p) { row._panel = p; renderRowSummary(row, p); } });
  }

  /* ---- the modal (one for the page, built on first use) ---- */
  function panelModal() {
    var m = D.getElementById('labPanelModal'); if (m) return m;
    m = D.createElement('div'); m.className = 'modal-overlay'; m.id = 'labPanelModal'; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('aria-hidden', 'true'); m.setAttribute('data-static', '');
    m.innerHTML = '<div class="modal md lp-modal"><div class="modal-header plain"><div class="ava-lg lp-ava"><span class="h-icon" data-icon="flask" style="width:24px;height:24px"></span></div>'
      + '<div class="hd-body"><h2 id="lpTitle"></h2><div class="pat-sub" id="lpSub"></div></div><button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>'
      + '<div class="modal-body"><div class="modal-content"><div class="lp-grid" id="lpGrid"></div>'
      + '<label class="lp-note"><span class="lp-lbl">Note</span><input type="text" id="lpNote" data-lp-note placeholder="Optional remark" autocomplete="off"></label></div></div>'
      + '<div class="modal-footer"><div class="left"><span class="lp-budget" id="lpBudget"></span><span class="muted small" id="lpHint">Enter moves to the next field</span></div>'
      + '<button class="btn" type="button" data-close>Cancel</button><button class="btn btn-primary" type="button" id="lpSave"><span class="h-icon" data-icon="save"></span> Save results</button></div></div>';
    D.body.appendChild(m); hydrate(m);
    m.querySelector('#lpSave').addEventListener('click', savePanel);
    m.addEventListener('input', function (e) { var t = e.target; if (t.matches('[data-lp]') && t.type === 'number') flagField(t); if (t.matches('[data-lp], [data-lp-note]')) composePanel(); });
    m.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || !e.target.matches('input, select')) return;
      e.preventDefault();
      if (e.ctrlKey || e.metaKey) { savePanel(); return; }
      var all = Array.prototype.slice.call(m.querySelectorAll('[data-lp], [data-lp-note]')), n = all.indexOf(e.target);
      if (n > -1 && all[n + 1]) all[n + 1].focus(); else savePanel();
    });
    m.addEventListener('modal:close', function () { modalRow = null; modalPanel = null; });
    return m;
  }
  function openPanel(row) {
    var panel = row._panel || panelFor(row); if (!panel) return;
    if (global.LABORATORY_ANSWERS_LOCKED === true) { toast('Payment required', LOCK_MSG, { type: 'warning' }); return; }
    var m = panelModal(), i = row.dataset.i, parsed = parseComment(val('dataComment' + i), panel);
    modalRow = row; modalPanel = panel;
    var pat = q('.lab-patient .pat-name'), code = q('.lab-patient .care-visit-date');
    m.querySelector('#lpTitle').textContent = row.dataset.name || panel.label;
    m.querySelector('#lpSub').textContent = (pat ? pat.textContent.trim() : '') + (code ? ' · ' + code.textContent.trim() : '') + ' · ' + panel.fields.length + (panel.fields.length === 1 ? ' value' : ' values');
    var html = '';
    panel.fields.forEach(function (f, idx) {
      var id = 'lp_' + idx, v = parsed[f.key] || '', type = f.type || 'number', ctrl;
      if (type === 'select') ctrl = '<select id="' + id + '" data-lp="' + esc(f.key) + '"><option value=""></option>' + (f.options || []).map(function (o) { return '<option' + (o === v ? ' selected' : '') + '>' + esc(o) + '</option>'; }).join('') + '</select>';
      else if (type === 'text') ctrl = '<input type="text" id="' + id + '" data-lp="' + esc(f.key) + '" value="' + esc(v) + '" placeholder="' + esc(f.placeholder || '') + '" autocomplete="off">';
      else ctrl = '<input type="number" inputmode="decimal" step="' + (f.step || 'any') + '" id="' + id + '" data-lp="' + esc(f.key) + '" data-low="' + (f.low != null ? f.low : '') + '" data-high="' + (f.high != null ? f.high : '') + '" value="' + esc(v) + '" autocomplete="off">';
      var range = (f.low != null || f.high != null) ? '<span class="lp-range">' + (f.low != null && f.high != null ? f.low + '-' + f.high : (f.high != null ? '≤ ' + f.high : '≥ ' + f.low)) + (f.unit ? ' ' + esc(f.unit) : '') + '</span>' : '';
      html += '<label class="lp-field" for="' + id + '"><span class="lp-lbl">' + esc(f.label) + '<span class="lp-flag"></span></span><span class="lp-in">' + ctrl + (f.unit ? '<span class="lp-unit">' + esc(f.unit) + '</span>' : '') + '</span>' + range + '</label>';
    });
    m.querySelector('#lpGrid').innerHTML = html;
    m.querySelector('#lpGrid').classList.toggle('single', panel.fields.length === 1);
    m.querySelector('#lpNote').value = parsed.__note || '';
    m.querySelectorAll('[data-lp]').forEach(flagField);
    composePanel();
    UI.openModal(m);
  }
  function composePanel() {
    var m = D.getElementById('labPanelModal'); if (!m || !modalPanel) return { text: '', over: false };
    var parts = [];
    m.querySelectorAll('[data-lp]').forEach(function (el) {
      var v = String(el.value || '').trim(); if (v === '') return;
      var fl = el.type === 'number' ? flagField(el) : '';
      parts.push(el.dataset.lp + ' ' + v.replace(/;/g, ',') + (fl ? ' (' + fl + ')' : ''));
    });
    var base = parts.join('; '), noteEl = m.querySelector('#lpNote'), note = String(noteEl.value || '').trim().replace(/;/g, ',');
    var full = base + (note ? (base ? '; Note ' : '') + note : ''), over = full.length > COMMENT_MAX;
    var budget = m.querySelector('#lpBudget');
    budget.textContent = full.length + ' / ' + COMMENT_MAX + ' characters';
    budget.classList.toggle('warn', !over && full.length > COMMENT_MAX - 30); budget.classList.toggle('over', over);
    m.querySelector('#lpSave').disabled = over || !base;
    return { text: full, over: over, base: base };
  }
  function savePanel() {
    var m = D.getElementById('labPanelModal'); if (!modalRow || !modalPanel) return;
    var c = composePanel();
    if (c.over) { toast('Too long to save', 'Shorten the note. The result string must stay under ' + COMMENT_MAX + ' characters.', { type: 'danger', ms: 4000 }); return; }
    if (!c.base) { toast('Nothing to save', 'Enter at least one value.', { type: 'warning', ms: 2500 }); return; }
    var row = modalRow, panel = modalPanel, i = row.dataset.i;
    var cm = D.getElementById('dataComment' + i), sel = D.getElementById('dataResult' + i);
    if (cm) cm.value = c.text; if (sel && (panel.overall === false || sel.value === '')) { sel.value = '2'; sel.dataset.v = '2'; if (panel.overall !== false) syncOther(row); }   /* an overall result already chosen on the row is kept */
    UI.closeModal(m);
    renderRowSummary(row, panel);
    saveRow(i);
  }
  D.addEventListener('click', function (e) { var b = e.target.closest('[data-lp-open]'); if (b && !b.disabled) openPanel(b.closest('.lab-row')); });

  /* ------------------------------------------- report quick picks (period) --- */
  function pad(n) { return String(n).padStart(2, '0'); }
  function fmtDate(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function presetRange(p) {
    var t = new Date(), a, b;
    if (p === 'today') { a = b = t; }
    else if (p === 'week') { a = new Date(t); a.setDate(t.getDate() - ((t.getDay() + 6) % 7)); b = t; }
    else if (p === 'month') { a = new Date(t.getFullYear(), t.getMonth(), 1); b = t; }
    else if (p === 'lastmonth') { a = new Date(t.getFullYear(), t.getMonth() - 1, 1); b = new Date(t.getFullYear(), t.getMonth(), 0); }
    else if (p === 'quarter') { var q = Math.floor(t.getMonth() / 3) * 3; a = new Date(t.getFullYear(), q, 1); b = t; }
    else if (p === 'year') { a = new Date(t.getFullYear(), 0, 1); b = t; }
    else return null;
    return [fmtDate(a), fmtDate(b)];
  }
  function presetInputs(box) { var f = box.closest('form'); if (!f) return null; var d = f.querySelectorAll('input[type="date"]'); return d.length >= 2 ? [f, d[0], d[1]] : null; }
  function markPresets(box) {
    var io = presetInputs(box); if (!io) return;
    box.querySelectorAll('button[data-preset]').forEach(function (b) { var r = presetRange(b.dataset.preset); b.classList.toggle('active', !!r && io[1].value === r[0] && io[2].value === r[1]); });
  }
  D.addEventListener('click', function (e) {
    var b = e.target.closest('.ll-presets button[data-preset]'); if (!b) return;
    var box = b.closest('.ll-presets'), io = presetInputs(box), r = presetRange(b.dataset.preset); if (!io || !r) return;
    io[1].value = r[0]; io[2].value = r[1]; markPresets(box);
    var need = io[0].querySelector('select[required]');
    if (!need || need.value) { if (io[0].requestSubmit) io[0].requestSubmit(); else io[0].submit(); }
  });
  D.addEventListener('change', function (e) { if (e.target.matches('input[type="date"]')) { var f = e.target.closest('form'); if (f) f.querySelectorAll('.ll-presets').forEach(markPresets); } });
  D.addEventListener('DOMContentLoaded', function () { D.querySelectorAll('.ll-presets').forEach(markPresets); });

  /* ------------------------------------------- table -> CSV (client side) --- */
  D.addEventListener('click', function (e) {
    var b = e.target.closest('[data-csv]'); if (!b) return;
    var t = q(b.dataset.csv); if (!t) return;
    var lines = [];
    t.querySelectorAll('tr').forEach(function (tr) {
      if (tr.hidden || tr.querySelector('.table-empty')) return;
      var cells = Array.prototype.map.call(tr.querySelectorAll('th,td'), function (c) { return '"' + c.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"'; });
      if (cells.length) lines.push(cells.join(','));
    });
    var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = D.createElement('a'); a.href = URL.createObjectURL(blob); a.download = (b.dataset.csvName || 'export') + '.csv'; D.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });

  /* ---------------------------------------------------- view toggles --- */
  D.addEventListener('toggle:change', function (e) {
    var btn = e.target, group = btn.closest('[data-views]'); if (!group) return;
    D.querySelectorAll('[data-view]').forEach(function (v) { v.hidden = v.dataset.view !== btn.dataset.value; });
  });

  /* --------------------------------------- selects that submit on change --- */
  D.addEventListener('change', function (e) { if (e.target.matches('select[data-autosubmit]')) { var f = e.target.closest('form'); if (f) { if (f.requestSubmit) f.requestSubmit(); else f.submit(); } } });

  /* ------------------------------------------------- print buttons --- */
  D.addEventListener('click', function (e) { if (e.target.closest('[data-action="print"]')) global.print(); });

  /* ------------------------------------------- register test picker --- */
  var picker = q('#regPicker');
  if (picker) {
    var pickBoxes = function () { return picker.querySelectorAll('input[name="tests[]"]'); };
    var pickVisible = function (b) { return !b.closest('label').hidden; };
    function pickUpdate() {
      var n = 0; pickBoxes().forEach(function (b) { if (b.checked) n++; });
      q('#pickCount').textContent = n ? n + ' selected' : 'Nothing selected';
      q('#pickOpen').disabled = !n;
      picker.querySelectorAll('.reg-family').forEach(function (f) {
        var all = f.querySelectorAll('input[name="tests[]"]').length, on = f.querySelectorAll('input[name="tests[]"]:checked').length;
        var t = f.querySelector('[data-family-toggle]'); t.checked = all > 0 && on === all; t.indeterminate = on > 0 && on < all;
      });
    }
    picker.addEventListener('change', function (e) {
      if (e.target.matches('[data-family-toggle]')) {
        e.target.closest('.reg-family').querySelectorAll('input[name="tests[]"]').forEach(function (b) { if (pickVisible(b)) b.checked = e.target.checked; });
      }
      pickUpdate();
    });
    D.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pick]');
      if (b) {
        var ids = b.dataset.pick.split(',');
        pickBoxes().forEach(function (x) { x.checked = ids.indexOf(x.value) > -1; });
        q('#regTitle').value = b.dataset.pickTitle || '';
        pickUpdate(); picker.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return;
      }
      var a = e.target.closest('[data-pick-all]');
      if (a) { var on = a.dataset.pickAll === '1'; pickBoxes().forEach(function (x) { if (pickVisible(x)) x.checked = on; }); pickUpdate(); }
    });
    q('#pickSearch').addEventListener('input', function () {
      var v = this.value.trim().toLowerCase();
      picker.querySelectorAll('.reg-test-opt').forEach(function (l) { l.hidden = !!v && l.dataset.text.indexOf(v) === -1; });
      picker.querySelectorAll('.reg-family').forEach(function (f) { f.hidden = !!v && !f.querySelector('.reg-test-opt:not([hidden])'); });
    });
    pickUpdate();

    /* Preview modal: the register page embedded with embed=1; print and PDF act inside the frame. */
    var regModal = q('#regModal'), regFrame = q('#regFrame'), regLoading = q('#regLoading');
    function openRegister(url, title) {
      q('#regModalTitle').textContent = title + ' register';
      q('#regFull').href = url;
      regLoading.hidden = false; regFrame.classList.remove('is-ready');
      regFrame.src = url + (url.indexOf('?') > -1 ? '&' : '?') + 'embed=1';
      UI.openModal('#regModal');
    }
    regFrame.addEventListener('load', function () { regLoading.hidden = true; regFrame.classList.add('is-ready'); });
    regModal.addEventListener('modal:close', function () { regFrame.src = 'about:blank'; });
    D.addEventListener('click', function (e) {
      var o = e.target.closest('[data-reg-open]');
      if (o) { openRegister(o.dataset.regOpen, o.dataset.regTitle || 'Register'); return; }
      if (e.target.closest('#regPdf')) { var w = regFrame.contentWindow; if (w && w.labRegisterPdf) w.labRegisterPdf(); else toast('Not ready', 'The register is still loading.', { type: 'warning', ms: 2500 }); return; }
      if (e.target.closest('#regPrint')) { var pw = regFrame.contentWindow; if (pw) { pw.focus(); pw.print(); } return; }
      if (e.target.closest('#regCsv')) {
        var t = regFrame.contentDocument && regFrame.contentDocument.getElementById('regTable'); if (!t) return;
        var lines = [];
        t.querySelectorAll('tr').forEach(function (tr) { if (tr.querySelector('.table-empty')) return; var cells = Array.prototype.map.call(tr.querySelectorAll('th,td'), function (c) { return '"' + c.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"'; }); if (cells.length) lines.push(cells.join(',')); });
        var blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var a = D.createElement('a'); a.href = URL.createObjectURL(blob); a.download = ((regFrame.contentWindow.LAB_REGISTER || {}).file || 'register.pdf').replace(/\.pdf$/, '') + '.csv'; D.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
      }
    });
    q('#pickForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(this), params = new URLSearchParams();
      fd.forEach(function (v, k) { if (v !== '') params.append(k, v); });
      openRegister('register.php?' + params.toString(), (fd.get('title') || '').trim() || 'Custom register');
    });
  }

  /* ------------------------------------------------------------ boot --- */
  D.addEventListener('DOMContentLoaded', function () {
    initPanels();
    updateCount();
    if (global.LABORATORY_ANSWERS_LOCKED === true) toast('Payment required', LOCK_MSG, { type: 'warning', ms: 5000 });
  });

  /* Legacy globals (kept for any inline handlers still in the wild) */
  global.insertData = saveRow;
  global.refreshInputData = function (id, date, item, i) { refreshCell(id, date, item, i); };
  global.refreshSmsresult = function (id, date, item) { refreshFooter(id, date, item); };
  global.getconsum = function (kw) { getconsum(kw); };
  global.selectLaboratoryAct = function (act, aid) { selectLaboratoryAct(act, aid); };
  global.nodiag = function () { toast('No diagnostic', 'No diagnostic has been recorded for this patient today.', { type: 'warning' }); };
})(window);
