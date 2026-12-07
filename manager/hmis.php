<?php
/* manager/hmis.php - HMIS monthly report (25 Nov 2026: moved onto the Manager shell, the same layout as
   the Dashboard and the Weekly IDSR report).
   Fixes on the way: the page never started the session (the header said "login again please." and the
   report was open without a login); OK opened the report in a new tab; the report was a whole second HTML
   page nested inside this one. The report body itself is still hmis/hmis.php + hmis/components/*.
   The form is laid out as an A4 portrait sheet (assets/css/hmis-a4.css): the same width on screen and on paper.
   29 Nov 2026: "Send to HMIS" button (titulaire / manager / admin, see hmis/api/hmis_config.php): a dialog that
   connects the user's HMIS account, previews the figures of this report by HMIS dataset, checks them with HMIS
   (dry run) and sends them (assets/js/hmis-send.js -> hmis/api/*). The report itself is unchanged. */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
include '../link2.php';
require __DIR__ . '/sections/shell.php';

$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$monthNames = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/* Months that have diagnoses, newest first (the same list as before) */
$periods = [];
$rp = mysqli_query($link, "SELECT DISTINCT DATE_FORMAT(date, '%Y-%m') AS p FROM diag_client WHERE date IS NOT NULL ORDER BY p DESC");
while ($rp && ($r = mysqli_fetch_assoc($rp))) {
    if (preg_match('/^\d{4}-\d{2}$/', (string) $r['p'])) $periods[] = $r['p'];
}

/* Selected month: ?month=YYYY-MM (shareable link) or the old POST "period"; default = newest month with data */
$sel = $_GET['month'] ?? ($_POST['period'] ?? '');
$sel = is_string($sel) ? trim($sel, "\"' ") : '';
if (!preg_match('/^\d{4}-\d{2}$/', $sel)) $sel = $periods[0] ?? date('Y-m');
$_POST['period'] = $sel;   // the report components read the period from here
$_GET['month'] = $sel;
$selTs = strtotime($sel . '-01');
$selLabel = $monthNames[(int) date('n', $selTs)] . ' ' . date('Y', $selTs);
$thisMonth = date('Y-m');
$lastMonth = date('Y-m', strtotime('first day of last month'));

/* Send to HMIS: only the posts allowed in hmis/api/hmis_config.php see the button (the API checks again) */
require_once __DIR__ . '/../hmis/api/hmis_config.php';
$canSendHmis = in_array(strtolower(trim((string) ($_SESSION['post'] ?? ''))), HMIS_SEND_ROLES, true);

/* Facility + headline figures for the summary cards */
$facility = ['hc' => '', 'district' => '', 'titulaire' => ''];
$nc = $ac = ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0];
try {
    require_once __DIR__ . '/../app/models/hmis/HmisModel.php';
    $hm = new HmisModel();
    $facility = array_merge($facility, (array) $hm->getFacilityInfo());
    $nc = array_merge($nc, (array) $hm->getOutpatientNcAgeSexBreakdown($sel));
    $ac = array_merge($ac, (array) $hm->getOutpatientAcAgeSexBreakdown($sel));
} catch (Throwable $e) {
    error_log('[manager/hmis] ' . $e->getMessage());
}
$sum = function ($a) { return (int) $a['u5_m'] + (int) $a['u5_f'] + (int) $a['o5_m'] + (int) $a['o5_f']; };
$ncTotal = $sum($nc);
$acTotal = $sum($ac);
$u5Total = (int) $nc['u5_m'] + (int) $nc['u5_f'];
$facilityName = trim((string) $facility['hc']) !== '' ? trim((string) $facility['hc']) . ' Health Center' : '';

