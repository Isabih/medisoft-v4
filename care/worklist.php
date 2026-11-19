<!DOCTYPE html>
<html lang="en">
<?php

error_reporting(1 | 0);
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) {
    header("Location: ../logout.php");
}
$_SESSION['timeout'] = time();

$service = isset($_GET['service']) ? (int) $_GET['service'] : 7;
$date    = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : date('Y-m-d');

include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/api/hz_clinical.php';   // hz_is_adult_service(): which queues are "adult"

/* One page, two kinds of queue. PCIME (service 7) is the IMCI worklist it was
   built as. The adult queues -- OPD Adults and the six services that share
   opd/opd-adult.php -- get the same list with adult wording, adult vitals,
   the IITT age chips and Open care going to the adult page. Everything that
   differs is in $hz_wl, so the JavaScript below never tests a service id. */
$hz_adult = hz_is_adult_service($service);
$hz_anc   = hz_is_anc_service($service);      // CPN / antenatal (service 2): ANC wording, Open care -> cpn/cpn.php
$hz_svc_name = '';
try {
    $hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $hz_sn->execute([$service]);
    $hz_svc_name = (string) $hz_sn->fetchColumn();
} catch (Throwable $e) { /* falls back to a generic label below */ }
$hz_svc_pretty = $hz_svc_name !== '' ? preg_replace('/\bOpd\b/', 'OPD', ucwords(strtolower($hz_svc_name))) : 'OPD';

$hz_wl = $hz_anc ? [
    'title'   => 'ANC worklist',
    'label'   => 'CPN · antenatal care',
    'one'     => 'woman',
    'many'    => 'women',
    'care'    => '../cpn/cpn.php',
    'fiche'   => '../app/views/forms/form_copy_nurse.php',
    /* the ANC record's own age-risk question ("age < 18 or > 35"), on today's age */
    'groups'  => [
        ['k' => 'Age18to35', 'label' => '18 – 35',  'hint' => 'Outside the ANC age-risk bands'],
        ['k' => 'Under18',   'label' => 'Under 18', 'hint' => 'Age risk in the ANC record (under 18)'],
        ['k' => 'Over35',    'label' => 'Over 35',  'hint' => 'Age risk in the ANC record (over 35)'],
    ],
    'vitals'  => [['BP', 'bp', ''], ['T', 'temp', '°'], ['HR', 'hr', ''], ['Wt', 'weight', 'kg'], ['MUAC', 'muac', '']],
    /* graded: general IITT limits + the ANC blood-pressure rule (>= 140/90, Festus 13 Sep 2026) */
    'clear'   => 'clear',
    'clearHint' => 'Temperature, SpO₂, heart rate, breathing rate and pain within the general adult limits; blood pressure below 140/90 (140/90 raised, 160/110 severe). Other ANC danger signs (bleeding, fetal movement) are not graded here.',
] : ($hz_adult ? [
    'title'   => $hz_svc_pretty . ' worklist',
    'label'   => $hz_svc_pretty,
    'one'     => 'patient',
    'many'    => 'patients',
    'care'    => '../opd/opd-adult.php',
    /* the adult page links the newer app/views/forms copy of the Fiche MUSA (it takes
       the service); PCIME links the older root copy. Each queue opens the one its own
       consultation page opens, so the nurse gets the same form from both places. */
    'fiche'   => '../app/views/forms/form_copy_nurse.php',
    'groups'  => [
        ['k' => 'Adult',  'label' => '12 and over', 'hint' => 'Adult triage limits (WHO IITT, age 12 and over)'],
        ['k' => 'Child',  'label' => '5 – 11',      'hint' => 'Child triage limits (WHO IITT, 5–12 year band)'],
        ['k' => 'Under5', 'label' => 'Under 5',     'hint' => 'Under 5: belongs in PCIME'],
    ],
    'vitals'  => [['T', 'temp', '°'], ['SpO₂', 'spo2', '%'], ['BP', 'bp', ''], ['HR', 'hr', ''], ['RR', 'resp', '']],
] : [
    'title'   => 'IMCI worklist',
    'label'   => 'PCIME',
    'one'     => 'child',
    'many'    => 'children',
    'care'    => '../pcmi/pcmi.php',
    'fiche'   => '../form_copy_nurse.php',
    'groups'  => [
        ['k' => 'White',  'label' => 'White',  'hint' => '2 months – 5 years', 'dot' => 1],
        ['k' => 'Red',    'label' => 'Red',    'hint' => '8 days – 2 months',  'dot' => 1],
        ['k' => 'Yellow', 'label' => 'Yellow', 'hint' => '0 – 7 days',         'dot' => 1],
    ],
    'vitals'  => [['T', 'temp', '°'], ['SpO₂', 'spo2', '%'], ['MUAC', 'muac', ''], ['RR', 'resp', ''], ['Wt', 'weight', 'kg']],
]);
$hz_module = $hz_anc ? 'CPN Module' : ($hz_adult ? 'OPD Module' : 'PCIME Module');   // read by sections/navbar.php and sidebar.php

