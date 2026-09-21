<?php
/**
 * Complaints for one visit -- the single copy, included by every consultation
 * page in this module:
 *
 *   opd/plaintes.php          -> OPD Adults and the six services that share
 *                                opd/opd-adult.php (ophthalmology, dentistry,
 *                                mental health, emergency, physiotherapy,
 *                                inter-transfer)
 *   pcmi/plaintes.php         -> PCIME white, red and yellow
 *
 * Those four files are one-line wrappers so a fix here reaches all of them.
 * (Before 12 Sep there were three copies, and pcmi/plaintes-red.php and
 * plaintes-yellow.php still held an older one that fetched over cURL from a
 * hardcoded /hie/medisoft/ path. Nothing includes them now; they are on the
 * delete-by-hand list.)
 *
 * Every write goes through the host's own endpoint, app/api/plaintes/
 * plaintes_api.php, which creates the plainte if it is new and writes
 * vital_sign id 9 for the visit. Nothing here touches a table directly.
 *
 * No CDN. The previous version loaded Tom-Select from jsdelivr, so at a
 * health centre with no internet the complaint box never appeared -- and with
 * no complaint on file the host also keeps the diagnosis form shut.
 */

if (defined('HZ_COMPLAINTS_INCLUDED')) return;   // a page may include it twice
define('HZ_COMPLAINTS_INCLUDED', 1);

if (session_status() === PHP_SESSION_NONE) session_start();   // the page already started one

$hz_cmp_client  = $_GET['client_id'] ?? null;
$hz_cmp_service = $_GET['service'] ?? null;
$hz_cmp_date    = $_GET['date'] ?? date('Y-m-d');
$hz_cmp_user    = $_SESSION['user_id'] ?? null;

/* BASE_URL is the CURRENT script's directory (link_base_url.php), so inside
   opd/ it ends /opd/, inside cpn/ /cpn/, inside pcmi/ /pcmi/. Everything reaches the
   app root through '../', never through a literal install path. */
$hz_cmp_root = defined('BASE_URL') ? BASE_URL . '../' : '../';
$hz_cmp_api  = $hz_cmp_root . 'app/api/plaintes/plaintes_api.php';
$hz_cmp_top  = $hz_cmp_root . 'care/api/plaintes_top.php';
?>
<!-- id="plaintes-select" stays on the input: js/care-modal.js finds the widget by it -->
<div class="col-md-7 hz-cmp-widget" id="hzCmp">
    <span class="hz-field-label">Plaintes / complaints</span>

    <div class="hz-cmp-box">
        <div class="hz-cmp-inputwrap">
            <svg class="hz-cmp-ico" viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="#9aa3b1" stroke-width="1.8" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
            <input type="search" id="plaintes-select" class="hz-cmp-input" autocomplete="off" spellcheck="false"
                   placeholder="Type a complaint and press Enter&hellip;" aria-label="Add a complaint"
                   aria-describedby="hzCmpHint" role="combobox" aria-expanded="false" aria-controls="hzCmpSug">
            <button type="button" class="hz-cmp-add" id="hzCmpAdd" hidden>Add</button>
        </div>
        <div class="hz-cmp-sug" id="hzCmpSug" role="listbox" hidden></div>
    </div>

    <div class="hz-cmp-quick" id="hzCmpQuick" hidden>
        <span class="hz-cmp-quick-l">Often here</span>
        <span class="hz-cmp-quick-b"></span>
    </div>

    <div id="plaintes-label" class="hz-cmp-list" aria-live="polite"></div>
    <p class="hz-cmp-msg" id="hzCmpMsg" hidden></p>
</div>

