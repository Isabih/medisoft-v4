<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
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
require_once __DIR__ . '/../config/user_module_access.php';
if (!ms_user_can_access_service($service)) ms_require_module_access('service:' . $service);
require_once __DIR__ . '/api/hz_clinical.php';   // hz_is_adult_service(): which queues are "adult"

/* One page, four kinds of queue (PCIME, the adult queues, CPN, Maternity). Everything that
   differs is in $hz_wl (config/worklist-profiles.php), so js/worklist.js never tests a service id. */
$hz_adult = hz_is_adult_service($service);
$hz_anc   = hz_is_anc_service($service);      // CPN / antenatal (service 2): ANC wording, Open care -> cpn/cpn.php
$hz_maternity = hz_is_maternity_service($service);  // Maternity (service 5): maternity wording, Open care -> maternity/maternity.php
$hz_svc_name = '';
try {
    $hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $hz_sn->execute([$service]);
    $hz_svc_name = hz_service_label($service, (string) $hz_sn->fetchColumn());   // Eye-care for the host's OPHTALMOLOGY
} catch (Throwable $e) { /* falls back to a generic label below */ }
$hz_svc_pretty = $hz_svc_name !== '' ? preg_replace('/\bOpd\b/', 'OPD', ucwords(strtolower($hz_svc_name))) : 'OPD';

require_once __DIR__ . '/config/worklist-profiles.php';   // hz_worklist_profile(): wording, care page, age groups, vitals per queue
$hz_nutrition_q = hz_is_nutrition_service($service, $dbh);   // Nutrition (PLANS/09-nutrition): id read by name
$hz_cancer_q = hz_is_cancer_service($service, $dbh);
$hz_wl = hz_worklist_profile(
    $hz_maternity,
    $hz_anc,
    $hz_adult,
    $hz_svc_pretty,
    hz_is_dental_service($service),
    $hz_nutrition_q,
    hz_is_mental_service($service),
    hz_is_eye_service($service),
    $hz_cancer_q
);
if (hz_is_surgery_service($service)) {   // Surgery (PLANS/12-surgery): its own page, same look as opd-adult.php; a child under 5 stays in Surgery (S9)
    $hz_wl['care'] = '../opd/surgery.php';
    foreach ($hz_wl['groups'] as &$hz_g) if ($hz_g['k'] === 'Under5') $hz_g['hint'] = 'Under 5: IITT limits do not apply';
    unset($hz_g);
}
$hz_module = $hz_maternity ? 'Maternity Module' : ($hz_anc ? 'CPN Module' : ($hz_nutrition_q ? 'Nutrition' : ($hz_cancer_q ? 'Cancer Screening' : ($hz_adult ? $hz_svc_pretty . ' Module' : 'PCIME Module'))));   // read by sections/navbar.php and sidebar.php

$hz_services = [];
try {
    $hz_ss = $dbh->query("SELECT id, service FROM services WHERE id NOT IN (12,16,17) ORDER BY service ASC");
    $hz_services = $hz_ss->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { /* the row menu simply omits the option */ }
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
    <script src="<?= ms_vendor('jquery') ?>"></script>
    <link rel="stylesheet" href="css/hearts.css?v=128"> <!-- v120 2026-10-11: adds the .hz-acctmodal-* My Account popup classes -->
    <?php if (hz_is_dental_service($service)): ?><link rel="stylesheet" href="css/dental.css?v=1"><?php endif; ?>
    <?php if (hz_is_eye_service($service)): ?><link rel="stylesheet" href="css/eye.css?v=1"><?php endif; ?>

    <title><?= htmlspecialchars($hz_wl['title']) ?></title>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
    <link rel="stylesheet" href="css/worklist-history.css?v=0724fe19e099">
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="hz-content">

                <?php if ($hz_anc): include __DIR__ . '/sections/worklist-anc.php'; else: ?>
                <?php if ($hz_maternity) { $hz_wl_tab = 'queue'; include __DIR__ . '/sections/worklist-tabs.php'; } /* 6 Oct: Today's queue · Follow-up */ ?>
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
                        <?php if (!empty($hz_wl['programmePage'])): ?>
                        <a class="hz-btn" href="<?= htmlspecialchars($hz_wl['programmePage']) ?>?service=<?= (int) $service ?>">Programme</a>
                        <?php endif; ?>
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
                                   placeholder="Search this list or the whole register by name, patient ID / client code, or UPID">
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
                                        <option value="<?= (int) $hz_s['id'] ?>"><?= htmlspecialchars(hz_service_label($hz_s['id'], $hz_s['service'])) ?></option>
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

    <script>window.HZ_WL = { service: <?= (int) $service ?>, profile: <?= json_encode($hz_wl, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, hasServices: <?= count($hz_services) ? 'true' : 'false' ?> };</script>
    <script src="js/worklist-history.js?v=bd605d17adc1"></script>
    <script src="js/worklist.js?v=20261208e"></script>
    <script src="js/worklist-labs.js?v=2"></script><!-- 3 Dec 2026: the Labs chip opens the laboratory detail -->
    <?php endif; ?>

</body>

</html>
