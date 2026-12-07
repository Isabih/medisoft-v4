/* manager/assets/js/hmis-send.js - "Send to HMIS" on Manager > HMIS reports (29 Nov 2026).
   One dialog, three steps:
     1. HMIS account  - the user's own HMIS personal access token (saved encrypted on the server, never shown again)
     2. Figures       - what the report sends for this month, by HMIS dataset (preview, nothing leaves Medisoft)
     3. Check / Send  - Check = HMIS dry run (validates, stores nothing); Confirm send = the real import
   Talks only to ../hmis/api/*.php; the browser never sees the token and never calls HMIS itself.
   Opened by the button #btnHmisSend (data-hs-month="YYYY-MM", data-hs-open="1" when the month has ended). */
(function () {
    'use strict';
    var btn = document.getElementById('btnHmisSend');
    var dlg = document.getElementById('hmisSendDlg');
    if (!btn || !dlg) return;

    var API = '../hmis/api/';
    // data-hs-* (not data-month): the page script treats every [data-month] element as a period preset and submits the form
    var month = btn.dataset.hsMonth, monthLabel = btn.dataset.hsLabel, isOpen = btn.dataset.hsOpen === '1';
    var $ = function (sel) { return dlg.querySelector(sel); };
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var num = function (n) { return Number(n || 0).toLocaleString(); };
    var plural = function (n, w) { return num(n) + ' ' + w + (n === 1 ? '' : 's'); };
    var state = { token: null, facility: null, preview: null, checked: false };

    /* ------------------------------------------------------------------ server calls */
    function call(file, method, body) {
        var opt = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
        if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
        return fetch(API + file, opt).then(function (r) {
            return r.text().then(function (t) {
                var j; try { j = JSON.parse(t); } catch (e) { j = { ok: false, code: 'server', error: 'Unexpected answer from the server (HTTP ' + r.status + ').' }; }
                j.httpStatus = r.status;
                // signed out (15 idle minutes, or the account was deactivated): back to the login page
                if (r.status === 401 && (j.code === 'idle' || j.code === 'disabled' || j.code === 'auth')) { window.location.href = '../login.php' + (j.code === 'idle' ? '?idle=1' : ''); }
                return j;
            });
        }, function () { return { ok: false, code: 'network', error: 'Medisoft did not answer. Check the connection to the server.' }; });
    }
    function busy(b, on) { if (b) { b.classList.toggle('loading', on); b.disabled = on; } }
    function msg(sel, kind, html) { var el = $(sel); el.innerHTML = html ? '<div class="alert-box ' + kind + '"><span class="h-icon" data-icon="' + (kind === 'success' ? 'check' : kind === 'info' ? 'info' : 'alert') + '"></span><div>' + html + '</div></div>' : ''; icons(); }
    function icons() { if (window.Icons && Icons.hydrate) Icons.hydrate(dlg); }   // manager/assets/js/icons.js

    /* ------------------------------------------------------------------ open / close */
    function open() {
        dlg.hidden = false; document.body.classList.add('hs-lock');
        $('#hsMonth').textContent = monthLabel;
        state.checked = false; $('#hsResult').innerHTML = ''; msg('#hsActMsg', '', '');
        renderActions();
        loadAccount(); loadPreview();
        setTimeout(function () { $('.hs-close').focus(); }, 30);
    }
    function close() { dlg.hidden = true; document.body.classList.remove('hs-lock'); btn.focus(); }
    btn.addEventListener('click', open);
    dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.closest('.hs-close')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dlg.hidden) close(); });

    /* ------------------------------------------------------------------ 1. HMIS account */
    function loadAccount() {
        $('#hsAccount').innerHTML = '<div class="hs-muted">Loading…</div>';
        call('hmis_token.php', 'GET').then(function (j) {
            if (!j.ok) { $('#hsAccount').innerHTML = ''; msg('#hsAccMsg', 'danger', esc(j.error)); return; }
            state.token = j.token && j.token.status === 'active' ? j.token : null;
            state.facility = j.facility;
            if (j.token && j.token.status !== 'active') msg('#hsAccMsg', 'warn', '<b>Your saved HMIS token no longer works.</b>HMIS refused it (expired or revoked). Create a new one in HMIS and save it below.');
            else msg('#hsAccMsg', '', '');
            renderAccount(); renderActions();
        });
    }
    function renderAccount() {
        var t = state.token, f = state.facility, h = '';
        if (t) {
            var exp = t.expires_on ? ' · expires ' + esc(t.expires_on) : '';
            h = '<div class="hs-acct"><span class="badge hs-ok"><span class="dot"></span>Connected</span>'
              + '<div><b>' + esc(t.hmis_username || 'HMIS user') + '</b> · token …' + esc(t.token_hint) + exp
              + '</div><span class="spacer"></span><button type="button" class="btn small" data-act="change">Change token</button>'
              + '<button type="button" class="btn small btn-outline-danger" data-act="remove">Remove</button></div>'
              + facilityPicker(t.org_units || [], f);
            $('#hsAccount').innerHTML = h;
        } else {
            $('#hsAccount').innerHTML = tokenForm();
        }
        icons();
    }
    /* Which HMIS facility the figures go to. An HMIS account often covers a health centre and its health posts. */
    function ouOptions(list, current) {
        return (current ? '' : '<option value="" disabled selected>Choose the facility…</option>')
            + list.map(function (o) { return '<option value="' + esc(o.id) + '"' + (current === o.id ? ' selected' : '') + '>' + esc(o.name) + ' (' + esc(o.id) + ')</option>'; }).join('');
    }
    function facilityPicker(list, f) {
        if (list.length <= 1) return '<div class="hs-fac"><span class="hs-muted">Sends for</span> <b>' + esc(f ? f.name : '–') + '</b>' + (f ? ' <span class="hs-muted">(' + esc(f.org_unit) + ')</span>' : '') + '</div>';
        return '<div class="hs-fac"><label class="hs-field"><span>Sends for (facility in HMIS)</span>'
            + '<select id="hsFacility">' + ouOptions(list, f ? f.org_unit : '') + '</select></label>'
            + '<button type="button" class="btn small" id="hsFacSave" data-act="facility" disabled>Use this facility</button>'
            + '<span class="hs-muted">Your HMIS account can enter data for ' + list.length + ' facilities. The figures of this Medisoft go to the one chosen here.</span></div>';
    }
    function tokenForm(orgUnits) {
        var ou = '';
        if (orgUnits && orgUnits.length) {
            ou = '<label class="hs-field"><span>Facility this Medisoft reports for</span><select id="hsOrgUnit" required>'
               + ouOptions(orgUnits, '') + '</select></label>';
        }
        return '<form id="hsTokenForm" class="hs-token" autocomplete="off">'
            + '<p class="hs-muted">Each user sends with their own HMIS account. In HMIS: <b>profile → Edit profile → Personal access tokens → Generate new token</b> '
            + '(type <i>Server/script context</i>, methods GET and POST, expiry e.g. 90 days). Copy the token (HMIS shows it once) and paste it here.</p>'
            + '<div class="hs-row"><label class="hs-field hs-grow"><span>HMIS access token</span>'
            + '<input type="password" id="hsToken" placeholder="d2p_…" spellcheck="false" autocomplete="off" required></label>'
            + '<label class="hs-field"><span>Expires on (optional)</span><input type="date" id="hsExpires"></label></div>'
            + ou
            + '<div class="hs-row"><button type="submit" class="btn btn-primary small" id="hsSaveToken"><span class="h-icon" data-icon="lock"></span> Verify and save</button>'
            + (state.token ? '<button type="button" class="btn small" data-act="cancel">Cancel</button>' : '')
            + '<span class="hs-muted">Medisoft checks the token with HMIS, then keeps it encrypted. It is never shown again.</span></div></form>';
    }
    dlg.addEventListener('click', function (e) {
        var a = e.target.closest('[data-act]'); if (!a) return;
        var act = a.dataset.act;
        if (act === 'change') { $('#hsAccount').innerHTML = tokenForm(); icons(); $('#hsToken').focus(); }
        if (act === 'cancel') renderAccount();
        if (act === 'facility') {
            var sel = $('#hsFacility'), name = sel.options[sel.selectedIndex].text;
            busy(a, true);
            call('hmis_facility.php', 'POST', { orgUnit: sel.value }).then(function (j) {
                busy(a, false);
                if (!j.ok) { msg('#hsAccMsg', 'danger', esc(j.error)); return; }
                state.facility = j.facility; state.checked = false; $('#hsResult').innerHTML = '';
                renderAccount(); renderActions();
                msg('#hsAccMsg', 'success', '<b>Facility changed.</b>The figures now go to ' + esc(name) + '. Check again before sending.');
            });
        }
        if (act === 'remove') {
            if (!confirm('Remove your HMIS token from Medisoft?\n\nAlso revoke it in HMIS: profile → Personal access tokens.')) return;
            busy(a, true);
            call('hmis_token.php', 'DELETE').then(function (j) {
                busy(a, false);
                if (!j.ok) { msg('#hsAccMsg', 'danger', esc(j.error)); return; }
                state.token = null; state.checked = false; renderAccount(); renderActions();
                msg('#hsAccMsg', 'info', 'Token removed from Medisoft. Remember to revoke it in HMIS too.');
            });
        }
    });
    dlg.addEventListener('change', function (e) {
        if (e.target.id === 'hsFacility') $('#hsFacSave').disabled = !e.target.value || (state.facility && e.target.value === state.facility.org_unit);
    });
    dlg.addEventListener('submit', function (e) {
        if (e.target.id !== 'hsTokenForm') return;
        e.preventDefault();
        var b = $('#hsSaveToken'), ou = $('#hsOrgUnit');
        var body = { token: $('#hsToken').value.trim(), expiresOn: $('#hsExpires').value || null };
        if (ou) body.orgUnit = ou.value;
        busy(b, true); msg('#hsAccMsg', '', '');
        call('hmis_token.php', 'POST', body).then(function (j) {
            busy(b, false);
            if (j.ok) {
                state.token = j.token; state.facility = j.facility; state.checked = false;
                renderAccount(); renderActions();
                msg('#hsAccMsg', 'success', '<b>HMIS account connected.</b>' + esc(j.token.hmis_username || 'Your account') + ' can now send for ' + esc(j.facility ? j.facility.name : 'this facility') + '.');
                if (!state.preview) loadPreview();
                return;
            }
            if (j.code === 'choose_facility') {
                var keep = body.token, keepExp = body.expiresOn;
                $('#hsAccount').innerHTML = tokenForm(j.org_units); icons();
                $('#hsToken').value = keep; if (keepExp) $('#hsExpires').value = keepExp;
                msg('#hsAccMsg', 'info', esc(j.error));
                return;
            }
            msg('#hsAccMsg', 'danger', esc(j.error || 'The token could not be saved.'));
        });
    });

    /* ------------------------------------------------------------------ 2. figures (preview) */
    function loadPreview() {
        $('#hsFigures').innerHTML = '<div class="hs-muted">Reading the report…</div>';
        call('hmis_send.php', 'POST', { period: month, mode: 'preview' }).then(function (j) {
            if (!j.ok) { state.preview = null; $('#hsFigures').innerHTML = ''; msg('#hsFigMsg', 'danger', esc(j.error)); renderActions(); return; }
            state.preview = j; msg('#hsFigMsg', '', '');
            var total = 0, h = '<div class="hs-ds">';
            j.datasets.forEach(function (d) {
                total += d.values.length;
                h += '<details class="hs-dsrow"><summary><b>' + esc(d.name) + '</b><span class="hs-muted"> · ' + plural(d.values.length, 'figure') + ' · period ' + esc(d.period) + '</span></summary>'
                   + '<table class="hs-table"><tbody>' + d.values.map(function (v) { return '<tr><td>' + esc(v.label) + '</td><td class="num">' + num(v.value) + '</td></tr>'; }).join('') + '</tbody></table></details>';
            });
            h += '</div>';
            if (!j.datasets.length) h = '<div class="hs-muted">The report has no figures to send for ' + esc(monthLabel) + '.</div>';
            else h = '<p class="hs-lead"><b>' + plural(total, 'figure') + '</b> in <b>' + plural(j.datasets.length, 'HMIS dataset') + '</b>, taken from this report. Open a dataset to see its figures.</p>' + h;
            var notes = (j.notes || []).concat((j.warnings || []).map(function (w) { return w.key + ': ' + w.warning; }));
            if (notes.length) h += '<details class="hs-notes"><summary>Not sent (' + notes.length + ')</summary><ul>' + notes.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('') + '</ul>'
                + '<p class="hs-muted">Rows the report does not compute are left out on purpose: HMIS would store an empty cell sent as 0 as a real zero. Enter them in HMIS directly.</p></details>';
            if ((j.localErrors || []).length) h += '<div class="alert-box danger"><div><b>Figures HMIS would refuse</b>' + j.localErrors.map(function (e) { return esc(e.key + ': ' + e.error); }).join('<br>') + '</div></div>';
            $('#hsFigures').innerHTML = h; renderActions();
        });
    }

    /* ------------------------------------------------------------------ 3. check / send */
    function renderActions() {
        var ready = !!state.token && !!state.preview && state.preview.datasets.length > 0;
        var c = $('#hsCheck'), s = $('#hsSend');
        c.disabled = !ready || !isOpen;
        s.disabled = !ready || !isOpen || !state.checked;
        if (!isOpen) msg('#hsActMsg', 'info', '<b>' + esc(monthLabel) + ' has not ended yet.</b>HMIS opens a month for data entry only after it ends. Choose a past month above.');
        else if (!state.token) msg('#hsActMsg', 'info', 'Connect your HMIS account (step 1) to check and send.');
        else if (!state.checked && !$('#hsResult').innerHTML) msg('#hsActMsg', '', '');
    }
    $('#hsCheck').addEventListener('click', function () { run('check', this); });
    $('#hsSend').addEventListener('click', function () {
        var n = 0; (state.preview.datasets || []).forEach(function (d) { n += d.values.length; });
        var fac = state.facility ? state.facility.name + ' (' + state.facility.org_unit + ')' : 'this facility';
        if (!confirm('Send ' + n + ' figures for ' + monthLabel + ' to HMIS, facility ' + fac + '?\n\nValues already in HMIS for this month are replaced by these.')) return;
        run('send', this);
    });
    function run(mode, b) {
        busy(b, true); msg('#hsActMsg', 'info', mode === 'check' ? 'HMIS is checking the figures (nothing is saved)…' : 'Sending to HMIS…');
        $('#hsResult').innerHTML = '';
        call('hmis_send.php', 'POST', { period: month, mode: mode, complete: mode === 'send' && $('#hsComplete').checked }).then(function (j) {
            busy(b, false);
            if (j.code === 'no_token' || j.code === 'no_facility' || j.code === 'hmis_auth') { state.token = null; state.checked = false; loadAccount(); }
            if (!j.ok && !j.datasets) { msg('#hsActMsg', 'danger', esc(j.error || 'Failed.') + (j.errors ? '<br>' + j.errors.map(function (e) { return esc(e.key + ': ' + e.error); }).join('<br>') : '')); renderActions(); return; }
            showResult(j, mode);
        });
    }
    function showResult(j, mode) {
        var problems = 0, h = '<table class="hs-table hs-res"><thead><tr><th>Dataset</th><th>Result</th><th class="num">Figures</th>'
            + (mode === 'send' ? '<th class="num">Imported</th><th class="num">Updated</th><th class="num">Unchanged</th>' : '') + '</tr></thead><tbody>';
        (j.datasets || []).forEach(function (d) {
            var ok = d.status === 'SUCCESS' && !d.conflicts.length;
            if (!ok) problems++;
            var badge = ok ? '<span class="badge hs-ok"><span class="dot"></span>' + (mode === 'send' ? 'Sent' : 'OK') + '</span>'
                : d.status === 'WARNING' ? '<span class="badge hs-warn"><span class="dot"></span>' + d.conflicts.length + ' refused</span>'
                : '<span class="badge hs-bad"><span class="dot"></span>' + esc(d.status) + '</span>';
            var ic = d.importCount || {};
            h += '<tr><td>' + esc(d.name) + (d.completed ? ' <span class="hs-muted">· marked complete</span>' : '') + '</td><td>' + badge + '</td><td class="num">' + num(d.values) + '</td>'
               + (mode === 'send' ? '<td class="num">' + num(ic.imported) + '</td><td class="num">' + num(ic.updated) + '</td><td class="num">' + num(ic.ignored) + '</td>' : '') + '</tr>';
            if (d.error && !d.conflicts.length) h += '<tr class="hs-conf"><td colspan="6">' + esc(d.error) + '</td></tr>';
            d.conflicts.forEach(function (c) {
                h += '<tr class="hs-conf"><td colspan="6"><b>' + esc((c.labels || []).join(', ') || c.code) + '</b> – ' + esc(c.hint || c.message) + ' <span class="hs-muted">(' + esc(c.code) + ')</span></td></tr>';
            });
        });
        h += '</tbody></table>';
        $('#hsResult').innerHTML = h;
        if (j.code === 'hmis_auth') { msg('#hsActMsg', 'danger', esc(j.error) + (j.datasets.length && mode === 'send' ? ' The datasets listed were sent before HMIS refused the token.' : '')); state.checked = false; renderActions(); return; }
        if (mode === 'check') {
            state.checked = !!j.canSend;
            msg('#hsActMsg', j.canSend ? 'success' : 'warn', j.canSend
                ? '<b>HMIS accepts every figure for ' + esc(state.facility ? state.facility.name : 'this facility') + '.</b>Nothing was saved yet. Press <b>Confirm send</b> to send them.'
                : '<b>HMIS refused ' + problems + ' dataset(s).</b>Correct the figures in Medisoft (or wait until the period opens), then check again.');
        } else {
            state.checked = false;
            msg('#hsActMsg', problems ? 'warn' : 'success', problems
                ? '<b>Sent, with problems.</b>The figures HMIS accepted are saved; the refused ones are listed.'
                : '<b>Sent to HMIS.</b>Unchanged = the value was already the same in HMIS. Sending again later replaces the values; nothing is doubled.');
        }
        renderActions();
    }
})();