<script>
(function () {
    'use strict';
    var API   = <?= json_encode($hz_cmp_api) ?>;
    var TOP   = <?= json_encode($hz_cmp_top) ?>;
    var BASE  = {
        client_id: <?= json_encode((string) $hz_cmp_client) ?>,
        service:   <?= json_encode((string) $hz_cmp_service) ?>,
        user_id:   <?= json_encode((string) $hz_cmp_user) ?>,
        date:      <?= json_encode((string) $hz_cmp_date) ?>
    };
    var LONG = 90;   // characters: longer than this is usually several complaints in one

    var input = document.getElementById('plaintes-select');
    var sug   = document.getElementById('hzCmpSug');
    var list  = document.getElementById('plaintes-label');
    var quick = document.getElementById('hzCmpQuick');
    var msg   = document.getElementById('hzCmpMsg');
    var addBtn = document.getElementById('hzCmpAdd');
    if (!input || !list) return;

    /* items: [{ text, state: 'saved'|'saving'|'removing'|'failed', err, at }]
       state is what the nurse is told. A row that failed to save stays on
       screen as FAILED with a retry -- it is never left looking saved. */
    var items = [], sugRows = [], sugAt = -1, tmr = null, topRows = [];

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
    function norm(s) { return String(s == null ? '' : s).replace(/\s+/g, ' ').trim(); }
    function same(a, b) { return norm(a).toLowerCase() === norm(b).toLowerCase(); }
    function hhmm() { var d = new Date(); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
    function say(kind, text) {
        if (!text) { msg.hidden = true; msg.textContent = ''; return; }
        msg.hidden = false; msg.className = 'hz-cmp-msg is-' + kind; msg.textContent = text;
    }

    function post(mode, comment) {
        return fetch(API + '?mode=' + mode, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(Object.assign({}, BASE, { comment: comment }))
        }).then(function (r) {
            return r.text().then(function (t) {
                var j = null; try { j = JSON.parse(t); } catch (e) {}
                if (!r.ok || !j || j.status !== 'success') {
                    throw new Error((j && (j.message || j.error)) || ('the server answered ' + r.status));
                }
                return j;
            });
        });
    }

    function render() {
        if (!items.length) {
            list.innerHTML = '<div class="hz-cmp-empty">No complaint saved for this visit yet.'
                + '<span>Medisoft keeps the diagnosis form shut until at least one is on file.</span></div>';
        } else {
            list.innerHTML = items.map(function (it, i) {
                var st = it.state === 'saving' ? '<span class="hz-cmp-st is-busy">saving&hellip;</span>'
                       : it.state === 'removing' ? '<span class="hz-cmp-st is-busy">removing&hellip;</span>'
                       : it.state === 'failed' ? '<span class="hz-cmp-st is-err">' + esc(it.err || 'NOT saved') + '</span>'
                       : '<span class="hz-cmp-st">' + (it.at ? 'saved ' + esc(it.at) : 'on file') + '</span>';
                var act = it.state === 'failed'
                    ? '<button type="button" class="hz-cmp-retry" data-i="' + i + '">Try again</button>'
                      + '<button type="button" class="remove-item hz-cmp-x" data-value="' + esc(it.text) + '" data-i="' + i + '" aria-label="Drop it">&times;</button>'
                    : '<button type="button" class="remove-item hz-cmp-x" data-value="' + esc(it.text) + '" data-i="' + i + '" aria-label="Remove ' + esc(it.text) + '"' + (it.state === 'removing' ? ' disabled' : '') + '>&times;</button>';
                /* .badge is what js/care-modal.js reads for the overview summary */
                return '<div class="hz-cmp-item' + (it.state === 'failed' ? ' is-failed' : '') + (it.flash ? ' is-flash' : '') + '">'
                     + '<span class="badge hz-cmp-t">' + esc(it.text) + '</span>' + st + act + '</div>';
            }).join('');
        }
        paintQuick();
    }

    function flash(text) {
        var it = items.filter(function (x) { return same(x.text, text); })[0];
        if (!it) return;
        it.flash = true; render();
        setTimeout(function () { it.flash = false; render(); }, 900);
        say('warn', '“' + norm(text) + '” is already on the list.');
    }

    function add(text) {
        text = norm(text);
        if (!text) return;
        if (items.some(function (x) { return same(x.text, text); })) { flash(text); return; }
        say('', '');
        if (text.length > LONG) say('warn', 'That is long for one complaint. If it is several, add them one at a time — the register and the reports read them separately.');
        var it = { text: text, state: 'saving' };
        items.push(it); render();
        post('insert', text).then(function () {
            it.state = 'saved'; it.at = hhmm(); render();
        }).catch(function (e) {
            it.state = 'failed'; it.err = 'NOT saved: ' + e.message; render();
            say('err', '“' + text + '” was NOT saved. It is not on the patient’s record until it says saved.');
        });
    }

    function retry(i) {
        var it = items[i]; if (!it) return;
        it.state = 'saving'; it.err = ''; render(); say('', '');
        post('insert', it.text).then(function () { it.state = 'saved'; it.at = hhmm(); render(); })
            .catch(function (e) { it.state = 'failed'; it.err = 'NOT saved: ' + e.message; render(); });
    }

    function drop(i) {
        var it = items[i]; if (!it) return;
        if (it.state === 'failed') { items.splice(i, 1); render(); say('', ''); return; }   // never saved: just take it off the screen
        var was = it.state;
        it.state = 'removing'; render();
        post('delete', it.text).then(function () {
            items = items.filter(function (x) { return x !== it; }); render(); say('', '');
        }).catch(function (e) {
            it.state = was; render();
            say('err', '“' + it.text + '” could NOT be removed: ' + e.message + '. It is still on the record.');
        });
    }

    function load() {
        fetch(API + '?mode=initial&client_id=' + encodeURIComponent(BASE.client_id) + '&date=' + encodeURIComponent(BASE.date), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (rows) {
                if (!Array.isArray(rows)) rows = [];
                items = rows.map(function (r) { return { text: norm(r.plainte), state: 'saved' }; }).filter(function (r) { return r.text; });
                render();
            })
            .catch(function () {
                /* say so: an empty list here would read as "this visit has no complaints" */
                list.innerHTML = '<div class="hz-cmp-empty is-err">The complaints already on file could not be loaded.'
                    + '<span>Nothing is lost — reload the page. Do not re-enter them until you can see them.</span></div>';
            });
    }

    /* ---- suggestions from the host's own list ---- */
    function closeSug() { sug.hidden = true; sug.innerHTML = ''; sugRows = []; sugAt = -1; input.setAttribute('aria-expanded', 'false'); }
    function paintSug() {
        if (!sugRows.length) { closeSug(); return; }
        sug.innerHTML = sugRows.map(function (r, i) {
            return '<button type="button" role="option" class="hz-cmp-sug-b' + (i === sugAt ? ' is-on' : '') + '" data-v="' + esc(r) + '">' + esc(r) + '</button>';
        }).join('');
        sug.hidden = false; input.setAttribute('aria-expanded', 'true');
    }
    function search(q) {
        fetch(API + '?mode=fetch&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (rows) {
                if (!Array.isArray(rows)) rows = [];
                var here = {}; items.forEach(function (i) { here[norm(i.text).toLowerCase()] = 1; });
                sugRows = rows.map(function (r) { return norm(r.plainte || r); })
                              .filter(function (t) { return t && !here[t.toLowerCase()]; })
                              .slice(0, 8);
                sugAt = -1; paintSug();
            })
            .catch(function () { closeSug(); });   // typing still works: Enter saves what was typed
    }

    input.addEventListener('input', function () {
        var q = norm(this.value);
        addBtn.hidden = !q;
        clearTimeout(tmr);
        if (q.length < 2) { closeSug(); return; }
        tmr = setTimeout(function () { search(q); }, 180);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!sugRows.length) return;
            e.preventDefault();
            sugAt = e.key === 'ArrowDown' ? Math.min(sugAt + 1, sugRows.length - 1) : Math.max(sugAt - 1, -1);
            paintSug();
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            var v = (sugAt >= 0 && sugRows[sugAt]) ? sugRows[sugAt] : this.value;
            add(v); this.value = ''; addBtn.hidden = true; closeSug(); this.focus();
            return;
        }
        if (e.key === 'Escape') { closeSug(); }
    });
    addBtn.addEventListener('click', function () { add(input.value); input.value = ''; addBtn.hidden = true; closeSug(); input.focus(); });
    sug.addEventListener('click', function (e) {
        var b = e.target.closest('[data-v]'); if (!b) return;
        add(b.dataset.v); input.value = ''; addBtn.hidden = true; closeSug(); input.focus();
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('#hzCmp')) closeSug(); });

    list.addEventListener('click', function (e) {
        var r = e.target.closest('.hz-cmp-retry'); if (r) return retry(Number(r.dataset.i));
        var x = e.target.closest('.remove-item'); if (x) return drop(Number(x.dataset.i));
    });

    /* ---- the complaints this facility records most often ---- */
    function paintQuick() {
        if (!topRows.length) { quick.hidden = true; return; }
        var here = {}; items.forEach(function (i) { here[norm(i.text).toLowerCase()] = 1; });
        var show = topRows.filter(function (t) { return !here[t.toLowerCase()]; }).slice(0, 8);
        if (!show.length) { quick.hidden = true; return; }
        quick.querySelector('.hz-cmp-quick-b').innerHTML = show.map(function (t) {
            return '<button type="button" class="hz-cmp-chip" data-v="' + esc(t) + '">' + esc(t) + '</button>';
        }).join('');
        quick.hidden = false;
    }
    quick.addEventListener('click', function (e) {
        var b = e.target.closest('[data-v]'); if (!b) return;
        add(b.dataset.v); input.focus();
    });
    fetch(TOP + '?service=' + encodeURIComponent(BASE.service) + '&limit=12', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (!j || j.status !== 'success' || !Array.isArray(j.rows)) return;
            topRows = j.rows.map(function (r) { return norm(r.plainte); }).filter(Boolean);
            paintQuick();
        })
        .catch(function () { /* convenience only: the row stays hidden */ });

    render();
    load();
})();
</script>
