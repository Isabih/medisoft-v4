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

$date = date('Y-m-d');
<<<<<<< HEAD
$tab  = isset($_GET['tab']) && in_array($_GET['tab'], ['daily', 'hmis', 'diag', 'dental', 'mental', 'eye'], true) ? $_GET['tab'] : 'daily';
=======
$tab  = isset($_GET['tab']) && in_array($_GET['tab'], ['daily', 'hmis', 'diag', 'dental', 'eye'], true) ? $_GET['tab'] : 'daily';
>>>>>>> shema

include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/api/hz_clinical.php';   // hz_is_adult_service()

/* One page, two kinds of queue -- the same split as worklist.php. PCIME
   (service 7, the default) keeps the IMCI register, HMIS Section III and the
   PCIME diagnosis scope it was built with. An adult queue (?service=1 and the
   six services that share opd/opd-adult.php) gets the OPD register keyed on
   the queue, HMIS Section II for 5 years and over, and a queue-keyed
   diagnosis scope. Everything that differs is in $hz_rp; the JavaScript
   branches on RP.adult and never on a service id. */
$service  = isset($_GET['service']) ? (int) $_GET['service'] : 7;
$hz_adult = hz_is_adult_service($service);
if (!$hz_adult && $service !== 7) { $service = 7; }
$hz_svc_name = '';
try {
    $hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $hz_sn->execute([$service]);
<<<<<<< HEAD
    $hz_svc_name = hz_service_label($service, (string) $hz_sn->fetchColumn());
=======
    $hz_svc_name = hz_service_label($service, (string) $hz_sn->fetchColumn());   // Eye-care for the host's OPHTALMOLOGY
>>>>>>> shema
} catch (Throwable $e) { /* generic label below */ }
$hz_svc_pretty = $hz_svc_name !== '' ? preg_replace('/\bOpd\b/', 'OPD', ucwords(strtolower($hz_svc_name))) : ($hz_adult ? 'OPD' : 'PCIME');
$hz_rp = $hz_adult ? [
    'service'  => $service, 'adult' => true,
    'label'    => $hz_svc_pretty, 'one' => 'patient', 'many' => 'patients',
    'worklist' => 'worklist.php?service=' . $service,
    'title'    => $hz_svc_pretty . ' reports',
    'sub'      => ['daily' => 'Daily ' . $hz_svc_pretty . ' register', 'hmis' => 'HMIS section II, outpatients 5 years and over', 'diag' => 'Counts by diagnosis'],
    'tabtitle' => ['daily' => 'Every ' . $hz_svc_pretty . ' visit, line by line', 'hmis' => 'HMIS section II, outpatient consultations', 'diag' => 'Counts for any diagnosis or indicator'],
    'scope'    => $hz_svc_pretty . ' visits',
    'file'     => strtolower(preg_replace('/[^a-z0-9]+/i', '-', $hz_svc_pretty)),
] : [
    'service'  => 7, 'adult' => false,
    'label'    => 'PCIME', 'one' => 'child', 'many' => 'children',
    'worklist' => 'worklist.php?service=7',
    'title'    => 'PCIME reports',
    'sub'      => ['daily' => 'Daily PCIME register', 'hmis' => 'HMIS section III, IMCI under 5', 'diag' => 'Counts by diagnosis'],
    'tabtitle' => ['daily' => 'Every PCIME visit, line by line', 'hmis' => 'HMIS section III, IMCI under 5', 'diag' => 'Counts for any diagnosis or indicator'],
    'scope'    => 'PCIME visits',
    'file'     => 'pcime',
];
/* Dentistry (14 Oct 2026, PLANS/08-dental §6 phase 5): one more tab, the Dental register. No dental
   HMIS tab: the Dentistry HMIS section is not established (decision D8). */
