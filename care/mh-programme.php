<?php
/**
 * Mental Health programme list. Read-only except changing the next appointment,
 * which writes mh_visit.next_rdv and not the host appointment book.
 * Defaulters are shown as unavailable until the day counts are approved.
 */
error_reporting(E_ALL);
session_start();
if (empty($_SESSION['valid_user'])) { header('Location: ../login.php'); exit; }
$service = isset($_GET['service']) ? (int) $_GET['service'] : 11;
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/api/hz_clinical.php';
if (!hz_is_mental_service($service)) { header('Location: worklist.php?service=11'); exit; }
$hz_adult = true;
$date = date('Y-m-d');
$hz_module = 'OPD Module';
$hz_nav_title = 'Programme';
$hz_wl = ['title' => 'Mental health worklist'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/hearts.css?v=123">
    <title>Mental health programme</title>
    <script>const base_url = "<?= BASE_URL ?>";</script>
</head>
<body class="hz-body">
<div class="hz-app">
    <?php require __DIR__ . '/sections/sidebar.php'; ?>
    <div class="hz-main">
        <?php require __DIR__ . '/sections/navbar.php'; ?>
        <div class="hz-content">
            <header class="hz-wl-head">
                <div>
                    <h1 class="hz-wl-h1">Mental health programme</h1>
                    <div class="hz-wl-sub">Open episodes, appointments due this week, and overdue appointments. Defaulter day counts are not in use.</div>
                </div>
                <div class="hz-wl-tools">
                    <a class="hz-btn" href="worklist.php?service=<?= (int) $service ?>">Today's queue</a>
                </div>
            </header>
            <div class="hz-wl-seg" id="mhViews" role="tablist">
                <button type="button" data-v="active" class="is-on">Active</button>
                <button type="button" data-v="due">Due this week</button>
                <button type="button" data-v="overdue">Overdue</button>
                <button type="button" data-v="defaulters">Defaulters</button>
                <button type="button" data-v="discharged">Discharged</button>
            </div>
            <p id="mhCount" class="hz-wl-sub"></p>
            <div class="hz-wl-panel"><div id="mhBody" class="hz-wl-msg">Loading…</div></div>
        </div>
    </div>
</div>
<script>
(function () {
    var view = 'active';
    function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function load() {
        document.getElementById('mhBody').innerHTML = '<div class="hz-wl-msg">Loading…</div>';
        document.getElementById('mhCount').textContent = '';
        fetch(base_url + '../app/api/mental_health/programme.php?view=' + encodeURIComponent(view), { credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (d) { if (!r.ok || d.status !== 'success') throw new Error(d.message || 'Could not read the programme'); return d; }); })
            .then(paint)
            .catch(function (e) {
                document.getElementById('mhCount').textContent = '';
                document.getElementById('mhBody').innerHTML = '<div class="hz-wl-msg">' + esc(e.message) + '</div>';
            });
    }
    function paint(d) {
        if (d.available === false) {
            document.getElementById('mhCount').textContent = 'Not available';
            document.getElementById('mhBody').innerHTML = '<div class="hz-wl-msg">' + esc(d.message || 'This view is not available.') + '</div>';
            return;
        }
        var n = typeof d.count === 'number' ? d.count : null;
        document.getElementById('mhCount').textContent = n === null ? 'Count unavailable' : (n + (n === 1 ? ' episode' : ' episodes'));
        var rows = d.rows || [];
        if (!rows.length) {
            document.getElementById('mhBody').innerHTML = '<div class="hz-wl-msg">None in this view.</div>';
            return;
        }
        var html = '<table class="hz-wl-t"><thead><tr><th>Patient</th><th>Status</th><th>Visit</th><th>PHQ-9</th><th>Item 9</th><th>Next appointment</th><th></th></tr></thead><tbody>';
        rows.forEach(function (r) {
            var name = esc(((r.family_name || '') + ' ' + (r.given_name || '')).trim() || ('Patient ' + r.patient_id));
            var phq = r.phq_total === null || r.phq_total === undefined ? '–' : esc(String(r.phq_total) + (r.phq_severity_label ? ' ' + r.phq_severity_label : ''));
            var item = r.item9_positive === 1 ? 'Positive' : (r.item9_positive === 0 ? 'No' : '–');
            var rdv = r.next_rdv ? esc(r.next_rdv) : '–';
            var kind = r.kind === 'followup' ? 'Follow-up' : (r.kind === 'initial' ? 'Initial' : '–');
            var open = '../opd/opd-adult.php?service=11&client_id=' + encodeURIComponent(r.patient_id) + (r.last_visit ? '&date=' + encodeURIComponent(r.last_visit) : '');
            var change = r.last_visit ? '<form class="mh-rdv" data-id="' + esc(r.patient_id) + '" data-date="' + esc(r.last_visit) + '"><input type="date" required><button type="submit" class="hz-btn hz-btn-sm">Change</button><span></span></form>' : '';
            html += '<tr><td>' + name + '</td><td>' + esc(r.programme_status_label || '') + '</td><td>' + kind + '</td><td>' + phq + '</td><td>' + item + '</td><td>' + rdv + change + '</td><td><a class="hz-btn hz-btn-sm hz-btn-primary" href="' + open + '">Open record</a></td></tr>';
        });
        html += '</tbody></table>';
        document.getElementById('mhBody').innerHTML = html;
    }
    document.getElementById('mhViews').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b) return;
        view = b.dataset.v;
        document.querySelectorAll('#mhViews button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
        load();
    });
    document.getElementById('mhBody').addEventListener('submit', function (e) {
        var f = e.target.closest('.mh-rdv'); if (!f) return;
        e.preventDefault();
        var note = f.querySelector('span');
        note.textContent = 'Saving…';
        fetch(base_url + '../app/api/mental_health/visit.php', {
            method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ patient_id: f.dataset.id, date: f.dataset.date, field: 'next_rdv', value: f.querySelector('input').value })
        }).then(function (r) { return r.json().then(function (d) { if (!r.ok || d.status !== 'success') throw new Error(d.message || 'Not saved'); }); })
          .then(function () { note.textContent = 'Saved'; load(); })
          .catch(function (err) { note.textContent = 'NOT saved: ' + err.message; });
    });
    load();
})();
</script>
</body>
</html>
