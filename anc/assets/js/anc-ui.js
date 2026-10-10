/* ANC forms — friendliness layer (13 Sep 2026).
   Presentation only. Nothing here changes what is saved:
   - Every short-choice <select> (2–4 short options, e.g. Yes/No, Negative/Positive/
     Unknown, C/S/AVD/SVD) gets one-click segmented buttons. The <select> stays in
     the DOM, keeps its name/id/required/disabled, and is what the form submits;
     the buttons only set its value and fire 'change', so every existing listener
     (dependent "specify" groups, risk warning, ancBindForm) runs exactly as before.
   - Empty "No records" tables are collapsed to a one-line note so the form is
     not pushed down by an empty grid.
   Safe to load on any page: it only touches selects inside .anc-card. */
(function () {
    'use strict';
    /* A page may widen the one-click rule before this script loads, e.g. the maternity
       shell sets window.ANC_UI = {maxOpts: 6, maxLabel: 60} so its 5-6 option / long-label
       selects (mode of delivery, proteinuria, symptoms...) become buttons too. ANC keeps
       the defaults. Labels longer than 16 chars render as wrapping chips (.anc-yn--wrap). */
    var CFG = window.ANC_UI || {};
    var MAX_OPTS = CFG.maxOpts || 4, MAX_LABEL = CFG.maxLabel || 16, POLL_MS = 1000, WRAP_AT = 16;

    function realOptions(sel) {
        var out = [];
        for (var i = 0; i < sel.options.length; i++) {
            var o = sel.options[i], t = (o.textContent || '').trim();
            var isPlaceholder = o.value === '' || /^(\.\.\.|--|-)?\s*select/i.test(t) || /^(\.\.\.|--)/.test(t);
            if (!isPlaceholder) out.push(o);
        }
        return out;
    }
    function eligible(sel) {
        if (sel.multiple || sel.dataset.ancYn) return false;
        if (!sel.closest('.anc-card')) return false;
        var opts = realOptions(sel);
        if (sel.dataset.ancForce) return opts.length >= 2;   /* a form may opt a longer list in (chips) */
        if (opts.length < 2 || opts.length > MAX_OPTS) return false;
        for (var i = 0; i < opts.length; i++) {
            if ((opts[i].textContent || '').replace(/\s+/g, ' ').trim().length > MAX_LABEL) return false;
        }
        return true;
    }
    function build(sel) {
        var opts = realOptions(sel);
        var seg = document.createElement('div');
        seg.className = 'anc-yn';
        var txt = function (o) { return (o.textContent || '').replace(/\s+/g, ' ').trim(); };
        if (opts.length > 6 || opts.some(function (o) { return txt(o).length > WRAP_AT; })) seg.classList.add('anc-yn--wrap');
        seg.setAttribute('role', 'group');
        opts.forEach(function (o) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'anc-yn-b';
            b.dataset.val = o.value;
            b.textContent = txt(o);
            b.addEventListener('click', function () {
                if (sel.disabled) return;
                sel.value = o.value;
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                sel.dispatchEvent(new Event('input', { bubbles: true }));
                /* Maternity's labour-guide forms autosave on BLUR, not change; the
                   segmented control never blurs the (hidden) select, so fire it too.
                   Guarded to .autosave selects so ANC (which saves on change) is untouched. */
                if (sel.classList.contains('autosave')) sel.dispatchEvent(new Event('blur', { bubbles: true }));
                sync(sel, seg);
            });
            seg.appendChild(b);
        });
        sel.dataset.ancYn = '1';
        sel.classList.add('anc-yn-src');   // visually hidden but still focusable for validation bubbles
        sel.insertAdjacentElement('afterend', seg);
        sel.addEventListener('change', function () { sync(sel, seg); });
        sync(sel, seg);
        /* the field becomes a question row: label left, compact control right. The
           row layout lives on an inner wrapper so the cell keeps its own inline
           display (conditional "specify" groups are shown/hidden by the form's JS). */
        var cell = sel.closest('.anc-f, [class*="col-"]');
        if (cell && !cell.classList.contains('anc-q')) {
            cell.classList.add('anc-q');
            var inner = document.createElement('div'); inner.className = 'anc-q-in';
            var label = cell.querySelector('label');
            cell.insertBefore(inner, cell.firstChild);
            if (label) inner.appendChild(label);
            inner.appendChild(sel);
            inner.appendChild(seg);
            var grid = cell.parentElement;
            if (grid && grid.classList.contains('anc-grid')) grid.classList.add('anc-grid--q');
        }
    }

    /* ---------- multi-selects (select all that apply) become tap chips ----------
       The listbox stays (hidden) and keeps its options' selected state; chips toggle
       option.selected and fire 'change', so the form's own handlers (e.g. the heart
       disease tag list) run unchanged. */
    function buildMulti(sel) {
        if (sel.dataset.ancMulti || !sel.closest('.anc-card')) return;
        sel.dataset.ancMulti = '1';
        var wrap = document.createElement('div'); wrap.className = 'anc-chips';
        var opts = realOptions(sel);
        opts.forEach(function (o) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'anc-chip'; b.dataset.val = o.value;
            b.textContent = (o.textContent || '').trim();
            b.addEventListener('click', function () {
                if (sel.disabled) return;
                o.selected = !o.selected;
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                if (sel.classList.contains('autosave')) sel.dispatchEvent(new Event('blur', { bubbles: true }));
                syncMulti(sel, wrap);
            });
            wrap.appendChild(b);
        });
        sel.classList.add('anc-yn-src');
        sel.insertAdjacentElement('afterend', wrap);
        sel.addEventListener('change', function () { syncMulti(sel, wrap); });
        syncMulti(sel, wrap);
        var mcell = sel.closest('.anc-f, [class*="col-"]');
        if (mcell) mcell.classList.add('anc-multi');   // spans the row, so chips never make a tall cell
    }

    /* ---------- each form's Save row becomes a bar that sticks to the bottom of
       the scroll area while that form is in view. The buttons are moved, not
       cloned, so their type/onclick/ids are untouched. ---------- */
    function stickyActions() {
        document.querySelectorAll('.anc-card form').forEach(function (form) {
            if (form.dataset.ancActions) return;
            var submit = form.querySelector('button[type="submit"]');
            if (!submit) return;
            form.dataset.ancActions = '1';
            var bar = document.createElement('div'); bar.className = 'anc-actions';
            /* if Save already sits in a button row, move that whole row */
            var row = submit.parentElement;
            var isRow = row && row !== form && row.querySelectorAll('button').length === row.children.length && row.children.length <= 4;
            if (isRow) { while (row.firstChild) bar.appendChild(row.firstChild); row.remove(); }
            else {
                bar.appendChild(submit);
                var cancel = form.querySelector('button[type="button"][onclick*="reset"], button[type="button"][onclick*="hide"], button[type="button"][onclick*="Cancel"], #btn-cancel');
                if (cancel) bar.appendChild(cancel);
            }
            form.appendChild(bar);
        });
    }
    function syncMulti(sel, wrap) {
        /* some forms keep their own chosen-list (a tag box next to the select) and
           clear the listbox after each pick; read that too so the chip stays lit */
        var cell = sel.closest('.anc-f, [class*="col-"]');
        var tagBox = cell ? cell.querySelector('#selected_tags, .anc-tags, [id$="_tags"]') : null;
        var tagText = tagBox ? tagBox.textContent : '';
        wrap.querySelectorAll('.anc-chip').forEach(function (b) {
            var o = Array.prototype.find.call(sel.options, function (x) { return x.value === b.dataset.val; });
            var on = (o && o.selected) || (tagText && b.textContent && tagText.indexOf(b.textContent) !== -1);
            b.classList.toggle('is-on', !!on);
            b.disabled = sel.disabled;
        });
    }
    function sync(sel, seg) {
        var v = sel.value, dis = sel.disabled;
        var any = false;
        seg.querySelectorAll('.anc-yn-b').forEach(function (b) {
            var on = b.dataset.val === v && v !== '';
            b.classList.toggle('is-on', on);
            b.disabled = dis;
            if (on) any = true;
        });
        seg.classList.toggle('is-empty', !any);
        seg.classList.toggle('is-disabled', dis);
    }
    function enhanceSelects(root) {
        (root || document).querySelectorAll('.anc-card select').forEach(function (sel) {
            if (sel.multiple) { buildMulti(sel); return; }
            if (eligible(sel)) build(sel);
        });
    }
    /* programmatic fills (jQuery .val() on edit) do not fire change: re-sync cheaply */
    function pollSync() {
        document.querySelectorAll('select.anc-yn-src').forEach(function (sel) {
            var seg = sel.nextElementSibling;
            if (!seg) return;
            if (seg.classList.contains('anc-yn')) sync(sel, seg);
            else if (seg.classList.contains('anc-chips')) syncMulti(sel, seg);
        });
    }

    /* on a failed submit, point at the unanswered required choices */
    function markInvalidOnSubmit() {
        document.querySelectorAll('.anc-card form').forEach(function (form) {
            if (form.dataset.ancInv) return;
            form.dataset.ancInv = '1';
            form.addEventListener('submit', function () {
                form.querySelectorAll('select.anc-yn-src[required]').forEach(function (sel) {
                    var seg = sel.nextElementSibling, bad = sel.value === '';
                    if (seg && seg.classList.contains('anc-yn')) seg.classList.toggle('is-invalid', bad);
                    var cell = sel.closest('.anc-q'); if (cell) cell.classList.toggle('anc-invalid-note', bad);
                });
            }, true);
        });
    }

    /* empty-state tables: one quiet line instead of a header row + "No records" */
    function compactEmptyTables() {
        document.querySelectorAll('.anc-card table').forEach(function (t) {
            var tb = t.tBodies[0]; if (!tb) return;
            var rows = tb.rows;
            var none = rows.length === 0;
            var placeholder = rows.length === 1 && rows[0].cells.length === 1 && /no records|no data|no entries|nothing/i.test(rows[0].textContent);
            t.classList.toggle('anc-empty', none || placeholder);
            /* a table with no rows at all would render as nothing: say so */
            var note = t.nextElementSibling && t.nextElementSibling.classList.contains('anc-empty-note') ? t.nextElementSibling : null;
            if (none && !note) { note = document.createElement('div'); note.className = 'anc-empty-note'; note.textContent = 'Nothing recorded yet'; t.insertAdjacentElement('afterend', note); }
            else if (!none && note) note.remove();
        });
    }

    /* ---------- plain cards (no data-toggle) in a sub-tab that has several of them
       also fold: first open, the rest as one-line bars. Follow-up has five. ---------- */
    function foldPlainCards() {
        document.querySelectorAll('.tab-pane').forEach(function (pane) {
            if (pane.querySelector('.tab-pane')) return;          // container pane (the ANC record step), not a sub-tab
            var cards = Array.prototype.filter.call(pane.querySelectorAll('.anc-card'), function (c) {
                var h = c.querySelector(':scope > .card-header'); return h && !h.hasAttribute('data-toggle');
            });
            if (cards.length < 2) return;
            cards.forEach(function (c, i) {
                var h = c.querySelector(':scope > .card-header'); if (h.dataset.ancAcc) return;
                var body = h.nextElementSibling; if (!body) return;
                h.dataset.ancAcc = '1'; h.classList.add('anc-acc-h');
                var badge = document.createElement('span'); badge.className = 'anc-acc-n';
                var title = h.firstElementChild;
                if (title && title.tagName === 'SPAN') title.insertAdjacentElement('afterend', badge);
                else { var sp = document.createElement('span'); sp.textContent = h.childNodes[0] && h.childNodes[0].nodeType === 3 ? h.childNodes[0].textContent.trim() : ''; if (sp.textContent) { h.childNodes[0].remove(); h.insertBefore(sp, h.firstChild); sp.insertAdjacentElement('afterend', badge); } else h.appendChild(badge); }
                var chev = document.createElement('i'); chev.className = 'fas fa-chevron-down anc-sec-chev'; (badge.previousElementSibling || h).insertAdjacentElement('afterend', chev);
                var setOpen = function (open) { body.hidden = !open; h.classList.toggle('is-open', open); chev.classList.toggle('fa-chevron-up', open); chev.classList.toggle('fa-chevron-down', !open); };
                var refresh = function () { var n = countFilled(body); badge.textContent = n ? n + ' filled' : ''; };
                h.addEventListener('click', function (e) { if (e.target.closest('button')) return; setOpen(body.hidden); }, true);
                body.addEventListener('change', refresh); body.addEventListener('input', refresh);
                body.addEventListener('invalid', function () { if (body.hidden) setOpen(true); }, true);
                setOpen(i === 0); refresh();
            });
        });
    }

    /* ---------- filled-field counting (shared by the section badges) ---------- */
    function countFilled(scope) {
        var n = 0;
        scope.querySelectorAll('input, select, textarea').forEach(function (el) {
            if (el.type === 'hidden' || el.type === 'button' || el.type === 'submit') return;
            if (el.type === 'checkbox' || el.type === 'radio') { if (el.checked) n++; return; }
            if (el.readOnly) return;
            if (el.value && String(el.value).trim() !== '') n++;
        });
        return n;
    }

    /* ---------- Consultation: one section open at a time ----------
       The cards use .card-header[data-toggle=collapse] + a jQuery collapse() call
       that Bootstrap 5 never registers (BS loads before jQuery) -- so the headers
       get their own toggle here. First section open, the rest folded, each header
       shows how many fields are filled. */
    function accordionCards() {
        var heads = document.querySelectorAll('.anc-card .card-header[data-toggle="collapse"]');
        if (!heads.length) return;
        var first = true;
        heads.forEach(function (h) {
            if (h.dataset.ancAcc) return;
            var sel = h.getAttribute('data-target'); var body = sel ? document.querySelector(sel) : null;
            if (!body) return;
            h.dataset.ancAcc = '1';
            h.classList.add('anc-acc-h');
            var badge = document.createElement('span'); badge.className = 'anc-acc-n';
            /* count sits beside the title; the Refresh button stays on the right */
            var title = h.firstElementChild;
            if (title && title.tagName === 'SPAN') title.insertAdjacentElement('afterend', badge); else h.appendChild(badge);
            var setOpen = function (open) {
                body.classList.toggle('show', open);
                body.style.display = open ? '' : 'none';
                h.classList.toggle('is-open', open);
                var ic = h.querySelector('i.fas'); if (ic) { ic.classList.toggle('fa-chevron-up', open); ic.classList.toggle('fa-chevron-down', !open); }
            };
            var refresh = function () { var n = countFilled(body); badge.textContent = n ? n + ' filled' : ''; };
            h.__ancSetOpen = setOpen; h.__ancRefresh = refresh;
            setOpen(first); first = false; refresh();
            /* capture + stopImmediatePropagation: runs before, and instead of, the broken jQuery handler */
            h.addEventListener('click', function (e) {
                if (e.target.closest('button')) return;      // the header's Refresh button keeps working
                e.stopImmediatePropagation(); e.preventDefault();
                setOpen(!h.classList.contains('is-open'));
            }, true);
            body.addEventListener('change', refresh); body.addEventListener('input', refresh);
            /* a required field left blank inside a folded section must be visible for
               the browser's validation bubble, or the submit silently fails */
            body.addEventListener('invalid', function () { if (!h.classList.contains('is-open')) setOpen(true); }, true);
        });
    }

    /* ---------- Follow-up package (and any long single form with .form-section-title
       headings): fold each titled block, first open, badge with filled count, plus
       Expand all / Collapse all. Sections stay inside the same <form>, so Save All
       is unchanged. ---------- */
    function foldTitledSections(form) {
        if (!form || form.dataset.ancFold) return;
        var titles = Array.prototype.slice.call(form.querySelectorAll(':scope > .form-section-title'));
        if (titles.length < 3) return;                    // not worth folding a short form
        form.dataset.ancFold = '1';
        var ctl = document.createElement('div'); ctl.className = 'anc-fold-ctl';
        ctl.innerHTML = '<button type="button" class="anc-fold-all" data-open="1">Expand all</button><span>&middot;</span><button type="button" class="anc-fold-all" data-open="0">Collapse all</button>';
        form.insertBefore(ctl, titles[0]);
        var secs = [];
        titles.forEach(function (t, i) {
            var body = document.createElement('div'); body.className = 'anc-sec-body';
            var n = t.nextSibling;
            while (n && !(n.nodeType === 1 && (n.classList.contains('form-section-title') || n.matches('.mt-3.d-flex, .alert')))) {
                var nx = n.nextSibling; body.appendChild(n); n = nx;
            }
            t.parentNode.insertBefore(body, n);
            t.classList.add('anc-sec-h');
            var badge = document.createElement('span'); badge.className = 'anc-acc-n'; t.appendChild(badge);
            var chev = document.createElement('i'); chev.className = 'fas fa-chevron-down anc-sec-chev'; t.appendChild(chev);
            var setOpen = function (open) { body.hidden = !open; t.classList.toggle('is-open', open); chev.classList.toggle('fa-chevron-up', open); chev.classList.toggle('fa-chevron-down', !open); };
            var refresh = function () { var k = countFilled(body); badge.textContent = k ? k + ' filled' : ''; };
            t.addEventListener('click', function () { setOpen(body.hidden); });
            body.addEventListener('change', refresh); body.addEventListener('input', refresh);
            body.addEventListener('invalid', function () { if (body.hidden) setOpen(true); }, true);
            setOpen(i === 0); refresh();
            secs.push(setOpen);
        });
        ctl.addEventListener('click', function (e) {
            var b = e.target.closest('.anc-fold-all'); if (!b) return;
            var open = b.dataset.open === '1'; secs.forEach(function (f) { f(open); });
        });
    }
    function foldLongForms() {
        var f = document.getElementById('form-followup-package'); if (f) foldTitledSections(f);
    }

    /* ---------- health-education style checkboxes become tap chips (CSS does the
       look; here we just make sure the label wraps the whole chip target) ---------- */
    function chipChecks() {
        document.querySelectorAll('.anc-card .form-check').forEach(function (fc) {
            if (fc.dataset.ancChip) return; fc.dataset.ancChip = '1';
            var inp = fc.querySelector('.form-check-input'); if (!inp) return;
            fc.addEventListener('click', function (e) {
                if (e.target === inp || e.target.tagName === 'LABEL') return;   // native behaviour
                inp.checked = !inp.checked; inp.dispatchEvent(new Event('change', { bubbles: true }));
            });
            var paint = function () { fc.classList.toggle('is-on', inp.checked); };
            inp.addEventListener('change', paint); paint();
        });
    }

    /* ---------- small ergonomics ---------- */
    function ergonomics() {
        document.querySelectorAll('.anc-card input[type="number"]').forEach(function (i) { if (!i.getAttribute('inputmode')) i.setAttribute('inputmode', 'decimal'); });
    }
    /* first empty field gets focus when an ANC sub-section is opened */
    function focusOnShow() {
        document.addEventListener('shown.bs.tab', function (e) {
            var t = e.target && e.target.getAttribute('data-bs-target'); if (!t) return;
            var pane = document.querySelector(t); if (!pane || !pane.querySelector('.anc-card')) return;
            var el = pane.querySelector('.anc-card form input:not([type=hidden]):not([readonly]):not(.anc-yn-src), .anc-card form select:not(.anc-yn-src), .anc-card form textarea');
            if (el && !el.value) { try { el.focus({ preventScroll: true }); } catch (x) {} }
        });
    }

    /* ---------- read-only lists (lab tests, medicines, consumables) come from the
       host orders, which are placed in the OTHER steps of this modal after the page
       loaded. The ANC sections only fetch once at load, so re-fetch on every show. */
    function refreshOnShow() {
        var map = {
            '#tab-investigation': function () {
                if (typeof loadWomanTests === 'function' && window.patientId) loadWomanTests(window.patientId, (window.HZ_CARE && HZ_CARE.date) || new Date().toISOString().slice(0, 10));
            },
            '#tab-treatment': function () {
                if (typeof loadMedAdmin === 'function' && window.patientId) loadMedAdmin(window.patientId, 'woman');
                if (typeof loadMedAdmin === 'function' && window.partnerId) loadMedAdmin(window.partnerId, 'partner');
            },
            '#tab-consumables': function () {
                if (typeof loadConsommables === 'function' && window.patientId) loadConsommables(window.patientId, 'woman');
                if (typeof loadConsommables === 'function' && window.partnerId) loadConsommables(window.partnerId, 'partner');
            }
        };
        document.addEventListener('shown.bs.tab', function (e) {
            var t = e.target && e.target.getAttribute('data-bs-target');
            if (t && map[t]) { try { map[t](); } catch (x) {} }
        });
    }

    /* ---------- discharged visit = read only. The host marks the ANC fields
       disabled when the woman is discharged, but missed the HIV branch, the whole
       follow-up package and every Save button. The page sets window.ANC_DISCHARGED;
       here every ANC form is locked the same way and says why. ---------- */
    function lockDischarged() {
        if (!window.ANC_DISCHARGED) return;
        document.querySelectorAll('.anc-card form').forEach(function (form) {
            if (form.dataset.ancLocked) return;
            form.dataset.ancLocked = '1';
            form.classList.add('is-locked');
            form.querySelectorAll('input:not([type=hidden]), select, textarea, button').forEach(function (el) {
                if (el.classList.contains('anc-refresh')) return;
                el.disabled = true;
            });
            var note = document.createElement('div');
            note.className = 'anc-locked-note';
            note.innerHTML = '<i class="fas fa-lock"></i> This visit is discharged \u2014 the record is read only.';
            form.insertBefore(note, form.firstChild);
        });
        /* buttons that open forms or delete rows */
        document.querySelectorAll('.anc-card [data-edit], .anc-card [data-del], .anc-card [data-delete], .anc-card [onclick*="showFollowupPackage"], .anc-card [onclick*="ancShowConsForm"]').forEach(function (b) { b.disabled = true; });
    }

    /* ---------- native alert() -> non-blocking toast. The ANC scripts still call
       alert() for save results and errors; a native alert freezes the page and the
       care modal. confirm() is left alone (it must return a value). ---------- */
    function toasts() {
        if (window.__ancToast) return; window.__ancToast = true;
        var host = document.createElement('div'); host.className = 'anc-toasts'; document.body.appendChild(host);
        var native = window.alert;
        /* 7 Oct 2026 (code quality pass): the ANC scripts call ancToast() (anc.js) explicitly; it lands here.
           window.alert stays overridden for host scripts that still alert(). */
        window.ancToastShow = window.alert = function (msg) {
            try {
                var text = String(msg == null ? '' : msg);
                var bad = /error|fail|not saved|invalid|denied|cannot|unable|exception/i.test(text);
                var el = document.createElement('div'); el.className = 'anc-toast' + (bad ? ' is-bad' : ' is-ok');
                el.innerHTML = '<span class="anc-toast-t"></span><button type="button" class="anc-toast-x" aria-label="Dismiss">&times;</button>';
                el.querySelector('.anc-toast-t').textContent = text;
                el.querySelector('.anc-toast-x').addEventListener('click', function () { el.remove(); });
                host.appendChild(el);
                if (!bad) setTimeout(function () { el.classList.add('is-out'); setTimeout(function () { el.remove(); }, 300); }, 5000);
            } catch (e) { try { native(msg); } catch (x) {} }
        };
    }

    function init() {
        toasts();
        enhanceSelects();
        markInvalidOnSubmit();
        compactEmptyTables();
        accordionCards();
        foldPlainCards();
        foldLongForms();
        stickyActions();
        chipChecks();
        ergonomics();
        focusOnShow();
        refreshOnShow();
        lockDischarged();
        setInterval(function () { pollSync(); compactEmptyTables(); }, POLL_MS);
        /* selects added later (forms rendered on demand). Non-re-entrant and
           debounced: the observer is disconnected while we write, so our own
           inserts can never re-trigger it (see care-modal.js, 12 Sep regression). */
        var busy = false, timer = null, mo;
        function run() {
            if (busy) return;
            busy = true;
            try { mo.disconnect(); enhanceSelects(); markInvalidOnSubmit(); compactEmptyTables(); accordionCards(); foldPlainCards(); foldLongForms(); stickyActions(); chipChecks(); ergonomics(); lockDischarged(); }
            catch (e) { /* never let a form quirk take the page down */ }
            finally { mo.observe(document.body, { childList: true, subtree: true }); busy = false; }
        }
        mo = new MutationObserver(function (m) {
            if (busy) return;
            var need = false;
            for (var i = 0; i < m.length; i++) { if (m[i].addedNodes && m[i].addedNodes.length) { need = true; break; } }
            if (!need) return;
            clearTimeout(timer); timer = setTimeout(run, 150);
        });
        mo.observe(document.body, { childList: true, subtree: true });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
