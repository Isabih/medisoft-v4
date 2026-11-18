<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 30000);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: ../login.php");
  exit;
}

require "../link.php";
require "../php/reports-header.php";
require "php/manage_weekly.php";
require "sections/manage_weekly.php";
$hc = hc($link);

// ---- Reporting period (unchanged logic) ----
if (isset($_POST['from'])) {
  $from = $_POST['from'];
  $to = $_POST['to'];
  $year = date("Y", strtotime($from));
  $month = date("m", strtotime($from));
  $day = date("d", strtotime($from));
  $date1 = new DateTime($year . '-' . $month . '-' . $day);
  $date2 = new DateTime($to);
  $interval = $date1->diff($date2);
  $totalDays = $interval->days;
  $weeks = floor($totalDays / 7) + 1;
  $periods = date("F-Y", strtotime($from));
} else {
  $from = date('Y-m-d');
  $to = date('Y-m-d');
  $year = date("Y", strtotime($from));
  $weeks = date('W');
  $periods = date("F-Y", strtotime($from));
}

// ---- Epidemiological week (ISO 8601, Monday–Sunday) ----
// Previously $weeks held the number of weeks spanned by the range (usually 1), and the year was
// the calendar year. IDSR uses the ISO week number and ISO week-year (29 Dec may be week 1).
$fromTs = strtotime($from);
$toTs = strtotime($to);
$epiWeekFrom = (int) date('W', $fromTs);
$epiWeekTo = (int) date('W', $toTs);
$year = date('o', $fromTs);
$weeks = ($epiWeekFrom === $epiWeekTo && date('o', $toTs) === $year)
  ? (string) $epiWeekFrom
  : (date('o', $toTs) === $year
      ? $epiWeekFrom . '–' . $epiWeekTo
      : 'W' . $epiWeekFrom . ' ' . $year . ' – W' . $epiWeekTo . ' ' . date('o', $toTs));
$isWholeWeek = date('N', $fromTs) == 1 && ($toTs - $fromTs) === 6 * 86400;

// ---- View helpers (display only) ----
$fmtDate = function ($d) { return date('j M Y', strtotime($d)); };
$rangeText = $from === $to ? $fmtDate($from) : $fmtDate($from) . ' – ' . $fmtDate($to);
$facilityName = ucwords(strtolower($hc)) . ' Health Center';

