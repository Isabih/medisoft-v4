<?php
/* manager/hmis_indicators.php - HMIS indicators by diagnosis (25 Nov 2026).
   Replaces the stand-alone hmis/hmis_indicator(diags).php with a page on the Manager shell (same layout as
   the Dashboard, Weekly IDSR and HMIS monthly report): login required, no internet needed (no CDN),
   dates default to this month, figures load as soon as an indicator is picked, totals row, export + print.
   Data: app/api/hmis/hmis_indicator_api.php (unchanged contract: ?action=indicators | summary). */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
require __DIR__ . '/sections/shell.php';

$facilityName = '';
try {
    include_once '../link2.php';
    $db = (new Database())->connect();
    $hc = (string) ($db->query('SELECT hc FROM address LIMIT 1')->fetchColumn() ?: '');
    if (trim($hc) !== '') $facilityName = trim($hc) . ' Health Center';
} catch (Throwable $e) { /* the page works without the facility name */ }

$from = (isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'])) ? $_GET['from'] : date('Y-m-01');
$to   = (isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']))   ? $_GET['to']   : date('Y-m-d');
$ind  = isset($_GET['indicator']) ? (string) $_GET['indicator'] : '';
$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };

ms_shell_open([
    'title'    => 'HMIS indicators, diagnosis',
    'active'   => 'hmis_indicators.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/weekly.css', 'assets/css/hmis.css'],
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>HMIS indicators by diagnosis</h1>
                        <p>Cases of each diagnosis counted under an HMIS indicator, by sex and age group<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></p>
                    </div>
                    <div class="page-actions">
                        <button class="btn" id="btnExcel" type="button" disabled><span class="h-icon" data-icon="download"></span> Export Excel</button>
                        <button class="btn" id="btnPrint" type="button" disabled><span class="h-icon" data-icon="print"></span> Print / PDF</button>
                    </div>
                </div>

                <!-- Period + indicator -->
                <form class="period-bar mb-4 no-print" id="periodForm" autocomplete="off" onsubmit="return false">
                    <div class="btn-group" role="group" aria-label="Period presets">
                        <button type="button" class="btn small" data-preset="thismonth">This month</button>
                        <button type="button" class="btn small" data-preset="lastmonth">Last month</button>
                        <button type="button" class="btn small" data-preset="thisyear">This year</button>
                    </div>
                    <div class="date-wrap">
                        <span class="date-label">From</span>
                        <input type="date" id="from" value="<?= $h($from) ?>" required>
                        <span class="date-label">To</span>
                        <input type="date" id="to" value="<?= $h($to) ?>" required>
                    </div>
                    <div class="date-wrap hmis-ind-wrap">
                        <span class="date-label">Indicator</span>
                        <select id="indicator" class="hmis-month hmis-ind" aria-label="HMIS indicator"><option value="">Loading indicators…</option></select>
                    </div>
                    <button type="button" class="btn btn-primary small" id="btnGenerate"><span class="h-icon" data-icon="refresh"></span> Show figures</button>
                </form>

                <div class="alert-box warn hidden no-print" id="msg" role="status"></div>

                <!-- Summary -->
                <div class="stats cols-4 no-print">
                    <div class="stat s1"><div class="label">Total cases</div><div class="value" id="sTotal">–</div><div class="stat-sub" id="sTotalSub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="activity"></span></div></div>
                    <div class="stat s6"><div class="label">Female</div><div class="value" id="sFemale">–</div><div class="stat-sub" id="sFemaleSub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="user"></span></div></div>
                    <div class="stat s7"><div class="label">Male</div><div class="value" id="sMale">–</div><div class="stat-sub" id="sMaleSub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="user"></span></div></div>
                    <div class="stat s2"><div class="label">Under 5 years</div><div class="value" id="sU5">–</div><div class="stat-sub" id="sU5Sub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="baby"></span></div></div>
                </div>

                <!-- Result -->
                <div class="panel report">
                    <div class="panel-header">
                        <div>
                            <h2 id="indTitle">Choose an HMIS indicator</h2>
                            <div class="sub" id="indSub">The diagnoses mapped to it are listed with their cases for the period.</div>
                        </div>
                        <div class="spacer"></div>
                        <label class="switch-label no-print"><input type="checkbox" id="hideZero"> Show only diagnoses with cases</label>
                    </div>
                    <div class="panel-body">
                        <div class="hmis-sheet hmis-ind-sheet" id="sheet">
                            <p class="hmis-empty" id="empty">Pick an indicator above. The figures load straight away.</p>
                            <table class="hidden" id="tbl">
                                <thead>
                                    <tr>
                                        <th rowspan="2" class="c-n">#</th>
                                        <th rowspan="2" class="c-code">Code</th>
                                        <th rowspan="2">Diagnosis</th>
                                        <th colspan="4" class="c-grp">Female</th>
                                        <th colspan="4" class="c-grp">Male</th>
                                        <th rowspan="2" class="c-num">Total</th>
                                    </tr>
                                    <tr>
                                        <th class="c-num">0-4</th><th class="c-num">5-19</th><th class="c-num">20-39</th><th class="c-num">40+</th>
                                        <th class="c-num">0-4</th><th class="c-num">5-19</th><th class="c-num">20-39</th><th class="c-num">40+</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody"></tbody>
                                <tfoot id="tfoot"></tfoot>
                            </table>
                            <p class="hmis-note">Age is the patient's age in whole years on the day of the diagnosis. Each recorded diagnosis counts once.</p>
                        </div>
                    </div>
                </div>
            </section>
<?php ms_shell_close(); ?>
    <script>
    (function () {
        'use strict';
        var API = '../app/api/hmis/hmis_indicator_api.php';
        var KEYS = ['f_0_4', 'f_5_19', 'f_20_39', 'f_40', 'm_0_4', 'm_5_19', 'm_20_39', 'm_40'];
        var $ = function (id) { return document.getElementById(id); };
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        var int = function (v) { var n = parseInt(v, 10); return isNaN(n) ? 0 : n; };
        var fmt = function (n) { return n.toLocaleString('en-US'); };
        var pct = function (a, b) { return b ? Math.round(a * 100 / b) + '% of cases' : ' '; };
        var from = $('from'), to = $('to'), sel = $('indicator'), last = null, wanted = <?= json_encode($ind) ?>;
        var memo = function (v) { try { if (v === undefined) return localStorage.getItem('hzHmisInd') || ''; localStorage.setItem('hzHmisInd', v); } catch (e) { return ''; } };

        function msg(text, kind) {
            var m = $('msg'); m.className = 'alert-box ' + (kind || 'warn') + (text ? '' : ' hidden') + ' no-print'; m.textContent = text || '';
        }
        function getJson(url) {
            return fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) {
                return r.text().then(function (t) {
                    var j; try { j = JSON.parse(t); } catch (e) { throw new Error('The server did not answer correctly (HTTP ' + r.status + ').'); }
                    if (!r.ok || j.status !== 'success') throw new Error(j.message || ('HTTP ' + r.status));
                    return j;
                });
            });
        }
        function busy(on) { $('btnGenerate').disabled = on; $('btnGenerate').classList.toggle('is-busy', on); }

        function loadIndicators() {
            getJson(API + '?action=indicators').then(function (j) {
                var names = (j.data || []).map(function (x) { return String(typeof x === 'string' ? x : (x.hmis_indicator_name || x.hmis_indicator || x.name || '')).trim(); }).filter(Boolean);
                sel.innerHTML = '<option value="">Choose an indicator… (' + names.length + ')</option>' + names.map(function (n) { return '<option>' + esc(n) + '</option>'; }).join('');
                var pick = wanted || memo();
                if (pick && names.indexOf(pick) !== -1) { sel.value = pick; run(); }
            }).catch(function (e) { sel.innerHTML = '<option value="">Indicators could not be loaded</option>'; msg(e.message, 'danger'); });
        }

        function run() {
            msg('');
            var ind = sel.value;
            if (!ind) return msg('Choose an HMIS indicator.');
            if (!from.value || !to.value) return msg('Choose both dates.');
            if (from.value > to.value) return msg('The start date is after the end date.');
            memo(ind);
            history.replaceState(null, '', '?' + new URLSearchParams({ from: from.value, to: to.value, indicator: ind }));
            busy(true);
            $('indTitle').textContent = ind; $('indSub').textContent = 'Loading…';
            getJson(API + '?' + new URLSearchParams({ action: 'summary', hmis_indicator: ind, date_from: from.value, date_to: to.value }))
                .then(function (j) { paint(ind, j.data || []); })
                .catch(function (e) { msg(e.message, 'danger'); $('indSub').textContent = ''; })
                .then(function () { busy(false); });
        }

        function paint(ind, rows) {
            last = { ind: ind, rows: rows };
            var tot = KEYS.reduce(function (o, k) { o[k] = 0; return o; }, {}), grand = 0, withCases = 0;
            $('tbody').innerHTML = rows.map(function (r, i) {
                var sum = 0, cells = KEYS.map(function (k) { var v = int(r[k]); tot[k] += v; sum += v; return '<td class="c-num' + (v ? '' : ' z') + '">' + v + '</td>'; }).join('');
                grand += sum; if (sum) withCases++;
                return '<tr class="' + (sum ? 'has-cases' : 'is-zero') + '"><td class="c-n">' + (i + 1) + '</td><td class="c-code">' + esc(r.code) + '</td><td>' + esc(r.english_diagnosis_name) + '</td>' + cells + '<td class="c-num c-tot">' + sum + '</td></tr>';
            }).join('');
            $('tfoot').innerHTML = rows.length ? '<tr><td></td><td></td><td>Total</td>' + KEYS.map(function (k) { return '<td class="c-num">' + tot[k] + '</td>'; }).join('') + '<td class="c-num c-tot">' + grand + '</td></tr>' : '';
            $('tbl').classList.toggle('hidden', !rows.length);
            $('empty').classList.toggle('hidden', !!rows.length);
            $('empty').textContent = rows.length ? '' : 'No diagnosis is mapped to this indicator.';
            var fem = tot.f_0_4 + tot.f_5_19 + tot.f_20_39 + tot.f_40, mal = grand - fem, u5 = tot.f_0_4 + tot.m_0_4;
            $('sTotal').textContent = fmt(grand); $('sTotalSub').textContent = withCases + ' of ' + rows.length + ' diagnoses with cases';
            $('sFemale').textContent = fmt(fem); $('sFemaleSub').textContent = pct(fem, grand);
            $('sMale').textContent = fmt(mal); $('sMaleSub').textContent = pct(mal, grand);
            $('sU5').textContent = fmt(u5); $('sU5Sub').textContent = pct(u5, grand);
            $('indSub').textContent = rows.length + ' diagnos' + (rows.length === 1 ? 'is' : 'es') + ' · ' + from.value + ' to ' + to.value;
            $('btnExcel').disabled = $('btnPrint').disabled = !rows.length;
        }

        document.querySelectorAll('[data-preset]').forEach(function (b) {
            b.addEventListener('click', function () {
                var d = new Date(), f, t = new Date(d);
                if (b.dataset.preset === 'thismonth') f = new Date(d.getFullYear(), d.getMonth(), 1);
                if (b.dataset.preset === 'lastmonth') { f = new Date(d.getFullYear(), d.getMonth() - 1, 1); t = new Date(d.getFullYear(), d.getMonth(), 0); }
                if (b.dataset.preset === 'thisyear') f = new Date(d.getFullYear(), 0, 1);
                var iso = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
                from.value = iso(f); to.value = iso(t);
                if (sel.value) run();
            });
        });
        sel.addEventListener('change', run);
        $('btnGenerate').addEventListener('click', run);
        $('hideZero').addEventListener('change', function () { document.body.classList.toggle('hide-zero', this.checked); });
        $('btnPrint').addEventListener('click', function () { window.print(); });
        $('btnExcel').addEventListener('click', function () {
            if (!last) return;
            var html = '<html><head><meta charset="utf-8"></head><body><h3>HMIS indicator: ' + esc(last.ind) + '</h3><p>'
                + esc(<?= json_encode($facilityName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>) + ' · ' + from.value + ' to ' + to.value + '</p>' + $('tbl').outerHTML + '</body></html>';
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['﻿' + html], { type: 'application/vnd.ms-excel' }));
            a.download = 'HMIS_indicator_' + last.ind.replace(/[^A-Za-z0-9]+/g, '_').slice(0, 40) + '_' + from.value + '_' + to.value + '.xls';
            document.body.appendChild(a); a.click(); a.remove();
        });
        loadIndicators();
    })();
    </script>
</body>

</html>