$hz_dental = $hz_adult && hz_is_dental_service($service);
if ($hz_dental) {
    $hz_rp['dental'] = true;
    $hz_rp['sub']['dental'] = 'Dental register: acts with teeth, follow-up and next RDV';
    $hz_rp['tabtitle']['dental'] = 'Every dental visit with the dental acts and the teeth they were done on';
} elseif ($tab === 'dental') {
    $tab = 'daily';
}
<<<<<<< HEAD
/* Mental Health register only. No HMIS section until the programme defines one (decision D12). */
$hz_mental = $hz_adult && hz_is_mental_service($service);
if ($hz_mental) {
    $hz_rp['mental'] = true;
    $hz_rp['sub']['mental'] = 'Mental health register';
    $hz_rp['tabtitle']['mental'] = 'Every mental health visit with the programme record';
} elseif ($tab === 'mental') {
    $tab = 'daily';
}
/* Eye register only. HMIS section II.F already counts four eye diagnoses. No campaign indicator was found (decision D6). */
$hz_eye = $hz_adult && hz_is_eye_service($service);
if ($hz_eye) {
    $hz_rp['eye'] = true;
    $hz_rp['sub']['eye'] = 'Eye register';
    $hz_rp['tabtitle']['eye'] = 'Every eye visit with complaints, vision, diagnosis, treatment and outcome';
=======
/* Eye-care (22 Oct 2026, PLANS/03-eye-care §6 phase 5): one more tab, the Eye register. No eye-care HMIS tab: the
   HMIS section and the campaign indicators are not established (decision D6), so nothing is invented. */
$hz_eye = $hz_adult && hz_is_eye_service($service);
if ($hz_eye) {
    $hz_rp['eye'] = true;
    $hz_rp['sub']['eye'] = 'Eye register: complaints, vision tests and treatment';
    $hz_rp['tabtitle']['eye'] = 'Every eye-care visit with the eye complaint, the vision tests and the treatment type';
>>>>>>> shema
} elseif ($tab === 'eye') {
    $tab = 'daily';
}
$hz_wl = ['title' => $hz_adult ? $hz_svc_pretty . ' worklist' : 'IMCI worklist'];   // sidebar link title
$hz_module = $hz_adult ? $hz_svc_pretty . ' Module' : 'PCIME Module';                            // navbar / sidebar
$hz_nav_title = 'Reports';                                                          // navbar page name

$hz_facility = '';
try {
    $hz_fa = $dbh->query("SELECT hc, district, province FROM address WHERE address_id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($hz_fa) {
        $hz_facility = trim((string) $hz_fa['hc']);
        if (!empty($hz_fa['district'])) $hz_facility .= ($hz_facility ? ', ' : '') . trim((string) $hz_fa['district']);
    }
} catch (Exception $e) { /* print header simply omits the facility */ }
$hz_user = isset($_SESSION['name']) ? (string) $_SESSION['name'] : '';
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/hearts.css?v=127"> <!-- v120 2026-10-11: adds the .hz-acctmodal-* My Account popup classes -->
    <title><?= htmlspecialchars($hz_rp['title']) ?></title>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="hz-content hz-rp">

                <header class="hz-rp-head">
                    <h1 class="hz-rp-h1">Reports</h1>
                    <nav class="hz-rp-tabs" id="hzRpTabs" role="tablist" aria-label="Report type">
                        <button type="button" data-t="daily" role="tab" aria-selected="false" title="<?= htmlspecialchars($hz_rp['tabtitle']['daily']) ?>">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3.5" y="4.5" width="13" height="12" rx="2"/><path d="M3.5 8.5h13M7 3v3M13 3v3"/></svg><span>Daily register</span></button>
                        <button type="button" data-t="hmis" role="tab" aria-selected="false" title="<?= htmlspecialchars($hz_rp['tabtitle']['hmis']) ?>">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 16V9M8 16V5M12 16v-6M16 16V7"/><path d="M3 17h14"/></svg><span>HMIS</span></button>
                        <button type="button" data-t="diag" role="tab" aria-selected="false" title="<?= htmlspecialchars($hz_rp['tabtitle']['diag']) ?>">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 6h12M4 10h8M4 14h5"/><circle cx="14.5" cy="13.5" r="2.6"/><path d="m16.4 15.4 1.6 1.6"/></svg><span>By diagnosis</span></button>
                        <?php if ($hz_dental): ?>
                        <button type="button" data-t="dental" role="tab" aria-selected="false" title="<?= htmlspecialchars($hz_rp['tabtitle']['dental']) ?>">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M6 3.5c-1.7 0-3 1.4-3 3.4 0 2.5 1 4.2 1.7 6.7.4 1.7.8 3.4 1.9 3.4 1.3 0 1.2-2.8 1.9-4.2.3-.7 1.3-.7 1.7 0 .7 1.4.6 4.2 1.9 4.2 1.1 0 1.5-1.7 1.9-3.4.7-2.5 1.7-4.2 1.7-6.7 0-2-1.3-3.4-3-3.4-1.5 0-2.4.8-4.2.8S7.5 3.5 6 3.5z"/></svg><span>Dental register</span></button>
                        <?php endif; ?>
<<<<<<< HEAD
                        <?php if ($hz_mental): ?>
                        <button type="button" data-t="mental" role="tab" aria-selected="false" title="<?= htmlspecialchars($hz_rp['tabtitle']['mental']) ?>">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="7" r="2.4"/><path d="M4.5 16.5c.6-2.4 2.6-3.8 5.5-3.8s4.9 1.4 5.5 3.8"/></svg><span>Mental health register</span></button>
                        <?php endif; ?>
                        <?php if ($hz_eye): ?>
                        <button type="button" data-t="eye" role="tab" aria-selected="false" title="<?= htmlspecialchars($hz_rp['tabtitle']['eye']) ?>">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="2.2"/><path d="M2 10s3-4.6 8-4.6S18 10 18 10s-3 4.6-8 4.6S2 10 2 10z"/></svg><span>Eye register</span></button>
=======
                        <?php if ($hz_eye): ?>
                        <button type="button" data-t="eye" role="tab" aria-selected="false" title="<?= htmlspecialchars($hz_rp['tabtitle']['eye']) ?>">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M1.5 10s3-5.5 8.5-5.5S18.5 10 18.5 10s-3 5.5-8.5 5.5S1.5 10 1.5 10z"/><circle cx="10" cy="10" r="2.6"/></svg><span>Eye register</span></button>
>>>>>>> shema
                        <?php endif; ?>
                    </nav>
                    <p class="hz-rp-h1-sub" id="hzRpSub" hidden></p>
                    <div class="hz-rp-head-a">
                        <span class="hz-rp-fac"><i class="fas fa-hospital-alt"></i> <?= htmlspecialchars($hz_facility !== '' ? $hz_facility : 'Medisoft') ?></span>
                        <button type="button" class="hz-btn" id="hzRpCsv" disabled><i class="fas fa-download"></i> CSV</button>
                        <button type="button" class="hz-btn" id="hzRpPrint" disabled><i class="fas fa-print"></i> Print</button>
                    </div>
                </header>

                <div class="hz-rp-print-head" aria-hidden="true">
                    <div class="hz-rp-ph-fac"><?= htmlspecialchars($hz_facility !== '' ? $hz_facility : 'Medisoft') ?></div>
                    <div class="hz-rp-ph-t" id="hzRpPhTitle"></div>
                    <div class="hz-rp-ph-m" id="hzRpPhMeta"></div>
                </div>

                <section class="hz-rp-panel" data-p="daily" hidden>
                    <div class="hz-rp-bar">
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Period</span>
                            <div class="hz-rp-fld-c">
                                <label class="hz-wl-date"><span>From</span><input type="date" id="hzDFrom" value="<?= $date ?>"></label>
                                <span class="hz-rp-to">to</span>
                                <label class="hz-wl-date"><span>To</span><input type="date" id="hzDTo" value="<?= $date ?>"></label>
                                <div class="hz-rp-quick">
                                    <button type="button" class="hz-chip" data-q="today">Today</button>
                                    <button type="button" class="hz-chip" data-q="week">This week</button>
                                    <button type="button" class="hz-chip" data-q="month">This month</button>
                                </div>
                            </div>
                        </div>
                        <?php if ($hz_adult): ?>
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Show</span>
                            <div class="hz-rp-fld-c">
                                <div class="hz-wl-fg" id="hzDBand">
                                    <button type="button" data-b="all" class="is-on">All</button>
                                    <button type="button" data-b="emergency" title="Emergency triage flag"><span class="hz-wl-dot is-emergency"></span>Emergency</button>
                                    <button type="button" data-b="priority" title="Priority triage flag"><span class="hz-wl-dot is-priority"></span>Priority</button>
                                    <button type="button" data-b="Adult" title="12 and over">12+</button>
                                    <button type="button" data-b="Child" title="5 to 11">5 – 11</button>
                                    <button type="button" data-b="Under5" title="Under 5: belongs in PCIME">Under 5</button>
                                    <button type="button" data-b="open" title="Not closed by the end of the day">Not closed</button>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Age band</span>
                            <div class="hz-rp-fld-c">
                                <div class="hz-wl-fg" id="hzDBand">
                                    <button type="button" data-b="all" class="is-on">All</button>
                                    <button type="button" data-b="white"><span class="hz-wl-dot is-white"></span>White</button>
                                    <button type="button" data-b="red"><span class="hz-wl-dot is-red"></span>Red</button>
                                    <button type="button" data-b="yellow"><span class="hz-wl-dot is-yellow"></span>Yellow</button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <button type="button" class="hz-btn hz-btn-primary hz-rp-run" id="hzDRun"><i class="fas fa-play"></i> Run report</button>
                    </div>
                    <div class="hz-wl-panel hz-rp-block">
                        <div class="hz-wl-listhead">
                            <div class="hz-rp-kpis" id="hzDKpis"></div>
                            <span class="hz-rp-cap" id="hzDCaption">Choose a period, then run the register</span>
                            <div class="hz-rp-head-r">
                                <div class="hz-wl-searchwrap hz-rp-find" id="hzDFindWrap" hidden><svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg><input type="search" id="hzDFind" class="hz-wl-search" autocomplete="off" spellcheck="false" placeholder="Find a <?= $hz_rp['one'] ?>, diagnosis, medicine…" aria-label="Filter the register"><kbd class="hz-wl-kbd">/</kbd><button type="button" class="hz-wl-clear" id="hzDFindClear" hidden aria-label="Clear the filter">&times;</button></div>
                            </div>
                        </div>
                        <div class="hz-rp-scroll" id="hzDBody"></div>
                        <div class="hz-rp-reg" id="hzDReg" hidden></div>
                    </div>
                </section>

                <?php if ($hz_dental): ?>
                <section class="hz-rp-panel" data-p="dental" hidden>
                    <div class="hz-rp-bar">
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Period</span>
                            <div class="hz-rp-fld-c">
                                <label class="hz-wl-date"><span>From</span><input type="date" id="hzNFrom" value="<?= $date ?>"></label>
                                <span class="hz-rp-to">to</span>
                                <label class="hz-wl-date"><span>To</span><input type="date" id="hzNTo" value="<?= $date ?>"></label>
                                <div class="hz-rp-quick" id="hzNQuick">
                                    <button type="button" class="hz-chip" data-q="today">Today</button>
                                    <button type="button" class="hz-chip" data-q="week">This week</button>
                                    <button type="button" class="hz-chip" data-q="month">This month</button>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="hz-btn hz-btn-primary hz-rp-run" id="hzNRun"><i class="fas fa-play"></i> Run report</button>
                    </div>
                    <div class="hz-wl-panel hz-rp-block">
                        <div class="hz-wl-listhead">
                            <div class="hz-rp-kpis" id="hzNKpis"></div>
                            <span class="hz-rp-cap" id="hzNCaption">Choose a period, then run the register</span>
                            <div class="hz-rp-head-r">
                                <div class="hz-wl-searchwrap hz-rp-find" id="hzNFindWrap" hidden><svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg><input type="search" id="hzNFind" class="hz-wl-search" autocomplete="off" spellcheck="false" placeholder="Find a patient, act, tooth, diagnosis…" aria-label="Filter the dental register"><kbd class="hz-wl-kbd">/</kbd><button type="button" class="hz-wl-clear" id="hzNFindClear" hidden aria-label="Clear the filter">&times;</button></div>
                            </div>
                        </div>
                        <div class="hz-rp-scroll" id="hzNBody"></div>
                    </div>
                    <p class="hz-rp-note">One line per visit in the <?= htmlspecialchars($hz_rp['label']) ?> queue. Patient, age, catchment, final diagnosis, medicines and outcome are the daily register's; New / follow-up comes from the queue (an earlier <?= htmlspecialchars($hz_rp['label']) ?> visit); dental acts are the act lines on the visit's bill, with the teeth recorded on each (removed lines are struck through). A dash means not recorded or not known, never zero. There is no dental HMIS tab yet: the Dentistry HMIS section has not been established.</p>
                </section>
                <?php endif; ?>

<<<<<<< HEAD
                <?php if ($hz_mental): ?>
                <section class="hz-rp-panel" data-p="mental" hidden>
                    <div class="hz-rp-bar">
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Period</span>
                            <div class="hz-rp-fld-c">
                                <label class="hz-wl-date"><span>From</span><input type="date" id="hzMFrom" value="<?= $date ?>"></label>
                                <span class="hz-rp-to">to</span>
                                <label class="hz-wl-date"><span>To</span><input type="date" id="hzMTo" value="<?= $date ?>"></label>
                            </div>
                        </div>
                        <button type="button" class="hz-btn hz-btn-primary hz-rp-run" id="hzMRun"><i class="fas fa-play"></i> Run report</button>
                    </div>
                    <div class="hz-wl-panel hz-rp-block">
                        <div class="hz-wl-listhead">
                            <span class="hz-rp-cap" id="hzMCaption">Choose a period, then run the register</span>
                        </div>
                        <div class="hz-rp-scroll" id="hzMBody"></div>
                    </div>
                    <p class="hz-rp-note">One line per Mental Health visit. Patient, diagnosis, medicines and outcome come from the daily register. Programme status, classification, PHQ-9, treatment and the next appointment come from the programme record. A dash means not recorded. There is no Mental Health HMIS section.</p>
                </section>
                <?php endif; ?>

=======
>>>>>>> shema
                <?php if ($hz_eye): ?>
                <section class="hz-rp-panel" data-p="eye" hidden>
                    <div class="hz-rp-bar">
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Period</span>
                            <div class="hz-rp-fld-c">
                                <label class="hz-wl-date"><span>From</span><input type="date" id="hzEFrom" value="<?= $date ?>"></label>
                                <span class="hz-rp-to">to</span>
                                <label class="hz-wl-date"><span>To</span><input type="date" id="hzETo" value="<?= $date ?>"></label>
<<<<<<< HEAD
=======
                                <div class="hz-rp-quick" id="hzEQuick">
                                    <button type="button" class="hz-chip" data-q="today">Today</button>
                                    <button type="button" class="hz-chip" data-q="week">This week</button>
                                    <button type="button" class="hz-chip" data-q="month">This month</button>
                                </div>
>>>>>>> shema
                            </div>
                        </div>
                        <button type="button" class="hz-btn hz-btn-primary hz-rp-run" id="hzERun"><i class="fas fa-play"></i> Run report</button>
                    </div>
                    <div class="hz-wl-panel hz-rp-block">
                        <div class="hz-wl-listhead">
<<<<<<< HEAD
                            <span class="hz-rp-cap" id="hzECaption">Choose a period, then run the register</span>
                        </div>
                        <div class="hz-rp-scroll" id="hzEBody"></div>
                    </div>
                    <p class="hz-rp-note">One line per Eye-care visit. Patient, age, sex, diagnosis and outcome come from the daily register. Context, complaints, distance vision, pinhole, near vision and treatment come from the eye record. A dash means not recorded or not assessed. An eye with no result is left blank. HMIS section II.F already counts four eye diagnoses for outpatients. No campaign indicator for eye care was found, so none is shown here.</p>
=======
                            <div class="hz-rp-kpis" id="hzEKpis"></div>
                            <span class="hz-rp-cap" id="hzECaption">Choose a period, then run the register</span>
                            <div class="hz-rp-head-r">
                                <div class="hz-wl-searchwrap hz-rp-find" id="hzEFindWrap" hidden><svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg><input type="search" id="hzEFind" class="hz-wl-search" autocomplete="off" spellcheck="false" placeholder="Find a patient, symptom, diagnosis…" aria-label="Filter the eye register"><kbd class="hz-wl-kbd">/</kbd><button type="button" class="hz-wl-clear" id="hzEFindClear" hidden aria-label="Clear the filter">&times;</button></div>
                            </div>
                        </div>
                        <div class="hz-rp-scroll" id="hzEBody"></div>
                    </div>
                    <p class="hz-rp-note">One line per visit in the <?= htmlspecialchars($hz_rp['label']) ?> queue. Patient, age, final diagnosis, medicines and outcome are the daily register's; the eye complaint, the vision tests (WHO eye assessment) and the treatment type are what was recorded in the eye-care step. A dash means not recorded or not known, never zero: a visit with no eye-care record shows dashes, and a question that was not asked stays <b>not assessed</b>. There is no eye-care HMIS tab yet: the HMIS section and the campaign indicators have not been established.</p>
>>>>>>> shema
                </section>
                <?php endif; ?>

                <section class="hz-rp-panel" data-p="hmis" hidden>
                    <div class="hz-rp-bar">
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Reporting month</span>
                            <div class="hz-rp-fld-c">
                                <label class="hz-wl-date"><span>Month</span><input type="month" id="hzHMonth" value="<?= date('Y-m') ?>"></label>
                                <div class="hz-rp-quick">
                                    <button type="button" class="hz-chip" data-q="this">This month</button>
                                    <button type="button" class="hz-chip" data-q="last">Last month</button>
                                </div>
                            </div>
                        </div>
                        <?php if ($hz_adult): ?>
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Where</span>
                            <div class="hz-rp-fld-c">
                                <div class="hz-wl-fg" id="hzHScope">
                                    <button type="button" data-s="svc" class="is-on"><?= htmlspecialchars($hz_rp['scope']) ?></button>
                                    <button type="button" data-s="all">Whole facility</button>
                                </div>
                            </div>
                        </div>
                        <!-- Form prints the sheet as the government form has it; With checks
                             adds the totals, what hmis.php files, and the visits the form has
                             no row for. Both show the same figures. -->
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">View</span>
                            <div class="hz-rp-fld-c">
                                <div class="hz-wl-fg" id="hzHView">
                                    <button type="button" data-v="form" class="is-on" title="The sheet exactly as the form prints it">Form</button>
                                    <button type="button" data-v="audit" title="The same sheet plus the checking columns and rows">With checks</button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <button type="button" class="hz-btn hz-btn-primary hz-rp-run" id="hzHRun"><i class="fas fa-play"></i> Run report</button>
                    </div>
                    <?php if ($hz_adult): ?>
                    <!-- Section II is six blocks (A-F) plus the oxygen block, so the
                         month header and the totals stay here and each block renders as
                         its own card into hzHBody. One tall inner scrollbar for all of
                         them made the column headers scroll out of sight. -->
                    <div class="hz-wl-panel hz-rp-block hz-hmis hz-hmis-lead">
                        <div class="hz-wl-listhead"><div class="hz-rp-kpis" id="hzHKpis"></div><span class="hz-rp-scope" id="hzHCap"></span></div>
                    </div>
                    <div class="hz-hmis-flow" id="hzHBody"></div>
                    <details class="hz-rp-defs">
                        <summary><i class="fas fa-info-circle"></i> How each figure is counted, and how it differs from what hmis.php files</summary>
                        <div id="hzHDefs"></div>
                    </details>
                    <?php else: ?>
                    <div class="hz-wl-panel hz-rp-block hz-hmis">
                        <div class="hz-hmis-title"><span class="hz-hmis-num">III.</span> <span>Integrated Management of Childhood Illnesses for children under 5</span> <span class="hz-rp-scope" id="hzHCap"></span></div>
                        <div class="hz-wl-listhead"><div class="hz-rp-kpis" id="hzHKpis"></div></div>
                        <div class="hz-rp-scroll" id="hzHBody"></div>
                    </div>
                    <details class="hz-rp-defs">
                        <summary><i class="fas fa-info-circle"></i> How each row is counted</summary>
                        <div id="hzHDefs"></div>
                    </details>
                    <?php endif; ?>
                </section>

                <section class="hz-rp-panel" data-p="diag" hidden>
                    <div class="hz-rp-bar">
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Period</span>
                            <div class="hz-rp-fld-c">
                                <label class="hz-wl-date"><span>From</span><input type="date" id="hzXFrom" value="<?= date('Y-m-01') ?>"></label>
                                <span class="hz-rp-to">to</span>
                                <label class="hz-wl-date"><span>To</span><input type="date" id="hzXTo" value="<?= $date ?>"></label>
                            </div>
                        </div>
                        <div class="hz-rp-fld">
                            <span class="hz-rp-fld-l">Where</span>
                            <div class="hz-rp-fld-c">
                                <div class="hz-wl-fg" id="hzXScope">
                                    <button type="button" data-s="<?= $hz_adult ? 'svc' : 'pcmi' ?>" class="is-on"><?= htmlspecialchars($hz_rp['scope']) ?></button>
                                    <button type="button" data-s="all">Whole facility</button>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="hz-btn hz-btn-primary hz-rp-run" id="hzXRun" disabled><i class="fas fa-play"></i> Run report</button>
                    </div>

                    <div class="hz-rp-pick">
                        <div class="hz-rp-pick-head">
                            <span class="hz-rp-fld-l">What to count</span>
                            <div class="hz-wl-fg" id="hzXMode">
                                <button type="button" data-m="ind" class="is-on">An HMIS indicator</button>
                                <button type="button" data-m="dx">Diagnoses I choose</button>
                            </div>
                        </div>
                        <div class="hz-rp-pick-body" data-m="ind">
                            <select id="hzXInd" class="hz-rp-sel"><option value="">Loading indicators&hellip;</option></select>
                            <div class="hz-rp-pick-hint" id="hzXIndHint">Each indicator counts the Medisoft diagnoses mapped to it in the HMIS return.</div>
                        </div>
                        <div class="hz-rp-pick-body" data-m="dx" hidden>
                            <div class="hz-wl-searchwrap hz-rp-dxwrap">
                                <svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
                                <input type="search" id="hzXSearch" class="hz-wl-search" autocomplete="off" spellcheck="false" placeholder="Search a diagnosis by name or code">
                            </div>
                            <div class="hz-rp-dxlist" id="hzXSug" hidden></div>
                            <div class="hz-rp-chips" id="hzXChips"></div>
                            <div class="hz-rp-pick-hint" id="hzXDxHint">Add as many as you need; they are counted separately and totalled.</div>
                        </div>
                    </div>

                    <div class="hz-wl-panel hz-rp-block">
                        <div class="hz-wl-listhead">
                            <div class="hz-rp-kpis" id="hzXKpis"></div>
                            <span class="hz-rp-cap" id="hzXCaption">Choose what to count, then run</span>
                            <span class="hz-rp-scope" id="hzXCap"></span>
                        </div>
                        <div class="hz-rp-scroll" id="hzXBody"></div>
                    </div>
                    <div class="hz-wl-panel hz-rp-block" id="hzXPatWrap" hidden>
                        <div class="hz-wl-listhead">
                            <span id="hzXPatCap">Patients</span>
                            <div class="hz-rp-head-r">
                                <div class="hz-wl-searchwrap hz-rp-find" id="hzXFindWrap" hidden><svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg><input type="search" id="hzXFind" class="hz-wl-search" autocomplete="off" spellcheck="false" placeholder="Find a patient…" aria-label="Filter the patient list"><kbd class="hz-wl-kbd">/</kbd><button type="button" class="hz-wl-clear" id="hzXFindClear" hidden aria-label="Clear the filter">&times;</button></div>
                                <button type="button" class="hz-btn hz-btn-sm" id="hzXPatAll" hidden><i class="fas fa-arrow-left"></i> All diagnoses</button>
                            </div>
                        </div>
                        <div class="hz-rp-scroll" id="hzXPat"></div>
                    </div>
                    <p class="hz-rp-note">Counts every diagnosis recorded in the period, ignoring deleted ones. <?= $hz_adult ? htmlspecialchars($hz_rp['scope']) . ' keeps only diagnoses made on a day the patient was in the ' . htmlspecialchars($hz_rp['label']) . ' queue' : 'PCIME visits keeps only diagnoses made during a PCIME KIDS visit' ?>; whole facility includes every service. Under five means under 1826 days at the visit.</p>
                </section>

            </div>
        </div>
    </div>

    <script>window.HZ_RP = { user: <?= json_encode($hz_user, JSON_UNESCAPED_UNICODE) ?>, profile: <?= json_encode($hz_rp, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, tab: <?= json_encode($tab) ?> };</script>
<<<<<<< HEAD
    <script src="js/reports.js?v=4"></script>
=======
    <script src="js/reports.js?v=3"></script>
>>>>>>> shema
</body>
</html>