require __DIR__ . '/sections/shell.php';
ms_shell_open([
  'title'    => 'Weekly IDSR report',
  'active'   => 'weekly.php',
  'facility' => $facilityName,
  'css'      => ['assets/css/weekly.css'],
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>Weekly IDSR report</h1>
                        <p>Integrated Disease Surveillance &amp; Response · <?= htmlspecialchars($facilityName) ?> · <?= htmlspecialchars($rangeText) ?></p>
                    </div>
                    <div class="page-actions">
                        <button class="btn" id="btnExcel" type="button"><span class="h-icon" data-icon="download"></span> Export Excel</button>
                        <button class="btn" id="btnPrint" type="button"><span class="h-icon" data-icon="print"></span> Print / PDF</button>
                    </div>
                </div>

                <!-- Reporting period -->
                <form class="period-bar mb-4 no-print" method="post" action="" id="periodForm" autocomplete="off">
                    <div class="btn-group" role="group" aria-label="Period presets">
                        <button type="button" class="btn small" data-preset="thisweek">This week</button>
                        <button type="button" class="btn small" data-preset="lastweek">Last week</button>
                        <button type="button" class="btn small" data-preset="today">Today</button>
                    </div>
                    <div class="date-wrap" id="dateWrap">
                        <span class="date-label">From</span>
                        <input type="date" id="from" name="from" value="<?= htmlspecialchars($from) ?>" required>
                        <span class="date-label">To</span>
                        <input type="date" id="to" name="to" value="<?= htmlspecialchars($to) ?>" required>
                    </div>
                    <button type="submit" name="generate" class="btn btn-primary small" id="btnGenerate"><span class="h-icon" data-icon="refresh"></span> Generate report</button>
                    <span class="range-label">Weeks run Monday–Sunday</span>
                </form>

                <!-- Summary (computed from the report below) -->
                <div class="stats cols-4 no-print">
                    <div class="stat s1">
                        <div class="label">Priority disease cases</div>
                        <div class="value" id="sumPriority">–</div>
                        <div class="stat-sub" id="sumPrioritySub">&nbsp;</div>
                        <div class="icon-pill"><span class="h-icon" data-icon="activity"></span></div>
                    </div>
                    <div class="stat s6" id="statImmediate">
                        <div class="label">Immediately reportable cases</div>
                        <div class="value" id="sumImmediate">–</div>
                        <div class="stat-sub" id="sumImmediateSub">&nbsp;</div>
                        <div class="icon-pill"><span class="h-icon" data-icon="alert"></span></div>
                    </div>
                    <div class="stat s7">
                        <div class="label">Diseases with cases</div>
                        <div class="value" id="sumDiseases">–</div>
                        <div class="stat-sub">Across both tables</div>
                        <div class="icon-pill"><span class="h-icon" data-icon="list"></span></div>
                    </div>
                    <div class="stat s2">
                        <div class="label">Epidemiological week</div>
                        <div class="value"><?= htmlspecialchars($weeks) ?></div>
                        <div class="stat-sub">Year <?= htmlspecialchars($year) ?><?= $isWholeWeek ? '' : ' · partial week' ?></div>
                        <div class="icon-pill"><span class="h-icon" data-icon="calendar"></span></div>
                    </div>
                </div>

                <div class="protocol-banner hidden no-print" id="immediateBanner">
                    <span class="h-icon" data-icon="alert"></span>
                    <div><b>Immediately reportable disease recorded</b><span id="immediateList"></span></div>
                    <span class="badge b-danger">Notify within 24 h</span>
                </div>

                <!-- The report -->
                <div class="panel report">
                    <div class="panel-header no-print">
                        <div>
                            <h2>IDSR weekly reporting form</h2>
                            <div class="sub"><?= htmlspecialchars($rangeText) ?></div>
                        </div>
                        <div class="spacer"></div>
                        <label class="switch-label"><input type="checkbox" id="hideZero"> Show only diseases with cases</label>
                    </div>

                    <div class="panel-body">
                        <div class="print-only print-header">
                            <h1>IDSR Weekly Reporting Form</h1>
                            <div class="meta">Period: <?= htmlspecialchars($rangeText) ?><br>Printed <?= date('j M Y H:i') ?></div>
                        </div>

                        <div class="alert-box warn no-print" id="dqWarn">
                            <span class="h-icon" data-icon="alert"></span>
                            <div><b>Deaths are not recorded in Medisoft</b>Cells marked <em>–</em> have no data source yet. Fill them in by hand from the ward and maternity registers before submitting. The printed form leaves them blank.</div>
                        </div>

                        <dl class="report-meta">
                            <div><dt>Facility name</dt><dd><?= htmlspecialchars($hc) ?></dd></div>
                            <div><dt>Year of reporting</dt><dd><?= htmlspecialchars($year) ?></dd></div>
                            <div><dt>Epidemiological week</dt><dd><?= htmlspecialchars($weeks) ?></dd></div>
                            <div><dt>Reporting period</dt><dd><?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?></dd></div>
                        </dl>

                        <div class="section-title">Priority diseases</div>
                        <div class="table-wrap">
                            <table class="tbl compact idsr-tbl" id="tblPriority" data-name="Priority diseases">
                                <thead><tr><th>#</th><th>Disease</th><th class="num">Cases</th><th class="num">Deaths</th></tr></thead>
                                <tbody>
                                    <?php
                                    // MAPPED TO YOUR EXISTING DISEASES WHERE POSSIBLE
                                    td_four(1, 'Flu syndrome', $from, $to, '', 3);
                                    td_four(2, 'Non bloody Diarrhoea under 5yrs', $from, $to, '', 0);
                                    td_four(3, 'Simple Malaria', $from, $to, '', 4);
                                    td_four(4, 'Severe pneumonia under 5yrs', $from, $to, '', 0);
                                    td_four(5, 'Brucellosis', $from, $to, '', 0);
                                    td_four(6, 'COVID-19', $from, $to, '', 0);
                                    td_four(7, 'Rabies exposure (Dog/mammals bite)', $from, $to, '', 0);
                                    td_four(8, 'Trypanosomiasis', $from, $to, '', 0);
                                    ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="section-title">Immediately reportable diseases <span class="muted" style="text-transform:none;letter-spacing:0;font-weight:500">— cases and deaths reported the same week</span></div>
                        <div class="table-wrap">
                            <table class="tbl compact idsr-tbl" id="tblImmediate" data-name="Immediately reportable diseases">
                                <thead><tr><th>#</th><th>Disease</th><th class="num">Cases</th><th class="num">Deaths</th></tr></thead>
                                <tbody>
                                    <?php
                                    td_four(1, 'Acute hemorrhagic fever syndrome Ebola', $from, $to, '', 0);
                                    td_four('', 'Acute hemorrhagic fever syndrome Marburg', $from, $to, '', 0);
                                    td_four('', 'Acute hemorrhagic fever syndrome Crimean Congo', $from, $to, '', 0);
                                    td_four('', 'Acute hemorrhagic fever syndrome Lassa Fever', $from, $to, '', 0);
                                    td_four(2, 'Anthrax', $from, $to, '', 0);
                                    td_four(3, 'Bacterial Meningitis', $from, $to, '', 45);
                                    td_four(4, 'Chikungunya', $from, $to, '', 0);
                                    td_four(5, 'Cholera', $from, $to, '', 0);
                                    td_four(6, 'Dengue', $from, $to, '', 0);
                                    td_four(7, 'Diarrhea with bloody (Shigellosis)', $from, $to, '', 0);
                                    td_four(8, 'Dracunculiasis (Guinea Worm disease)', $from, $to, '', 0);
                                    td_four(9, 'Epidemic Typhus', $from, $to, '', 0);
                                    td_four(10, 'Foodborne illnesses', $from, $to, '', 0);
                                    td_four(11, 'Human influenza due to a new subtype', $from, $to, '', 0);
                                    td_four(12, 'Human Rabies', $from, $to, '', 0);
                                    td_four(13, 'Measles', $from, $to, '', 0);
                                    td_four(14, 'Neonatal tetanus', $from, $to, '', 0);
                                    td_four(15, 'Plague', $from, $to, '', 0);
                                    td_four(16, 'Public health event of international or national concern', $from, $to, '', 0);
                                    td_four(17, 'Rift valley fever', $from, $to, '', 0);
                                    td_four(18, 'Rubella', $from, $to, '', 0);
                                    td_four(19, 'SARI', $from, $to, '', 0);
                                    td_four(20, 'SARS', $from, $to, '', 0);
                                    td_four(21, 'Severe Malaria', $from, $to, '', 7);
                                    td_four(22, 'Smallpox', $from, $to, '', 0);
                                    td_four(23, 'Snake bite', $from, $to, '', 0);
                                    td_four(24, 'Typhoid fever', $from, $to, '', 0);
                                    td_four(25, 'Unknown disease/event/condition', $from, $to, '', 0);
                                    td_four(26, 'Yaws or endemic syphilis or bejel', $from, $to, '', 0);
                                    td_four(27, 'Yellow fever', $from, $to, '', 0);
                                    td_four(28, 'Zika virus disease', $from, $to, '', 0);
                                    td_four(29, 'Maternal death', $from, $to, '', 0);
                                    td_four(30, 'Perinatal death', $from, $to, '', 0);
                                    td_four(31, 'Under 5 death', $from, $to, '', 0);
                                    ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="section-title">Validation</div>
                        <div class="sign-grid">
                            <div class="sign"><span>Prepared by</span><i></i><span>Date</span><i></i></div>
                            <div class="sign"><span>Verified by</span><i></i><span>Date</span><i></i></div>
                            <div class="sign"><span>Head of health facility (with stamp)</span><i></i><span>Date</span><i></i></div>
                        </div>
                    </div>
                </div>

            </section>
<?php ms_shell_close(); ?>
    <script>
    (function () {
        'use strict';
        const $ = (s) => document.querySelector(s);
        const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
        const esc = (s) => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        // null = not recorded ("–"); a number otherwise
        const num = (td) => { const t = (td && td.textContent || '').trim(); return /^\d+$/.test(t.replace(/,/g, '')) ? parseInt(t.replace(/,/g, ''), 10) : null; };

        // ---- Mark rows and build the summary from the rendered report ----
        function readTable(id) {
            return $$('#' + id + ' tbody tr').map(tr => {
                const td = tr.children;
                const r = { tr, no: td[0].textContent.trim(), name: td[1].textContent.trim(), cases: num(td[2]), deaths: num(td[3]) };
                tr.classList.toggle('has-cases', r.cases > 0 || r.deaths > 0);
                tr.classList.toggle('is-zero', !(r.cases > 0 || r.deaths > 0));
                return r;
            });
        }
        const pri = readTable('tblPriority');
        const immAll = readTable('tblImmediate');
        // Rows 29–31 (maternal / perinatal / under-5 deaths) are mortality rows whose back-end
        // counts are not date-filtered. They are shown as-is but never raise the disease alarm.
        const MORTALITY = ['Maternal death', 'Perinatal death', 'Under 5 death'];
        const imm = immAll.filter(r => !MORTALITY.includes(r.name));
        immAll.filter(r => MORTALITY.includes(r.name)).forEach(r => r.tr.classList.add('mortality'));
        imm.filter(r => r.cases > 0).forEach(r => r.tr.classList.add('alarm'));

        const sum = (a, k) => a.reduce((s, r) => s + r[k], 0);
        const priCases = sum(pri, 'cases');
        const immCases = sum(imm, 'cases');
        $('#sumPriority').textContent = priCases.toLocaleString();
        const priHits = pri.filter(r => r.cases > 0);
        $('#sumPrioritySub').textContent = priHits.length ? priHits.length + ' of ' + pri.length + ' diseases with cases' : 'No cases this period';
        $('#sumImmediate').textContent = immCases.toLocaleString();
        $('#sumDiseases').textContent = pri.concat(imm).filter(r => r.cases > 0).length;

        const immHits = imm.filter(r => r.cases > 0);
        if (immHits.length) {
            $('#sumImmediateSub').textContent = immHits.length + ' condition' + (immHits.length > 1 ? 's' : '') + ' flagged';
            $('#immediateList').innerHTML = immHits.map(r => esc(r.name) + ' (' + r.cases + ' case' + (r.cases === 1 ? '' : 's') + ')').join(' · ');
            $('#immediateBanner').classList.remove('hidden');
        } else {
            $('#sumImmediateSub').textContent = 'None this period';
            $('#statImmediate').classList.replace('s6', 's2');
        }

        // ---- Show only diseases with cases (screen only; print keeps the full form) ----
        $('#hideZero').addEventListener('change', e => document.body.classList.toggle('hide-zero', e.target.checked));

        // ---- Period presets (Monday–Sunday weeks) ----
        const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        function preset(p) {
            const t = new Date(); t.setHours(0, 0, 0, 0);
            const mon = new Date(t); mon.setDate(t.getDate() - ((t.getDay() + 6) % 7));
            if (p === 'today') return [iso(t), iso(t)];
            if (p === 'thisweek') return [iso(mon), iso(t)];
            if (p === 'lastweek') { const lm = new Date(mon); lm.setDate(mon.getDate() - 7); const ls = new Date(mon); ls.setDate(mon.getDate() - 1); return [iso(lm), iso(ls)]; }
        }
        let matched = false;
        $$('[data-preset]').forEach(b => {
            const r = preset(b.dataset.preset);
            if (r[0] === $('#from').value && r[1] === $('#to').value && !matched) { b.classList.add('active'); matched = true; }
            b.addEventListener('click', () => {
                $('#from').value = r[0]; $('#to').value = r[1];
                $('#btnGenerate').classList.add('loading');
                $('#periodForm').submit();
            });
        });
        $('#dateWrap').classList.toggle('is-on', !matched);
        $('#periodForm').addEventListener('submit', e => {
            if ($('#from').value > $('#to').value) { e.preventDefault(); alertBox('“From” date cannot be later than “To” date.'); return; }
            $('#btnGenerate').classList.add('loading');
        });
        function alertBox(msg) {
            let el = $('#periodError');
            if (!el) { el = document.createElement('div'); el.id = 'periodError'; el.className = 'alert-box danger no-print'; $('#periodForm').after(el); }
            el.textContent = msg;
        }

        // ---- Export (CSV, opens in Excel) ----
        $('#btnExcel').addEventListener('click', () => {
            const q = (v) => '"' + String(v).replace(/"/g, '""') + '"';
            const lines = [
                ['IDSR Weekly Reporting Form'],
                ['Facility', <?= json_encode($hc, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>],
                ['Year', <?= json_encode((string) $year, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>],
                ['Epidemiological week', <?= json_encode((string) $weeks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>],
                ['Period', <?= json_encode($from . ' to ' . $to, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>],
                []
            ];
            [['Priority diseases', pri], ['Immediately reportable diseases', immAll]].forEach(([title, rows]) => {
                lines.push([title]); lines.push(['#', 'Disease', 'Cases', 'Deaths']);
                rows.forEach(r => lines.push([r.no, r.tr.children[1].firstChild.textContent.trim(), r.cases == null ? 'not recorded' : r.cases, r.deaths == null ? 'not recorded' : r.deaths]));
                lines.push([]);
            });
            const csv = '﻿' + lines.map(l => l.map(q).join(',')).join('\r\n');
            const a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            a.download = 'IDSR_weekly_' + <?= json_encode($from . '_' . $to, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '.csv';
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
        });
        $('#btnPrint').addEventListener('click', () => window.print());
    })();
    </script>
</body>

</html>