ms_shell_open([
    'title'    => 'HMIS monthly report',
    'active'   => 'hmis.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/weekly.css', 'assets/css/hmis.css', 'assets/css/hmis-a4.css', 'assets/css/hmis-send.css?f=' . (int) @filemtime(__DIR__ . '/assets/css/hmis-send.css')],   // ?f= reloads it when the file changes
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>HMIS monthly report</h1>
                        <p>Health Center Monthly Reporting Form<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?> · <?= $h($selLabel) ?></p>
                    </div>
                    <div class="page-actions">
                        <button class="btn" id="btnExcel" type="button"><span class="h-icon" data-icon="download"></span> Export Excel</button>
                        <button class="btn" id="btnPrint" type="button"><span class="h-icon" data-icon="print"></span> Print / PDF</button>
<?php if ($canSendHmis): ?>
                        <button class="btn btn-primary" id="btnHmisSend" type="button" data-hs-month="<?= $h($sel) ?>" data-hs-label="<?= $h($selLabel) ?>" data-hs-open="<?= $sel < $thisMonth ? '1' : '0' ?>"><span class="h-icon" data-icon="send"></span> Send to HMIS</button>
<?php endif; ?>
                    </div>
                </div>

                <!-- Reporting period -->
                <form class="period-bar mb-4 no-print" method="get" action="hmis.php" id="periodForm" autocomplete="off">
                    <div class="btn-group" role="group" aria-label="Period presets">
                        <button type="button" class="btn small<?= $sel === $thisMonth ? ' is-on' : '' ?>" data-month="<?= $h($thisMonth) ?>" data-label="<?= $h($monthNames[(int) date('n')] . ' ' . date('Y')) ?>">This month</button>
                        <button type="button" class="btn small<?= $sel === $lastMonth ? ' is-on' : '' ?>" data-month="<?= $h($lastMonth) ?>" data-label="<?= $h($monthNames[(int) date('n', strtotime($lastMonth . '-01'))] . ' ' . date('Y', strtotime($lastMonth . '-01'))) ?>">Last month</button>
                    </div>
                    <div class="date-wrap">
                        <span class="date-label">Month</span>
                        <select name="month" id="monthSel" class="hmis-month" aria-label="Reporting month">
<?php if (!in_array($sel, $periods, true)): ?>
                            <option value="<?= $h($sel) ?>" selected><?= $h($selLabel) ?> (no diagnoses yet)</option>
<?php endif; ?>
<?php foreach ($periods as $p): $t = strtotime($p . '-01'); ?>
                            <option value="<?= $h($p) ?>"<?= $p === $sel ? ' selected' : '' ?>><?= $h($monthNames[(int) date('n', $t)] . ' ' . date('Y', $t)) ?></option>
<?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary small" id="btnGenerate"><span class="h-icon" data-icon="refresh"></span> Show report</button>
                    <span class="range-label">Calendar month, 1st to last day</span>
                </form>

                <!-- Summary -->
                <div class="stats hmis-stats no-print">
                    <div class="stat s1 hmis-cons">
                        <div class="label">Outpatient consultations</div>
                        <div class="hmis-cons-row">
                            <div class="hmis-cons-item">
                                <div class="value"><?= number_format($ncTotal) ?></div>
                                <div class="stat-sub"><b>New cases</b> · under 5: <?= number_format($u5Total) ?> · 5 and over: <?= number_format($ncTotal - $u5Total) ?></div>
                            </div>
                            <div class="hmis-cons-item is-old">
                                <div class="value"><?= number_format($acTotal) ?></div>
                                <div class="stat-sub"><b>Old cases</b> · returning for the same illness</div>
                            </div>
                            <div class="hmis-cons-item is-total">
                                <div class="value"><?= number_format($ncTotal + $acTotal) ?></div>
                                <div class="stat-sub"><b>Total</b> · new + old cases</div>
                            </div>
                        </div>
                        <div class="icon-pill"><span class="h-icon" data-icon="users"></span></div>
                    </div>
                    <div class="stat s2">
                        <div class="label">Reporting month</div>
                        <div class="value hmis-month-val"><?= $h($selLabel) ?></div>
                        <div class="stat-sub">Data entry date <?= date('d/m/Y') ?></div>
                        <div class="icon-pill"><span class="h-icon" data-icon="calendar"></span></div>
                    </div>
                </div>

                <!-- The report -->
                <div class="panel report">
                    <div class="panel-header no-print">
                        <div>
                            <h2>HMIS Health Center monthly reporting form</h2>
                            <div class="sub"><?= $h($selLabel) ?> · sections I to XII as on the national form</div>
                        </div>
                        <div class="spacer"></div>
                        <div class="hmis-jump">
                            <label for="hmisJump" class="date-label">Go to section</label>
                            <select id="hmisJump" aria-label="Go to a section of the report"><option value="">Choose…</option></select>
                        </div>
                    </div>
                    <div class="panel-body a4-desk">
                        <article class="a4-page" id="hmisPage">
                        <header class="a4-head">
                            <h1>HMIS Health Center Monthly Reporting Form</h1>
                            <div><?= $h($selLabel) ?><?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></div>
                        </header>
                        <dl class="report-meta">
                            <div><dt>Facility</dt><dd><?= $h($facility['hc'] !== '' ? $facility['hc'] : '–') ?></dd></div>
                            <div><dt>District</dt><dd><?= $h($facility['district'] !== '' ? $facility['district'] : '–') ?></dd></div>
                            <div><dt>Month</dt><dd><?= $h($selLabel) ?></dd></div>
                            <div><dt>Health center manager</dt><dd><?= $h(($facility['titulaire'] ?? '') !== '' ? $facility['titulaire'] : '–') ?></dd></div>
                        </dl>
                        <div class="hmis-sheet" id="hmisSheet">
<?php define('HMIS_EMBED', true); include __DIR__ . '/../hmis/hmis.php'; ?>
                        </div>
                        </article>
                    </div>
                </div>
            </section>
<?php if ($canSendHmis): ?>
            <!-- Send to HMIS (assets/js/hmis-send.js) -->
            <div class="hs-overlay no-print" id="hmisSendDlg" hidden>
                <div class="hs-dialog" role="dialog" aria-modal="true" aria-labelledby="hsTitle">
                    <div class="hs-head">
                        <span class="h-icon" data-icon="send"></span>
                        <div><h2 id="hsTitle">Send to HMIS</h2><div class="sub"><span id="hsMonth"></span> · Rwanda HMIS (aggregate.moh.gov.rw)</div></div>
                        <button type="button" class="btn small hs-close" aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
                    </div>
                    <div class="hs-step">
                        <h3><span class="n">1</span> Your HMIS account</h3>
                        <div id="hsAccount"></div>
                        <div id="hsAccMsg"></div>
                    </div>
                    <div class="hs-step">
                        <h3><span class="n">2</span> Figures from this report</h3>
                        <div id="hsFigures"></div>
                        <div id="hsFigMsg"></div>
                    </div>
                    <div class="hs-step">
                        <h3><span class="n">3</span> Check, then send</h3>
                        <div class="hs-actions">
                            <button type="button" class="btn" id="hsCheck" disabled><span class="h-icon" data-icon="check"></span> Check with HMIS</button>
                            <button type="button" class="btn btn-primary" id="hsSend" disabled><span class="h-icon" data-icon="send"></span> Confirm send</button>
                            <label><input type="checkbox" id="hsComplete"> Also mark the datasets complete</label>
                        </div>
                        <div id="hsActMsg"></div>
                        <div id="hsResult"></div>
                    </div>
                </div>
            </div>
<?php endif; ?>
<?php ms_shell_close(); ?>
<?php if ($canSendHmis): ?>
    <script src="assets/js/hmis-send.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/hmis-send.js') ?>"></script>
<?php endif; ?>
    <script>
    (function () {
        'use strict';
        var sheet = document.getElementById('hmisSheet');
        // A4: a table whose long words (e.g. injectables_DMPA-SC/...) push it past the 190 mm text width may break those words
        sheet.querySelectorAll('table').forEach(function (t) { if (t.scrollWidth > sheet.clientWidth + 1) t.classList.add('a4-tight'); });
        // the month list submits on change - no extra click
        var sel = document.getElementById('monthSel');
        sel.addEventListener('change', function () { this.form.submit(); });
        document.querySelectorAll('[data-month]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (!sel.querySelector('option[value="' + b.dataset.month + '"]')) sel.add(new Option(b.dataset.label + ' (no diagnoses yet)', b.dataset.month), 0);
                sel.value = b.dataset.month; sel.form.submit();
            });
        });

        // "Go to section": one entry per section title row of the national form
        var jump = document.getElementById('hmisJump'), n = 0;
        sheet.querySelectorAll('tr.header-row th, th.section-title').forEach(function (th) {
            var t = th.textContent.replace(/\s+/g, ' ').trim();
            if (!/^[IVX]+\.|^[A-L]\)/.test(t)) return;
            var tbl = th.closest('table'); if (!tbl.id) tbl.id = 'hmis-sec-' + (++n);
            var o = document.createElement('option'); o.value = tbl.id; o.textContent = t.length > 70 ? t.slice(0, 68) + '…' : t;
            jump.appendChild(o);
        });
        jump.addEventListener('change', function () {
            var el = this.value && document.getElementById(this.value);
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            this.value = '';
        });

        document.getElementById('btnPrint').addEventListener('click', function () { window.print(); });

        // Excel: the whole form as one worksheet (an HTML table Excel opens directly)
        document.getElementById('btnExcel').addEventListener('click', function () {
            var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8"></head><body>'
                + '<h3>HMIS monthly report - ' + <?= json_encode($facilityName . ' - ' . $selLabel, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '</h3>'
                + sheet.innerHTML + '</body></html>';
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['﻿' + html], { type: 'application/vnd.ms-excel' }));
            a.download = 'HMIS_' + <?= json_encode($sel) ?> + '.xls';
            document.body.appendChild(a); a.click(); a.remove();
        });
    })();
    </script>
</body>

</html>