$hz_services = [];
try {
    $hz_ss = $dbh->query("SELECT id, service FROM services WHERE id NOT IN (12,16,17) ORDER BY service ASC");
    $hz_services = $hz_ss->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { /* the row menu simply omits the option */ }

/* MEDISOFT_MAIN_CLINICAL_ROUTING
 * Use the dedicated consultation targets from Main.
 * Preserve Shyaka's insurance eligibility workflow.
 */
if (hz_is_cancer_service($service, $dbh)) {
    $hz_wl['care'] = '../cancer/cancer-care.php';
} elseif (hz_is_maternity_service($service)) {
    $hz_wl['care'] = '../maternity/maternity.php';
} elseif (hz_is_surgery_service($service)) {
    $hz_wl['care'] = '../opd/surgery.php';
}

?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/hearts.css?v=114"> <!-- v114 2026-09-25: adds the .hz-acctmodal-* popup classes - the user badge now opens My Account in a modal (js/account-modal.js) instead of navigating away -->

    <title><?= htmlspecialchars($hz_wl['title']) ?></title>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
<link rel="stylesheet" href="css/worklist-history.css?v=90f8bc0a3f8d">
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="hz-content">

                <?php if ($hz_anc): include __DIR__ . '/sections/worklist-anc.php'; else: ?>
                <div class="hz-wl-head">
                    <div>
                        <h1 class="hz-wl-h1"><?= htmlspecialchars($hz_wl['title']) ?></h1>
                        <div class="hz-wl-sub" id="hzWlMeta"><?= htmlspecialchars($hz_wl['label']) ?></div>
                    </div>
                    <div class="hz-wl-tools">
                        <label class="hz-wl-date">
                            <span>Date</span>
                            <input type="date" id="hzWlDate" value="<?= htmlspecialchars($date) ?>">
                        </label>
                        <div class="hz-wl-seg" id="hzWlSort" role="group" aria-label="Order">
                            <button type="button" data-s="triage" class="is-on"><svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="M4 5h12M5.6 10h8.8M8 15h4"/></svg><span>Sickest first</span></button>
                            <button type="button" data-s="queue"><svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="M7 5.4h9.4M7 10h9.4M7 14.6h9.4M3.6 5.4h.01M3.6 10h.01M3.6 14.6h.01"/></svg><span>Queue order</span></button>
                        </div>
                        <button type="button" class="hz-btn" id="hzWlToday">Today</button>
                        <button type="button" class="hz-btn hz-btn-primary" id="hzWlRefresh">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>

                <div class="hz-wl-bar" id="hzWlBar"></div>
                <div class="hz-wl-panel">
                    <div class="hz-wl-listhead">
                        <span id="hzWlCaption">Loading&hellip;</span>
                        <div class="hz-wl-searchwrap" id="hzWlSearchWrap">
                            <svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true">
                                <circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/>
                            </svg>
                            <input type="search" id="hzWlSearch" class="hz-wl-search"
                                   autocomplete="off" spellcheck="false"
                                   placeholder="Search this list or the whole register">
                            <kbd class="hz-wl-kbd" id="hzWlKbd">/</kbd>
                            <button type="button" class="hz-wl-clear" id="hzWlClear" hidden aria-label="Clear search">&times;</button>
                        </div>
                    </div>
                    <div id="hzWlBody"><div class="hz-wl-msg">Loading the queue&hellip;</div></div>
                    <div class="hz-wl-foot" id="hzWlFoot" hidden></div>
                    <div id="hzWlReg"></div>
                </div>

                <div class="hz-wl-dlg" id="hzWlXfer" hidden>
                    <div class="hz-wl-dlg-box" role="dialog" aria-modal="true" aria-labelledby="hzXferTitle">
                        <div class="hz-wl-dlg-head">
                            <h2 id="hzXferTitle">Internal orientation</h2>
                            <button type="button" class="hz-wl-dlg-x" data-close aria-label="Close">&times;</button>
                        </div>
                        <div class="hz-wl-dlg-body">
                            <p class="hz-wl-dlg-who" id="hzXferWho"></p>
                            <label class="hz-wl-f">
                                <span>Send to</span>
                                <select id="hzXferTo">
                                    <option value="">Choose a service&hellip;</option>
                                    <?php foreach ($hz_services as $hz_s): ?>
                                        <option value="<?= (int) $hz_s['id'] ?>"><?= htmlspecialchars($hz_s['service']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="hz-wl-f">
                                <span>Reason</span>
                                <textarea id="hzXferWhy" rows="3" placeholder="Why is this <?= $hz_wl['one'] ?> being redirected?"></textarea>
                            </label>
                            <div class="hz-wl-dlg-msg" id="hzXferMsg" hidden></div>
                        </div>
                        <div class="hz-wl-dlg-foot">
                            <button type="button" class="hz-btn" data-close>Cancel</button>
                            <button type="button" class="hz-btn hz-btn-primary" id="hzXferGo">Transfer</button>
                        </div>
                    </div>
                </div>

                <div class="hz-wl-dlg" id="hzWlDone" hidden>
                    <div class="hz-wl-dlg-box is-narrow" role="dialog" aria-modal="true" aria-labelledby="hzDoneTitle">
                        <div class="hz-wl-dlg-head">
                            <h2 id="hzDoneTitle">Mark this visit complete?</h2>
                            <button type="button" class="hz-wl-dlg-x" data-close aria-label="Close">&times;</button>
                        </div>
                        <div class="hz-wl-dlg-body">
                            <p class="hz-wl-dlg-who" id="hzDoneWho"></p>
                            <p class="hz-wl-dlg-note">This closes the visit and stamps the time it ended. It cannot be undone from this page.</p>
                            <div class="hz-wl-dlg-msg" id="hzDoneMsg" hidden></div>
                        </div>
                        <div class="hz-wl-dlg-foot">
                            <button type="button" class="hz-btn" data-close>Cancel</button>
                            <button type="button" class="hz-btn hz-btn-primary" id="hzDoneGo">Mark complete</button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
    (function () {
        var INSURANCE_FOSA = <?= json_encode((function () use ($dbh) {
            try {
                return (string) $dbh->query("SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1")->fetchColumn();
            } catch (Throwable $e) {
                return '';
            }
        })(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var SERVICE = <?= (int) $service ?>;
        var WL = <?= json_encode($hz_wl, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        var GROUP_LABEL = {};
        WL.groups.forEach(function (g) { GROUP_LABEL[g.k] = g.label; });
        function many(n) { return n === 1 ? WL.one : WL.many; }
        /* Everything from the server that reaches innerHTML goes through here.
           Patient and insurance names come from the host register, which does
           not sanitise them. The apostrophe is escaped so the result is also
           safe inside a single-quoted attribute. */
        var esc = function (t) {
            return String(t === null || t === undefined ? '' : t)
                .replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
        };
        var dash = '<span class="hz-wl-none">&ndash;</span>';
        var dateEl = document.getElementById('hzWlDate');
        var body = document.getElementById('hzWlBody');
        var bar = document.getElementById('hzWlBar');
        var caption = document.getElementById('hzWlCaption');
        var search = document.getElementById('hzWlSearch');

        var eligibility = {};
        var checksRunning = 0;
        var MAX_CHECKS = 2;

        function eligibilityDetails(r) {
            var scheme = String(r.insurance || '').toLowerCase();
            var type = /eden[\s_-]*care/.test(scheme) ? 'eden'
                : /cbhi|mutuelle|musa/.test(scheme) ? 'cbhi'
                : /rama|rssb/.test(scheme) ? 'rama'
                : /mmi/.test(scheme) ? 'mmi' : '';
            var identifier = type === 'eden'
                ? String(r.client_id || '').trim()
                : type === 'cbhi'
                    ? String(r.insurance_nida || r.insurance_code || '').trim()
                    : String(r.insurance_code || r.insurance_nida || '').trim();
            return type && identifier ? { type: type, identifier: identifier } : null;
        }
        function eligibilityKey(r) {
            var details = eligibilityDetails(r);
            return dateEl.value + ':' + r.client_id + ':' +
                (details ? details.type + ':' + details.identifier : '');
        }
        function eligibilityCell(r) {
            var details = eligibilityDetails(r);
            if (!details) return '<span title="No supported insurance type or identifier">—</span>';

            if (details.type === 'eden') {
                var edenValue = eligibility[eligibilityKey(r)];
                var edenLabels = {
                    reserved: 'Eden Care · Visit pending',
                    sending: 'Eden Care · Submitting',
                    accepted: 'Eden Care · Ginja processing',
                    uncertain: 'Eden Care · Reconciliation required',
                    confirmed: 'Eden Care · ✓ Ginja Visit Started',
                    rejected: 'Eden Care · Review required',
                    integrity_error: 'Eden Care · Record issue',
                    no_reservation: 'Eden Care · Verification required'
                };

                var visit = edenValue && typeof edenValue === 'object'
                    ? edenValue.visit : edenValue;
                var coverage = edenValue && typeof edenValue === 'object'
                    ? edenValue.coverage : '';

                var coverageLabels = {
                    eligible: '✓ Eligible',
                    ineligible: '✕ Not eligible',
                    verification_required: 'Verification required',
                    check_failed: 'Check failed'
                };

                var visitLabel = edenLabels[visit] || (
                    visit === 'loading' ? 'Checking…' :
                    visit === 'error' ? 'Check failed' : 'Pending'
                );

                var label = coverageLabels[coverage]
                    ? coverageLabels[coverage] + ' · ' + visitLabel
                    : visitLabel;

                var color = coverage === 'eligible' ? '#137647' :
                    coverage === 'ineligible' ? '#b42332' :
                    ['uncertain', 'rejected', 'integrity_error'].includes(visit)
                    ? '#b42332' : '#64748b';

                return '<span style="color:' + color +
                    ';font-weight:600" title="Local Ginja visit status; not a fresh eligibility determination">' +
                    label + '</span>';
            }

            if (!INSURANCE_FOSA) return '<span title="Facility FOSA ID is missing">Unconfigured</span>';
            var value = eligibility[eligibilityKey(r)];
            if (value === true) return '<span style="color:#137647;font-weight:600" title="RHIP confirmed eligibility">✓ Eligible</span>';
            if (value === false) return '<span style="color:#b42332;font-weight:600" title="RHIP confirmed ineligible">✕ Not eligible</span>';
            return '<span style="color:#64748b">' +
                (value === 'loading' ? 'Checking…' : value === 'error' ? 'Check failed' :
                 value === 'unknown' ? 'Unconfirmed' : 'Pending') + '</span>';
        }
        function parseEligibility(data, identifier) {
            if (!data || typeof data !== 'object' || data.success === false ||
                data.status === 'error' || data.error || data.raw) return 'error';
            var expected = String(identifier).trim().toLowerCase();
            var values = [];
            var visited = new Set();
            function scan(item, depth) {
                if (!item || typeof item !== 'object' || depth > 7 || visited.has(item)) return;
                visited.add(item);
                if (Array.isArray(item)) {
                    item.forEach(function (child) { scan(child, depth + 1); });
                    return;
                }
                var keys = ['documentNumber', 'nid', 'identifier', 'cardNumber', 'patientId', 'patientID', 'id'];
                var matches = keys.some(function (key) {
                    return item[key] != null && String(item[key]).trim().toLowerCase() === expected;
                });
                if (matches) {
                    if (item.isEligible === true || item.eligible === true) values.push(true);
                    else if (item.isEligible === false || item.eligible === false) values.push(false);
                }
                Object.keys(item).forEach(function (key) { scan(item[key], depth + 1); });
            }
            scan(data, 0);
            return values.length && values.every(function (v) { return v === values[0]; })
                ? values[0] : 'unknown';
        }
        function scheduleEligibility() {
            if (checksRunning >= MAX_CHECKS) return;
            var cells = body.querySelectorAll('td.hz-eligibility[data-cid]');
            for (var i = 0; i < cells.length && checksRunning < MAX_CHECKS; i++) {
                var cid = cells[i].dataset.cid;
                var r = state.rows.find(function (row) { return String(row.client_id) === cid; });
                if (!r) continue;
                var details = eligibilityDetails(r);
                if (!details) continue;
                if (details.type !== 'eden' && !INSURANCE_FOSA) continue;
                var key = eligibilityKey(r);
                if (eligibility[key] !== undefined) continue;
                eligibility[key] = 'loading';
                cells[i].innerHTML = eligibilityCell(r);
                checksRunning++;
                (function (row, info, cacheKey) {
                    var rssb = info.type === 'cbhi' || info.type === 'rama';
                    var isEden = info.type === 'eden';
                    var endpoint = isEden
                        ? base_url + '../care/api/eden_visit_status.php'
                        : rssb
                            ? base_url + '../app/api/rssb_lookup.php'
                            : base_url + '../app/api/insurance_eligibility.php';
                    var payload = isEden
                        ? { patient_id: Number(row.client_id) }
                        : rssb
                            ? { scheme: info.type, identifier: info.identifier }
                            : { insuranceType: info.type, identifier: info.identifier,
                                fosaid: INSURANCE_FOSA, sendOTP: false };
                    fetch(endpoint, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify(payload)
                    }).then(function (response) {
                        if (!response.ok) throw new Error('HTTP ' + response.status);
                        return response.json();
                    }).then(function (data) {
                        eligibility[cacheKey] = isEden
                            ? (data.success === true
                                ? {
                                    visit: String(data.visit_status || 'no_reservation'),
                                    coverage: String(data.eligibility_status || 'verification_required')
                                  }
                                : 'error')
                            : parseEligibility(data, info.identifier);
                    }).catch(function () {
                        eligibility[cacheKey] = 'error';
                    }).finally(function () {
                        checksRunning--;
                        var current = body.querySelector('td.hz-eligibility[data-cid="' + row.client_id + '"]');
                        if (current && eligibilityKey(row) === cacheKey) current.innerHTML = eligibilityCell(row);
                        scheduleEligibility();
                    });
                })(r, details, key);
            }
        }
        var state = { rows: [], counts: null, filter: 'all', q: '', terms: [], sort: 'triage', page: 1, per: 7, group: null };

        /* Search matching, identical to the report page's: lower-cased and
           accent-stripped on both sides so "uwase" finds "Uwasé", and split into
           words so "pam 522" matches in any order. */
        function norm(t) {
            return String(t == null ? '' : t).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        function terms(q) { return norm(q).split(/\s+/).filter(Boolean); }
        var TODAY = (function () { var n = new Date();
            return n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0'); })();

        function bandLabel(g) {
            if (GROUP_LABEL[g]) return GROUP_LABEL[g];
            return g === 'Adult' ? 'Over 5' : (g === 'Under5' ? 'Under 5' : g);
        }

        function ageLabel(days) {
            if (days === null || days === undefined) return dash;
            if (days < 60) return days + ' day' + (days === 1 ? '' : 's');
            var m = Math.floor(days / 30.4375);
            if (m < 24) return m + ' month' + (m === 1 ? '' : 's');
            return Math.floor(days / 365.25) + ' yr';
        }
        /* Patient code line: the facility's own client_id ("Code 1234") is always
           shown, since that's what staff use on paper charts and other screens;
           the national UPID is appended after it when the patient has one. */
        function codeLine(r) {
            /* colorize: the facility code gets its own tinted span so it stands
               out from the UPID/sex/insurance that follow it, still muted gray */
            return '<span class="hz-wl-code">Code ' + esc(r.client_id) + '</span>' + (r.upid ? ' · ' + esc(r.upid) : '');
        }

        var wlPaths = {
            all:       'M3.5 5.5h13M3.5 10h13M3.5 14.5h13',
            emergency: 'M10 3.4 2.9 16.1h14.2ZM10 8.2v3.3M10 13.9h.01',
            priority:  'M5.2 3v14.2M5.2 4.1h9.3l-2.1 3 2.1 3H5.2',
            untriaged: 'M7.4 4H5.8A1.6 1.6 0 0 0 4.2 5.6v9.8A1.6 1.6 0 0 0 5.8 17h8.4a1.6 1.6 0 0 0 1.6-1.6V5.6A1.6 1.6 0 0 0 14.2 4h-1.6M7.4 2.7h5.2v2.6H7.4ZM10 8.6v3.6M8.2 10.4h3.6',
            labs:      'M8.1 2.6v5.1L4 15.1A1.6 1.6 0 0 0 5.4 17.5h9.2a1.6 1.6 0 0 0 1.4-2.4L11.9 7.7V2.6M6.9 2.6h6.2M6.2 12.3h7.6',
            open:      'M2.6 10h3.1l1.9-4.6 3 9.2 1.9-4.6h4.9',
            completed: 'M17.2 9.3V10a7.2 7.2 0 1 1-4.3-6.6M17.4 4.6 10 12l-2.2-2.2',
            any:       'M10 2.8 3 6.3l7 3.5 7-3.5ZM3 10l7 3.5 7-3.5M3 13.7l7 3.5 7-3.5'
        };
        function ico(key) {
            if (!wlPaths[key]) return '';
            return '<svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="' + wlPaths[key] + '"/></svg>';
        }

        function seg(group, items) {
            return '<div class="hz-wl-fg" data-g="' + group + '">' + items.map(function (it) {
                var count = (it.n === null || it.n === undefined) ? '' : '<b' + (it.tone ? ' class="is-' + it.tone + '"' : '') + '>' + it.n + '</b>';
                var cls = (it.on ? 'is-on' : '') + (it.tone ? (it.on ? ' ' : '') + 'has-' + it.tone : '');
                return '<button type="button" data-v="' + it.v + '"' +
                    (cls ? ' class="' + cls + '"' : '') + (it.hint ? ' title="' + it.hint + '"' : '') + '>' +
                    (it.dot ? '<i class="hz-wl-dot is-' + it.dot + '"></i>' : ico(it.icon || it.v)) +
                    '<span>' + it.label + '</span>' + count + '</button>';
            }).join('') + '</div>';
        }

        function drawBar() {
            var c = state.counts;
            if (!c) { bar.innerHTML = ''; return; }
            var f = state.filter, g = c.groups || {};
            var status = [
                { v: 'all',       label: 'All',        n: c.total,     on: f === 'all' },
                { v: 'emergency', label: 'Emergency',  n: c.emergency, on: f === 'emergency', tone: c.emergency > 0 ? 'danger' : '' },
                { v: 'priority',  label: 'Priority',   n: c.priority,  on: f === 'priority' },
                { v: 'untriaged', label: 'To triage',  n: c.untriaged, on: f === 'untriaged' },
                { v: 'labs',      label: 'Labs',
                  n: (c.labs_any || 0) === 0 ? 0 : (c.labs_results || 0) + '/' + c.labs_any,
                  tone: (c.labs_results || 0) > 0 ? 'back' : '',
                  on: f === 'labs',
                  hint: (c.labs_any || 0) === 0 ? 'No labs ordered today'
                      : (c.labs_results || 0) + ' of ' + c.labs_any + ' ' + many(c.labs_any) + ' have results back' },
                { v: 'open',      label: 'Open',       n: c.total - c.completed, on: f === 'open', hint: 'Not completed yet' },
                { v: 'completed', label: 'Done',       n: c.completed, on: f === 'completed' }
            ];
            var order = WL.groups.map(function (x) { return x.k; });
            Object.keys(g).forEach(function (k) { if (order.indexOf(k) === -1 && g[k] > 0) order.push(k); });
            var meta = {};
            WL.groups.forEach(function (x) { meta[x.k] = x; });
            var cat = [{ v: '', label: 'Any age', n: null, on: !state.group, icon: 'any' }].concat(order.filter(function (k) {
                return k in g;
            }).map(function (k) {
                var m = meta[k] || {};
                /* the IMCI bands are real colours, so they get a true colour sample;
                   the adult chips are age ranges and get no swatch */
                return { v: k, label: bandLabel(k), n: g[k], on: state.group === k,
                         dot: (m.dot || !meta[k]) ? k.toLowerCase() : '',
                         hint: m.hint || (k === 'Unknown' ? 'Date of birth could not be read' : 'Outside these age groups') };
            }));
            bar.innerHTML = seg('status', status) + '<span class="hz-wl-div"></span>' + seg('group', cat);
        }

        function match(r) {
            if (state.group && r.group !== state.group) return false;
            if (state.filter === 'emergency' && r.severity !== 'emergency') return false;
            if (state.filter === 'priority' && r.severity !== 'priority') return false;
            if (state.filter === 'untriaged' && r.triaged) return false;
            if (state.filter === 'labs' && !r.labs) return false;
            if (state.filter === 'open' && r.completed) return false;
            if (state.filter === 'completed' && !r.completed) return false;
            if (state.terms.length) {
                var hay = norm(r.name + ' ' + (r.upid || '') + ' ' + r.client_id);
                for (var t = 0; t < state.terms.length; t++) {
                    if (hay.indexOf(state.terms[t]) === -1) return false;   // every word must appear
                }
            }
            return true;
        }

        function vitalsCell(r) {
            if (!r.triaged) return '<span class="hz-wl-untriaged">not triaged</span>';
            var v = r.vitals, bits = [];
            var lvlOf = function (kind) {
                var f = r.flags.filter(function (x) { return x.kind === kind; })[0];
                return f ? f.level : null;
            };
            var add = function (label, val, unit, kind) {
                if (val === null) return;
                var lvl = kind ? lvlOf(kind) : null;
                bits.push('<span' + (lvl ? ' class="is-' + lvl + '"' : '') + '>' + label +
                          ' <b>' + val + '</b>' + (unit || '') + '</span>');
            };
            WL.vitals.forEach(function (c) {
                if (c[1] === 'bp') {
                    /* one reading, two numbers: show 150/– rather than drop a half */
                    if (v.sbp === null && v.dbp === null) return;
                    add(c[0], (v.sbp === null ? '–' : v.sbp) + '/' + (v.dbp === null ? '–' : v.dbp), '', 'bp');
                } else {
                    add(c[0], v[c[1]] === undefined ? null : v[c[1]], c[2], c[1] === 'weight' ? null : c[1]);
                }
            });
            return bits.length ? '<div class="hz-wl-vitals">' + bits.join('') + '</div>' : dash;
        }

        /* A row with no flag reads "clear" -- but only for what was graded. When
           the date of birth cannot be read, heart rate, breathing rate and blood
           pressure are not graded at all, and the row says so rather than
           letting "clear" imply they were checked. */
        function flagsCell(r) {
            var out = r.flags.map(function (f) {
                return '<span class="hz-wl-flag is-' + esc(f.level) + '"><span>' + esc(f.text) + '</span></span>';
            }).join('');
            var v = r.vitals || {};
            if (r.rules === 'unknown-age' && (v.hr != null || v.resp != null || v.sbp != null || v.dbp != null)) {
                out += '<span class="hz-wl-ok" title="The date of birth on file could not be read, so the age-dependent limits were not applied.">age unknown: HR, RR, BP not graded</span>';
            } else if (!r.flags.length) {
                out = r.triaged ? '<span class="hz-wl-ok"' + (WL.clearHint ? ' title="' + esc(WL.clearHint) + '"' : '') + '>' + esc(WL.clear || 'clear') + '</span>' : dash;
            }
            return out;
        }

        function labsCell(r) {
            if (!r.labs) return dash;                       /* none ordered: not a zero */
            var back = r.labs.results || 0, out = r.labs.awaiting || 0;
            if (out === 0) return '<span class="hz-wl-lab is-ready">all ' + r.labs.n + ' back</span>';
            if (back > 0) return '<span class="hz-wl-lab is-back">' + back + ' of ' + r.labs.n + ' back</span>';
            return '<span class="hz-wl-lab is-pending">' + out + ' pending</span>';
        }

        function waitCell(r) {
            var arrived = r.arrived_at ? String(r.arrived_at).replace(' ', 'T') : null;
            var clock = r.time ? esc(r.time) : dash;
            if (r.completed) return '<span class="hz-wl-time">' + clock + '</span>';
            if (!arrived || dateEl.value !== TODAY) return '<span class="hz-wl-time">' + clock + '</span>';
            var mins = Math.floor((Date.now() - new Date(arrived).getTime()) / 60000);
            if (isNaN(mins) || mins < 0) return '<span class="hz-wl-time">' + clock + '</span>';
            var txt = mins < 60 ? mins + 'm' : Math.floor(mins / 60) + 'h ' + (mins % 60) + 'm';
            var cls = mins >= 120 ? ' is-long' : (mins >= 60 ? ' is-mid' : '');
            return '<span class="hz-wl-wait' + cls + '">' + txt + '</span><em class="hz-wl-time">' + (r.time ? esc(r.time) : '') + '</em>';
        }

        function queueCell(r) {
            if (!r.queue) return dash;
            var from = r.queue_from === 'triage' ? 'Joined at triage' : (r.queue_from === 'reception' ? 'Joined at reception' : '');
            var when = r.arrived_from ? String(r.arrived_from).slice(11, 16) : '';
            var tip = from + (when ? ' at ' + when : '');
            var tok = (r.token !== null && r.token !== r.queue) ? '<em class="hz-wl-toksrc">tok ' + r.token + '</em>' : '';
            return '<span class="hz-wl-qn' + (r.queue_from === 'triage' ? ' is-triage' : '') + '"'
                 + (tip ? ' title="' + esc(tip) + '"' : '') + '>' + r.queue + '</span>' + tok;
        }
        /* Sort order for "Sickest first". The rule the nurses asked for: anyone
           who could deteriorate comes before anyone who is merely waiting.
           Untriaged outranks labs-pending because an unmeasured patient might be
           an emergency nobody has seen yet, while a patient waiting on a result
           has at least been assessed. Completed visits sink to the bottom. */
        function rank(r) {
            if (r.completed) return 5;
            if (r.severity === 'emergency') return 0;
            if (r.severity === 'priority') return 1;
            if (!r.triaged) return 2;
            if (r.labs && r.labs.awaiting > 0) return 3;
            return 4;
        }
        function ordered(list) {
            var l = list.slice();
            if (state.sort === 'queue') {
                l.sort(function (a, b) { return (a.queue || 9e9) - (b.queue || 9e9); });
                return l;
            }
            l.sort(function (a, b) {
                var d = rank(a) - rank(b);
                if (d) return d;
                return (a.queue || 9e9) - (b.queue || 9e9);
            });
            return l;
        }

        function drawPager(total, from, to, pages) {
            var foot = document.getElementById('hzWlFoot');
            foot.hidden = false;
            var manyPages = pages > 1 && state.per !== 0;
            var btn = function (p, label, dis, on) {
                return '<button type="button" class="hz-wl-pg' + (on ? ' is-on' : '') + '" data-p="' + p + '"' +
                       (dis ? ' disabled' : '') + '>' + label + '</button>';
            };
            var nums = '';
            if (manyPages) {
                var win = [];
                for (var i = 1; i <= pages; i++) {
                    if (i === 1 || i === pages || Math.abs(i - state.page) <= 1) win.push(i);
                }
                var last = 0;
                win.forEach(function (i) {
                    if (last && i - last > 1) nums += '<span class="hz-wl-gap">…</span>';
                    nums += btn(i, i, false, i === state.page);
                    last = i;
                });
            }
            foot.innerHTML =
                '<div class="hz-wl-showing">Showing <b>' + from + '\u2013' + to + '</b> of <b>' + total + '</b></div>' +
                (manyPages
                    ? '<div class="hz-wl-pages">' +
                        btn(state.page - 1, '\u2190 Prev', state.page <= 1, false) + nums +
                        btn(state.page + 1, 'Next \u2192', state.page >= pages, false) +
                      '</div>'
                    : '<div class="hz-wl-pages"></div>') +
                '<label class="hz-wl-per">Rows <select id="hzWlPer">' +
                    [7, 10, 25, 50, 100].map(function (n) { return '<option value="' + n + '"' + (state.per === n ? ' selected' : '') + '>' + n + '</option>'; }).join('') +
                    '<option value="0"' + (state.per === 0 ? ' selected' : '') + '>All</option>' +
                '</select></label>';
        }


        /* Open the selected patient's read-only history modal. */
        body.addEventListener('click', function (event) {

            var trigger = event.target.closest(
                '[data-hz-history-id]'
            );

            if (!trigger || !body.contains(trigger)) return;

            var id = trigger.dataset.hzHistoryId;

            var patient = state.rows.find(function (row) {
                return String(row.client_id) === id;
            });

            if (!patient || !window.HzWorklistHistory) return;

            window.HzWorklistHistory.open({
                client_id: patient.client_id,
                name: patient.name,
                insurance: patient.insurance,
                date: dateEl.value,
                service: WL.label,
                triaged: patient.triaged,
                completed: patient.completed
            }, trigger);

        });

        function draw() {
            drawBar();
            var all = ordered(state.rows.filter(match));
            var total = all.length;
            var pages = state.per === 0 ? 1 : Math.max(1, Math.ceil(total / state.per));
            if (state.page > pages) state.page = pages;
            if (state.page < 1) state.page = 1;
            var start = state.per === 0 ? 0 : (state.page - 1) * state.per;
            var shown = state.per === 0 ? all : all.slice(start, start + state.per);
            caption.innerHTML = total === state.rows.length
                ? '<b>' + total + '</b> patient' + (total === 1 ? '' : 's')
                : '<b>' + total + '</b> of ' + state.rows.length + ' shown';
            var foot = document.getElementById('hzWlFoot');
            if (!state.rows.length) {
                foot.hidden = true; foot.innerHTML = '';
                body.innerHTML = '<div class="hz-wl-msg">No ' + WL.many + ' were queued for ' + esc(WL.label) + ' on this date.' +
                    (state.recent && state.recent.length
                        ? '<div class="hz-wl-recent">Recent days with patients: ' + state.recent.map(function (d) {
                              return '<button type="button" class="hz-wl-day" data-d="' + d.d + '">' + d.d + ' <i>' + d.n + '</i></button>';
                          }).join('') + '</div>'
                        : '') + '</div>';
                return;
            }
            if (!shown.length) {
                foot.hidden = true; foot.innerHTML = '';
                /* name the search term when there is one: "nothing matches this
                   filter" is confusing when the nurse is looking at a typo */
                body.innerHTML = '<div class="hz-wl-msg">' + (state.q
                    ? 'Nothing in this list matches \u201c' + esc(state.q) + '\u201d.'
                    : 'Nothing matches this filter.') + '</div>';
                return;
            }

            var prevRank = null;
            body.innerHTML = '<table class="hz-wl-t"><thead><tr>' +
                '<th class="hz-wl-tok" title="Queue number: first in, first served, counted from reception or triage, whichever came first">#</th><th>Patient</th><th class="hz-wl-agec">Age</th>' +
                '<th>Triage vitals</th><th>Needs attention</th><th>Labs</th><th>Insurance eligibility</th><th class="hz-wl-waitc">Waiting</th><th></th>' +
                '</tr></thead><tbody>' + shown.map(function (r) {
                    var band = '';
                    if (state.sort === 'triage') {
                        var rk = rank(r);
                        if (rk !== prevRank) {
                            var titles = ['Emergency: see now', 'Priority', 'Awaiting triage', 'Waiting on labs', 'Routine', 'Completed'];
                            band = '<tr class="hz-wl-band is-r' + rk + '"><td colspan="9">' + titles[rk] + '</td></tr>';
                            prevRank = rk;
                        }
                    }
                    return band + '<tr class="hz-wl-r' + (r.severity ? ' is-' + r.severity : '') + (r.completed ? ' is-done' : '') + '">' +
                        '<td class="hz-wl-tok">' + queueCell(r) + '</td>' +
                        '<td class="hz-wl-p"><button type="button" class="hz-history-trigger" data-hz-history-id="' + esc(r.client_id) + '"><b>' + esc(r.name) + '</b>' +
                            '<em>' + codeLine(r) + (r.sex ? ' · ' + esc(r.sex) : '') +
                            (r.insurance ? ' · ' + esc(r.insurance) : '') + '</em></button></td>' +
                        '<td class="hz-wl-agec">' + ageLabel(r.age_days) +
                            '<span class="hz-wl-grp is-' + esc(r.group).toLowerCase() + '">' + esc(bandLabel(r.group)) + '</span></td>' +
                        '<td>' + vitalsCell(r) + '</td>' +
                        '<td class="hz-wl-flags">' + flagsCell(r) + '</td>' +
                        '<td>' + labsCell(r) + '</td>' +
                        '<td class="hz-eligibility" data-cid="' + esc(r.client_id) + '">' + eligibilityCell(r) + '</td>' +
                        '<td class="hz-wl-waitc" data-cid="' + r.client_id + '">' + waitCell(r) + '</td>' +
                        '<td class="hz-wl-go"><a class="hz-btn hz-btn-sm ' + (r.completed ? '' : 'hz-btn-primary') + '" href="' + WL.care + '?service=' +
                            SERVICE + '&client_id=' + r.client_id + '&date=' + encodeURIComponent(dateEl.value) + '">' +
                            (r.completed ? 'Review' : 'Open care') + '</a>' +
                            '<button type="button" class="hz-wl-more" data-cid="' + r.client_id +
                            '" aria-haspopup="menu" aria-expanded="false" aria-label="More actions for ' + esc(r.name) + '">' +
                            '<svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="4.5" cy="10" r="1.5"/><circle cx="10" cy="10" r="1.5"/><circle cx="15.5" cy="10" r="1.5"/></svg>' +
                            '</button></td>' +
                        '</tr>';
                }).join('') + '</tbody></table>';
            drawPager(total, start + 1, start + shown.length, pages);
            scheduleEligibility();
        }

        /* Background refresh. The list keeps itself current without the nurse doing
           anything: poll while the tab is visible, redraw only when the data actually
           changed, and never redraw out from under someone who is mid-action. */
        var poll = { ms: 30000, timer: null, sig: null, fails: 0, lastOk: null, pending: false };

        function busy() {
            return !!document.getElementById('hzWorklistHistory')?.open
                || !menu.hidden
                || !xfer.hidden || !done.hidden
                || document.activeElement === search
                || (regBox && regBox.innerHTML !== '' && search.value.trim() !== '');
        }
        function sigOf(d) { return JSON.stringify(d.rows) + '|' + JSON.stringify(d.counts); }

        function refreshWaits() {
            if (dateEl.value !== TODAY) return;
            var by = {};
            state.rows.forEach(function (r) { by[r.client_id] = r; });
            body.querySelectorAll('td.hz-wl-waitc[data-cid]').forEach(function (td) {
                var r = by[td.dataset.cid];
                if (r) td.innerHTML = waitCell(r);
            });
        }

        function staleNote() {
            var el = document.getElementById('hzWlStale');
            if (poll.fails < 3) { if (el) el.remove(); return; }
            if (!el) {
                el = document.createElement('span');
                el.id = 'hzWlStale';
                el.className = 'hz-wl-stale';
                caption.parentNode.insertBefore(el, caption.nextSibling);
            }
            el.textContent = 'not updating \u00b7 last refreshed ' + (poll.lastOk || '\u2013');
            el.title = 'The background refresh has failed ' + poll.fails + ' times. The list below may be out of date.';
        }

        function schedule() {
            clearTimeout(poll.timer);
            poll.timer = setTimeout(tick, poll.ms);
        }
        function tick() {
            if (document.visibilityState !== 'visible') { schedule(); return; }
            load({ silent: true }).then(schedule, schedule);
        }
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') { clearTimeout(poll.timer); tick(); }
        });

        function load(opts) {
            opts = opts || {};
            if (!opts.silent) {
                body.innerHTML = '<div class="hz-wl-msg">Loading the queue&hellip;</div>';
                bar.innerHTML = '';
                caption.textContent = 'Loading…';
            }
            return fetch(base_url + 'api/worklist.php?service=' + SERVICE + '&date=' + encodeURIComponent(dateEl.value))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || d.status !== 'success') throw new Error(d && d.message ? d.message : 'bad');
                    poll.fails = 0;
                    poll.lastOk = new Date().toTimeString().slice(0, 5);
                    staleNote();

                    var sig = sigOf(d);
                    if (opts.silent) {
                        if (sig === poll.sig) { refreshWaits(); return; }   // nothing moved
                        if (busy()) { poll.pending = true; return; }        // wait for them to finish
                    }
                    poll.sig = sig;
                    poll.pending = false;

                    state.rows = d.rows || [];
                    state.counts = d.counts;
                    if (!opts.silent) state.page = 1;
                    state.recent = d.recent_days || [];
                    var meta = document.getElementById('hzWlMeta');
                    if (meta) {
                        var p = dateEl.value.split('-');
                        var when = new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString(undefined,
                            { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                        var n = state.rows.length;
                        meta.textContent = WL.label + ' \u00b7 ' + when + ' \u00b7 ' +
                            (n ? n + ' ' + many(n) + ' queued' : 'no ' + WL.many + ' queued');
                    }
                    if (opts.silent) {
                        var y = window.scrollY;
                        draw();
                        window.scrollTo(0, y);
                    } else {
                        draw();
                    }
                })
                .catch(function () {
                    if (opts.silent) {
                        /* a blip: keep the last good list rather than blanking it, but say
                           so once the failures stop looking like a blip */
                        poll.fails++;
                        staleNote();
                        return;
                    }
                    state.rows = []; state.counts = null;
                    bar.innerHTML = '';
                    caption.textContent = '';
                    body.innerHTML = '<div class="hz-wl-msg is-err">The worklist could not be loaded, so no numbers are shown. ' +
                        'Check the connection and refresh. Do not assume the queue is empty.</div>';
                });
        }

        bar.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-v]'); if (!b) return;
            var which = b.parentElement.dataset.g;
            if (which === 'status') state.filter = b.dataset.v;
            else state.group = b.dataset.v || null;
            state.page = 1;
            draw();
        });

        /* pager: page buttons and the rows-per-page choice */
        document.getElementById('hzWlFoot').addEventListener('click', function (e) {
            var b = e.target.closest('.hz-wl-pg'); if (!b || b.disabled) return;
            state.page = parseInt(b.dataset.p, 10) || 1;
            draw();
            document.querySelector('.hz-wl-panel').scrollIntoView({ block: 'start', behavior: 'smooth' });
        });
        document.getElementById('hzWlFoot').addEventListener('change', function (e) {
            if (e.target.id !== 'hzWlPer') return;
            state.per = parseInt(e.target.value, 10);
            state.page = 1;
            draw();
        });
        body.addEventListener('click', function (e) {
            var d = e.target.closest('.hz-wl-day'); if (!d) return;
            dateEl.value = d.dataset.d; load();
        });

        var regBox = document.getElementById('hzWlReg');
        var clearBtn = document.getElementById('hzWlClear');
        var kbd = document.getElementById('hzWlKbd');
        var regTimer = null, regSeq = 0;

        function regRow(r) {
            var when = r.last_visit
                ? '<b>' + esc(r.last_visit) + '</b>' + (r.visits > 1 ? ' <i>' + r.visits + ' visits</i>' : '')
                : '<span class="hz-wl-none">never seen in ' + esc(WL.label) + '</span>';
            var href = WL.care + '?service=' + SERVICE + '&client_id=' + r.client_id +
                       '&date=' + encodeURIComponent(r.last_visit || dateEl.value);
            return '<tr class="hz-wl-r">' +
                '<td class="hz-wl-tok">' + dash + '</td>' +
                '<td class="hz-wl-p"><b>' + esc(r.name) + '</b><em>' +
                    codeLine(r) + (r.sex ? ' · ' + esc(r.sex) : '') + '</em></td>' +
                '<td class="hz-wl-agec">' + ageLabel(r.age_days) +
                    '<span class="hz-wl-grp is-' + esc(r.group).toLowerCase() + '">' + esc(bandLabel(r.group)) + '</span></td>' +
                '<td class="hz-wl-lastseen" colspan="3">' + when + '</td>' +
                '<td class="hz-wl-waitc"></td>' +
                '<td class="hz-wl-go">' + (r.last_visit
                    ? '<a class="hz-btn hz-btn-sm hz-btn-primary" href="' + href + '">Open record</a>'
                    : '<span class="hz-wl-ok">not queued</span>') + '</td>' +
                '</tr>';
        }

        function drawRegister(q, d) {
            if (!q || !d || d.status !== 'success') { regBox.innerHTML = ''; return; }

            var here = {};
            state.rows.forEach(function (r) { here[r.client_id] = 1; });
            var extra = d.rows.filter(function (r) { return !here[r.client_id]; });
            if (!extra.length) {
                regBox.innerHTML = d.rows.length
                    ? '<div class="hz-wl-regnote">Everyone matching &ldquo;' + esc(q) + '&rdquo; in the register is already on this list.</div>'
                    : '<div class="hz-wl-regnote">No one else in the register matches &ldquo;' + esc(q) + '&rdquo;.</div>';
                return;
            }
            regBox.innerHTML = '<div class="hz-wl-reghead">' +
                    '<b>' + extra.length + (d.truncated ? '+' : '') + '</b> more in the register' +
                    '<span>not on this date&rsquo;s list</span></div>' +
                '<table class="hz-wl-t hz-wl-regt"><tbody>' + extra.map(regRow).join('') + '</tbody></table>' +
                (d.truncated ? '<div class="hz-wl-regnote">Showing the first ' + extra.length + '. Type more to narrow it.</div>' : '');
        }

        function askRegister(q) {
            if (q.length < 2) { regBox.innerHTML = ''; return; }
            var seq = ++regSeq;
            regBox.innerHTML = '<div class="hz-wl-regnote">Searching the register&hellip;</div>';
            fetch(base_url + 'api/patient_search.php?service=' + SERVICE +
                  '&date=' + encodeURIComponent(dateEl.value) + '&q=' + encodeURIComponent(q))
                .then(function (r) { return r.json(); })
                .then(function (d) { if (seq === regSeq) drawRegister(q, d); })
                .catch(function () { if (seq === regSeq) regBox.innerHTML =
                    '<div class="hz-wl-regnote is-err">Could not reach the register.</div>'; });
        }

        function onSearch() {
            var raw = search.value.trim();
            state.q = raw;
            state.terms = terms(raw);
            state.page = 1;
            draw();
            clearBtn.hidden = !raw;
            kbd.hidden = !!raw;
            document.getElementById('hzWlSearchWrap').classList.toggle('is-live', !!raw);
            clearTimeout(regTimer);
            if (!raw) { regBox.innerHTML = ''; regSeq++; return; }
            regTimer = setTimeout(function () { askRegister(raw); }, 250);
        }

        var HAS_SERVICES = <?= count($hz_services) ? 'true' : 'false' ?>;
        var menu = document.createElement('div');
        menu.className = 'hz-wl-menu';
        menu.setAttribute('role', 'menu');
        menu.hidden = true;
        document.body.appendChild(menu);
        var menuRow = null;

        function rowById(cid) {
            for (var i = 0; i < state.rows.length; i++) {
                if (String(state.rows[i].client_id) === String(cid)) return state.rows[i];
            }
            return null;
        }
        function who(r) {
            return esc(r.name) + ' · ' + codeLine(r) + ' · ' + ageLabel(r.age_days);
        }
        function mIco(d) { return '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="' + d + '"/></svg>'; }

        function flushPending() { if (poll.pending && !busy()) { poll.pending = false; load({ silent: true }); } }
        function closeMenu() {
            menu.hidden = true;
            menuRow = null;
            var b = document.querySelector('.hz-wl-more.is-on');
            if (b) { b.classList.remove('is-on'); b.setAttribute('aria-expanded', 'false'); }
            flushPending();
        }
        function openMenu(btn) {
            var r = rowById(btn.dataset.cid);
            if (!r) return;
            closeMenu();
            menuRow = r;
            var items = [
                '<a role="menuitem" target="_blank" rel="noopener" href="' + WL.fiche + '?client_id=' +
                    r.client_id + '&date=' + encodeURIComponent(dateEl.value) + '&service=' + SERVICE + '">' +
                    mIco('M6 7.2V3.2h8v4M6 15.4H4.6A1.4 1.4 0 0 1 3.2 14V9.4A1.4 1.4 0 0 1 4.6 8h10.8a1.4 1.4 0 0 1 1.4 1.4V14a1.4 1.4 0 0 1-1.4 1.4H14M6 12.6h8v4.2H6z') +
                    '<span>Fiche MUSA</span></a>'
            ];
            if (HAS_SERVICES) {
                items.push('<button type="button" role="menuitem" data-a="xfer">' +
                    mIco('M3.2 7h11.6l-2.8-2.8M16.8 13H5.2l2.8 2.8') +
                    '<span>Internal orientation&hellip;</span></button>');
            }
            if (!r.completed) {
                items.push('<button type="button" role="menuitem" data-a="done">' +
                    mIco('M17.2 9.3V10a7.2 7.2 0 1 1-4.3-6.6M17.4 4.6 10 12l-2.2-2.2') +
                    '<span>Mark complete</span></button>');
            } else {
                items.push('<span class="hz-wl-menu-note">Completed' + (r.done_at ? ' at ' + esc(String(r.done_at).substr(11, 5)) : '') + '</span>');
            }
            menu.innerHTML = items.join('');
            menu.hidden = false;

            var b = btn.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight;
            menu.style.left = Math.max(8, Math.min(b.right - w, window.innerWidth - w - 8)) + 'px';
            menu.style.top = (b.bottom + 6 + h > window.innerHeight - 8 ? Math.max(8, b.top - h - 6) : b.bottom + 6) + 'px';
            btn.classList.add('is-on');
            btn.setAttribute('aria-expanded', 'true');
        }

        body.addEventListener('click', function (e) {
            var b = e.target.closest('.hz-wl-more');
            if (!b) return;
            e.stopPropagation();
            if (b.classList.contains('is-on')) closeMenu(); else openMenu(b);
        });
        document.addEventListener('click', function (e) { if (!menu.hidden && !menu.contains(e.target)) closeMenu(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) closeMenu(); });
        window.addEventListener('resize', closeMenu);
        window.addEventListener('scroll', closeMenu, true);

        /* ---- the two dialogs ---------------------------------------------- */
        var xfer = document.getElementById('hzWlXfer'), done = document.getElementById('hzWlDone');
        var xferGo = document.getElementById('hzXferGo'), doneGo = document.getElementById('hzDoneGo');
        var actRow = null;

        function msg(el, text, kind) {
            el.hidden = !text;
            el.textContent = text || '';
            el.className = 'hz-wl-dlg-msg' + (kind ? ' is-' + kind : '');
        }
        function openDlg(d) { d.hidden = false; document.body.classList.add('hz-wl-dlg-open'); }
        function closeDlg(d) {
            d.hidden = true;
            if (xfer.hidden && done.hidden) document.body.classList.remove('hz-wl-dlg-open');
            flushPending();
        }
        [xfer, done].forEach(function (d) {
            d.addEventListener('click', function (e) {
                if (e.target === d || e.target.closest('[data-close]')) closeDlg(d);
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            if (!xfer.hidden) closeDlg(xfer);
            else if (!done.hidden) closeDlg(done);
        });

        menu.addEventListener('click', function (e) {
            var b = e.target.closest('[data-a]');
            if (!b || !menuRow) return;
            actRow = menuRow;
            var a = b.dataset.a;
            closeMenu();
            if (a === 'xfer') {
                document.getElementById('hzXferWho').innerHTML = who(actRow);
                document.getElementById('hzXferTo').value = '';
                document.getElementById('hzXferWhy').value = '';
                msg(document.getElementById('hzXferMsg'), '');
                xferGo.disabled = false;
                xferGo.textContent = 'Transfer';
                openDlg(xfer);
                document.getElementById('hzXferTo').focus();
            } else if (a === 'done') {
                document.getElementById('hzDoneWho').innerHTML = who(actRow);
                msg(document.getElementById('hzDoneMsg'), '');
                doneGo.disabled = false;
                doneGo.textContent = 'Mark complete';
                openDlg(done);
            }
        });

        xferGo.addEventListener('click', function () {
            if (!actRow) return;
            var to = document.getElementById('hzXferTo').value;
            var why = document.getElementById('hzXferWhy').value.trim();
            var m = document.getElementById('hzXferMsg');
            if (!to) { msg(m, 'Choose the service to send this ' + WL.one + ' to.', 'err'); return; }
            if (!why) { msg(m, 'A reason is required for every transfer.', 'err'); return; }
            xferGo.disabled = true; xferGo.textContent = 'Transferring…';
            msg(m, '');
            var fd = new URLSearchParams({
                client_id: actRow.client_id, from_service_id: SERVICE, to_service_id: to,
                transfer_date: dateEl.value, reason: why
            });
            fetch(base_url + '../APIs/opd/internal_transfer.php', {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (d && d.status === 'success') { closeDlg(xfer); load(); }
                else { xferGo.disabled = false; xferGo.textContent = 'Transfer';
                       msg(m, (d && d.message) || 'The transfer was refused.', 'err'); }
            }).catch(function () {
                xferGo.disabled = false; xferGo.textContent = 'Transfer';
                msg(m, 'Could not reach the transfer service.', 'err');
            });
        });

        doneGo.addEventListener('click', function () {
            if (!actRow) return;
            var m = document.getElementById('hzDoneMsg');
            doneGo.disabled = true; doneGo.textContent = 'Closing…';
            var fd = new URLSearchParams({
                completed: '1', client_id: actRow.client_id,
                date: dateEl.value, service: SERVICE
            });

            fetch('../app/views/complete_token.php', {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd
            }).then(function (r) {
                /* complete_token.php answers with HTML, not JSON, so the status
                   line is all there is to check -- but it must be checked: a 500
                   resolved as "success" would close the dialog on an unclosed visit. */
                if (!r.ok) throw new Error('http ' + r.status);
                closeDlg(done); load();
            }).catch(function () {
                doneGo.disabled = false; doneGo.textContent = 'Mark complete';
                msg(m, 'The visit was NOT closed \u2014 the server could not be reached. Try again.', 'err');
            });
        });

        search.addEventListener('blur', function () { setTimeout(flushPending, 150); });
        search.addEventListener('input', onSearch);
        clearBtn.addEventListener('click', function () { search.value = ''; onSearch(); search.focus(); });
        search.addEventListener('keydown', function (e) { if (e.key === 'Escape') { search.value = ''; onSearch(); } });

        document.addEventListener('keydown', function (e) {
            if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
            var t = e.target, tag = t && t.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) return;
            e.preventDefault();
            search.focus();
            search.select();
        });
        document.getElementById('hzWlSort').addEventListener('click', function (e) {
            var b = e.target.closest('button[data-s]'); if (!b) return;
            state.sort = b.dataset.s;
            state.page = 1;
            [].forEach.call(this.querySelectorAll('button'), function (x) { x.classList.toggle('is-on', x === b); });
            draw();
        });
        dateEl.addEventListener('change', load);
        document.getElementById('hzWlRefresh').addEventListener('click', load);
        document.getElementById('hzWlToday').addEventListener('click', function () {
            var n = new Date();
            dateEl.value = n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0');
            load();
        });
        load().then(schedule, schedule);
    })();
    </script>
    <?php endif; ?>

<script src="js/worklist-history.js?v=afc3944b3980"></script>
</body>

</html>
