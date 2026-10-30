<<<<<<< HEAD
<!DOCTYPE html>
<html lang="en">
<?php
/**
 * OPD Adults consultation page, on the HEARTS360 shell (11 Sep 2026).
 *
 * UI only. Every id, name, endpoint and handler the previous page used is
 * kept; the care modal (../care/js/care-modal.js, profile 'adult') moves the
 * existing nodes into its steps at load. Host files are not touched.
 * What changed on the page itself is listed in the project document
 * opd-adult-page-analysis.md, section 7.
 */
session_start();

if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
	exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: ../logout.php");
	}
}
$_SESSION['timeout'] = time();
/////////////////////
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
error_reporting(1 | 0);
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');
require_once __DIR__ . '/../care/api/hz_clinical.php';   // age parsing + which triage limits apply
$client = getClientInfo($code);

// Guard: prevent infinite self-redirects
$currentFile = basename($_SERVER['PHP_SELF']);

function redirectIfNotSame($target, $currentFile)
{
	$targetFile = basename(parse_url($target, PHP_URL_PATH));
	if ($currentFile !== $targetFile) {
		header("Location: $target");
		exit;
	}
}

/* Nutrition (PLANS/09-nutrition Phase 3, 16 Oct 2026): a nutrition visit opens this page with the nutrition
   profile regardless of age -- the under-5 redirect to PCIME below applies to the other services only. The
   service id is read by name from `services` (hz_is_nutrition_service), never typed. */
$hz_nutrition_page = hz_is_nutrition_service($service, $dbh);

if ($hz_nutrition_page) {
	/* stays here: routing for this service is the 'else' branch's case 18 / adult-page rule */
} elseif ($client['age_group'] == 'White') {
	redirectIfNotSame("../pcmi/pcmi.php?service=7&client_id=$code&date=$date", $currentFile);
} elseif ($client['age_group'] == 'Yellow') {
	redirectIfNotSame("../pcmi/pcmi-yellow.php?service=7&client_id=$code&date=$date", $currentFile);
} elseif ($client['age_group'] == 'Red') {
	redirectIfNotSame("../pcmi/pcmi-red.php?service=7&client_id=$code&date=$date", $currentFile);
} else {

	if (!empty($code)) {
		switch ($service) {
			case 1:
			case 3:
			case 9:
			case 11:
			case 13:
			case 15:
			case 18:
			case 19:
				redirectIfNotSame("../opd/opd-adult.php?service=$service&client_id=$code&date=$date", $currentFile);
				break;
			case 10:
				redirectIfNotSame("../ncds/ncds.php?service=10&client_id=$code&date=$date", $currentFile);
				break;
			default:
				redirectIfNotSame("../consultation/consultation.php?service=$service&client_id=$code&date=$date", $currentFile);
		}
	} else {
		switch ($service) {
			case 1:
			case 3:
			case 9:
			case 11:
			case 13:
			case 15:
			case 18:
			case 19:
				redirectIfNotSame("../opd/opd-adult.php?service=$service", $currentFile);
				break;
			case 10:
				redirectIfNotSame("../ncds/ncds.php?service=10", $currentFile);
				break;
			default:
				redirectIfNotSame("../consultation/consultation.php?service=$service", $currentFile);
		}
	}
}

$service_name = htmlspecialchars($client['service']);
include __DIR__ . '/php/fun-opd.php';

/* Which queue(s) this patient was actually in on the date on screen.
   getClientInfo() reads one of the patient's clientts rows with no date and
   no order, so its service_id can belong to a different day: on 14 Aug 2026
   client 8738 was queued in Surgery, and the old page opened as OPD Adults
   with no warning. Read-only, host table; nothing here writes. */
$hz_queued = [];
$hz_svc_url_name = '';
try {
	$hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
	$hz_sn->execute([$service]);
	$hz_svc_url_name = (string) $hz_sn->fetchColumn();
} catch (Throwable $e) { /* the sidebar title falls back to 'OPD' */ }
if (!empty($code)) {
	try {
		$hz_qs = $dbh->prepare("SELECT c.service_id, s.service
		                        FROM clientts c LEFT JOIN services s ON s.id = c.service_id
		                        WHERE c.client_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)
		                        ORDER BY c.`time` ASC");
		$hz_qs->execute([(int) $code, $date]);
		while ($hz_r = $hz_qs->fetch(PDO::FETCH_ASSOC)) $hz_queued[(int) $hz_r['service_id']] = (string) $hz_r['service'];
	} catch (Throwable $e) { /* the pill falls back to the host's own label */ }
}
$hz_in_queue = isset($hz_queued[$service]);

/* Which triage limits apply, from the date of birth as of the visit date --
   the same rule the worklist uses (api/hz_clinical.php). */
$hz_years = hz_age_years($client['age'] ?? '', $date);
$hz_rules_label = $hz_years === null ? 'Age unknown: HR, RR, BP not graded'
                : ($hz_years >= HZ_IITT_ADULT_MIN_YEARS ? 'Adult limits, 12 and over'
                : ($hz_years >= HZ_IITT_CHILD_MIN_YEARS ? 'Child limits, 5 to 11' : ($hz_nutrition_page ? 'Under 5: WHO growth standards' : 'Under 5: belongs in PCIME')));

$hz_shell = '../care/';   // the shared shell (worklist, care modal, styles, APIs) lives in care/
$hz_adult = true;
/* Dentistry (PLANS/08-dental, 14 Oct 2026): same page, care-modal profile 'dental' -- the adult profile
   plus the dental delta (markup sections/dental.php, behaviour ../care/js/dental-modal.js). */
$hz_dental = hz_is_dental_service($service);
$hz_dn_catalogue = null;
if ($hz_dental) {
	$hz_dn_catalogue = json_decode((string) @file_get_contents(__DIR__ . '/../care/config/dn-catalogue.json'), true);
	if (!is_array($hz_dn_catalogue)) $hz_dental = false;   // no catalogue: fall back to the adult profile rather than half a dental one
}
$hz_module = 'OPD Module';
$hz_wl = ['title' => ($hz_svc_url_name !== '' ? preg_replace('/\bOpd\b/', 'OPD', ucwords(strtolower($hz_svc_url_name))) : 'OPD') . ' worklist'];
$date_opd = $date;

/* One screening group = one radio set. Ids, names and the onclick handler
   names are exactly the previous page's; only the markup around them is new.
   $opts: [id, label, finding-for-overview, has-detail-box?] */
function hz_scr_group($title, $sub, $name, $fn, $opts, $detailId = null, $detailPlaceholder = '')
{
	global $date_opd, $code, $service;
	$args = "'" . $date_opd . "', '" . $code . "', '" . $service . "'";
	echo '<details open class="hz-scr"><summary class="fw-bold">' . htmlspecialchars($title) .
	     ($sub ? ' <small>' . htmlspecialchars($sub) . '</small>' : '') . '</summary><div class="row"><div class="col-12">';
	foreach ($opts as $o) {
		$id = (int) $o[0];
		$withDetail = !empty($o[3]) && $detailId;
		$call = $withDetail ? "$fn($id, $args, \$('#$detailId').val())" : "$fn($id, $args)";
		echo '<div class="form-check">';
		echo '<input class="form-check-input" type="radio" name="' . $name . '" id="pcm' . $id . '" data-hz="' . htmlspecialchars($o[2]) . '" onclick="' . htmlspecialchars($call) . '">';
		echo '<label class="form-check-label" for="pcm' . $id . '">' . htmlspecialchars($o[1]) . '</label>';
		if ($withDetail) {
			/* typing a detail ticks the matching option and saves it with the comment */
			echo ' <input type="text" class="form-control form-control-sm hz-scr-detail" id="' . $detailId . '" placeholder="' . htmlspecialchars($detailPlaceholder) . '"' .
			     ' onblur="if (this.value.trim() !== \'\') { $(\'#pcm' . $id . '\').prop(\'checked\', true); ' . $fn . '(' . $id . ', ' . $args . ', this.value); }">';
		}
		echo '</div>';
	}
	echo '</div></div></details>';
}
?>

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<!-- one Bootstrap bundle, not two: the old page loaded 5.3.3 here and 5.3.0 at the foot,
	     so every data-API handler was bound twice -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
	<link rel="stylesheet" href="css/accordion.css">
	<link rel="stylesheet" href="../css/consultation.css">
	<link rel="stylesheet" href="../care/css/hearts.css?v=122"> <!-- v120 2026-10-11: adds the .hz-acctmodal-* My Account popup classes -->
	<?php if ($hz_dental): ?><link rel="stylesheet" href="../care/css/dental.css?v=1"><?php endif; ?>
	<?php if ($hz_nutrition_page): ?><link rel="stylesheet" href="../care/css/nut-modal.css?v=1"><?php endif; ?>
	<script src="../app/views/js/manage_consult.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
	<script src="../transfert/js/referral.js"></script>
	<title>Medisoft OPD</title>
	<script>
		const base_url = "<?= BASE_URL ?>";
	</script>
	<script>
	/* The host's secondary-diagnosis list re-renders soft-deleted rows (see
	   pcmi-redesign-status.md, host bugs); drop them client-side, as pcmi.php does. */
	if (window.jQuery) {
		jQuery.ajaxPrefilter(function (options) {
			if (!options.url || options.url.indexOf('order_seconddiagnostic.php') === -1) return;
			if ((options.type || 'GET').toUpperCase() !== 'GET') return;
			options.dataFilter = function (raw) {
				try {
					var rows = JSON.parse(raw);
					if (!Array.isArray(rows)) return raw;
					return JSON.stringify(rows.filter(function (r) { return Number(r.deleted) !== 1; }));
				} catch (e) { return raw; }
			};
		});
	}
	</script>
</head>

<body class="hz-body">
	<div class="hz-app">
		<?php require_once __DIR__ . '/../care/sections/sidebar.php'; ?>
		<div class="hz-main">
			<?php require_once __DIR__ . '/../care/sections/navbar.php'; ?>
			<div class="hz-content">

				<!-- ===== Patient header ===== -->
				<div class="hz-patient">
					<?php
					require_once __DIR__ . '/sections/patient.php';
					$date_opd = $date;

					// Transfer info (internal orientation): shared read-only banner (care/sections/transfer-banner.php)
					require __DIR__ . '/../care/sections/transfer-banner.php';
					?>
				</div>

				<!-- ===== Triage strip: zone / complaints / NC-AC / CHW ===== -->
				<div class="hz-triage">
					<div class="row">
						<?php include 'zone.php';
						if (!empty($client)) {
							include __DIR__ . '/./plaintes.php';
						} else
							echo "";
						?>
						<div class="col-md-1 py-2 pl-4">
							<span class="hz-field-label">Case</span>
							NC:
							<input type="radio" name="nac_selection" id="pcm2"
								onclick="updateNACSelection(2, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
							AC:
							<input type="radio" name="nac_selection" id="pcm3"
								onclick="updateNACSelection(3, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
							<script>
								// Function to update NAC selection via API.
								// NOTE: js/opd.js, loaded at the foot, declares a function of the same
								// name that posts to opd/pcmdata_old.php instead. It wins (later
								// declaration), so the click goes through pcmdata_old.php -- as it
								// always has on this page. Both endpoints write the same row.
								function updateNACSelection(selectedValue, date, client, service) {
									$.ajax({
										url: base_url + "../APIs/opd/updateNACSelection.php",
										type: "GET",
										data: "value=" + selectedValue +
											"&date=" + date +
											"&client=" + client +
											"&service=" + service +
											"&type=radio",
										success: function(response) {
											console.log("NAC selection updated: " + response.message);
										},
										error: function(jXHR, textStatus, errorThrown) {
											console.error("NAC selection not saved:", errorThrown);
										}
									});
								}

								// On page load, retrieve the existing NAC selection and pre-check the radio button.
								$(document).ready(function() {
									$.ajax({
										url: base_url + "../APIs/opd/updateNACSelection.php",
										type: "GET",
										data: "action=get" +
											"&date=" + "<?= $date_opd ?>" +
											"&client=" + "<?= $code ?>" +
											"&service=" + "<?= $service ?>",
										success: function(response) {
											if (response.status === 'success' && response.selected !== null) {
												$("input[name='nac_selection'][id='pcm" + response.selected + "']").prop("checked", true);
											}
										},
										error: function(jXHR, textStatus, errorThrown) {
											console.log("Error retrieving NAC selection: " + errorThrown);
										}
									});
								});
							</script>
						</div>
						<div class="col-md-2 py-2 pl-4">
							<span class="hz-field-label">Transférée par CHW</span>
							Oui
							<input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)" />
							<script>
								function updateChwTransfer(checked) {
									$.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
										value: checked ? 1 : 0,
										client: clientId,
										service: serviceId,
										date: date
									}, function(response) {
										console.log("CHW transfer updated:", response);
									});
								}

								function fetchChwTransfer() {
									$.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
										action: 'get',
										client: clientId,
										service: serviceId,
										date: date
									}, function(response) {
										if (response.status === 'success') {
											document.getElementById('chwCheckbox').checked = response.chwTransfer;
										}
									});
								}

								$(document).ready(function() {
									fetchChwTransfer();
								});
							</script>
						</div>
					</div>
				</div>

				<div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
					<!-- doctor's note -->
					<?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
				</div>
				<?php require_once __DIR__ . '/../app/rhie/history_popup.php'; ?>

				<!-- Internal Orientation: shared dialog (care/sections/orientation-modal.php) -->
				<?php require __DIR__ . '/../care/sections/orientation-modal.php'; ?>

				<?php if (empty($code)): ?>
				<!-- No patient in the URL: say so and point at the queue, instead of a blank pill -->
				<div class="hz-patient-alert"><strong>No patient selected.</strong>
					Open a patient from the <a href="../care/worklist.php?service=<?= (int) $service ?>"><?= htmlspecialchars($hz_wl['title']) ?></a>.</div>
				<?php endif; ?>
				<!-- ===== Action bar ===== -->
				<div class="hz-actions">
					<span class="hz-service">
						<span class="hz-avatar hz-avatar-sm"><?= isset($hz_ini) ? htmlspecialchars($hz_ini) : '' ?></span>
						<span class="hz-service-name"><?= isset($hz_name) ? $hz_name : '' ?></span>
						<span class="hz-service-sep">&middot;</span>
						<i class="fas fa-user"></i>
						<?php
						/* The pill names the service in the URL, and warns from THIS date's
						   queue rows rather than from getClientInfo()'s undated row. */
						$hz_pill = $hz_svc_url_name !== '' ? htmlspecialchars($hz_svc_url_name) : $service_name;
						if (empty($code) || $hz_in_queue || (!$hz_queued && $client['service_id'] == $_GET['service'])) {
							echo $hz_pill;
						} elseif ($hz_queued) {
							$hz_other = implode(', ', array_map('htmlspecialchars', $hz_queued));
							echo '<small title="This patient\'s queue on ' . htmlspecialchars($date) . ' is ' . $hz_other . ', not ' . $hz_pill . '">Queued in ' . $hz_other . '</small> ' . $hz_pill;
						} else {
							echo '<small title="No queue row for this patient on ' . htmlspecialchars($date) . '">Not in a queue on this date</small> ' . $hz_pill;
						}
						?>
						<span class="hz-since"><i class="far fa-clock"></i> <?php was_here(); ?></span>
					</span>
					<button id="digitalVitalBtn" type="button" class="hz-btn hz-btn-warning" data-bs-toggle="modal"
						data-bs-target="#digitalVitalModal" style="display:none;"><i class="fas fa-heartbeat"></i> Digital Vital Sign</button>
					<button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
					<a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
						target="_blank" class="hz-btn"><i class="fas fa-print"></i> Fiche MUSA</a>
					<a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank" class="hz-btn"><i class="far fa-id-card"></i> Fiche du Patient</a>
					<button type="button" class="hz-btn" data-bs-toggle="modal" data-bs-target="#drsNoteModal"><i class="far fa-sticky-note"></i> Dr's Note</button>
					<button type="button" class="hz-btn hz-btn-warning" onclick="openInternalOrientation()"><i class="fas fa-random"></i> Internal Orientation</button>
					<a href="../new.php?client_id=<?= $code ?>" target="_blank" class="hz-btn"><i class="fas fa-history"></i> Historique</a>

					<form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
						<input type="hidden" name="client_id" value="<?= $code ?>">
						<input type="hidden" name="date" value="<?= $date ?>">
						<input type="hidden" name="service" value="<?= $service ?>">

						<button type="submit" name="completed" class="btn btn-warning position-relative m-2"
							id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>">
							Complete
						</button>
					</form>

					<script>
						document.addEventListener("DOMContentLoaded", function() {
							const btnId = "completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>";
							const button = document.getElementById(btnId);
							const urlParams = new URLSearchParams(window.location.search);

							// If already marked as completed in localStorage
							if (localStorage.getItem(btnId) === "completed") {
								markButtonCompleted(button);
							}

							// If redirected with ?completed=1, mark it now
							if (urlParams.get("completed") === "0") {
								markButtonCompleted(button);
								localStorage.setItem(btnId, "completed");
							}
						});

						function markButtonCompleted(button) {
							if (!button) return;
							button.classList.remove("btn-warning");
							button.classList.add("btn-success");
							button.textContent = "Completed";
						}

						function turnGreen(form) {
							// Do nothing visually here - only change after successful PHP redirect
						}

					</script>
					<script>window.HZ_XFER = { code: '<?= $code ?>', service: '<?= $service ?>', date: '<?= $date ?>' };</script>
					<script src="../care/js/host-orientation.js?v=1"></script>
				</div>

				<!-- ===== Stepper (was: vertical pills). The care modal turns these into
				     the Screening step; the ids are the previous page's. ===== -->
				<div class="hz-stepper-wrap">
					<div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="horizontal">
						<button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
							data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
							aria-selected="true"><span class="hz-step">1</span> Consultation (drugs,acts,diag,..)</button>
						<button class="nav-link mb-1" id="v-GroupName0Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName0Div" type="button" role="tab" aria-controls="v-GroupName0Div"
							aria-selected="false"><span class="hz-step">2</span> History of fever within 48 hours</button>
						<!-- Outcome result: 2026-10-11 (ported from medisoftn, 2026-09-23). The A/H/R/C/D outcome
						     block (care/sections/outcome-opd.php, saved by care/js/host-outcome.js) is shown here as the
						     second screening step instead of as its own top-level care step. See the matching pane below and the
						     imciSections entry, which turns this into an entry in the care modal's "Screening" list. -->
						<button class="nav-link mb-1" id="v-GroupNameOutcomeDiv-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupNameOutcomeDiv" type="button" role="tab" aria-controls="v-GroupNameOutcomeDiv"
							aria-selected="false"><span class="hz-step">3</span> Outcome result</button>
						<button class="nav-link mb-1" id="v-GroupName1Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName1Div" type="button" role="tab" aria-controls="v-GroupName1Div"
							aria-selected="false"><span class="hz-step">4</span> Dépistage TB, TB Screening</button>
						<button class="nav-link mb-1" id="v-GroupName2Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName2Div" type="button" role="tab" aria-controls="v-GroupName2Div"
							aria-selected="false"><span class="hz-step">5</span> Dépistage VIH /HIV Screening</button>
						<button class="nav-link mb-1" id="v-GroupName3Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName3Div" type="button" role="tab" aria-controls="v-GroupName3Div"
							aria-selected="false"><span class="hz-step">6</span> Dépistage OEIL /EYE Screening</button>
						<button class="nav-link mb-1" id="v-GroupName4Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName4Div" type="button" role="tab" aria-controls="v-GroupName4Div"
							aria-selected="false"><span class="hz-step">7</span> Dépistage IST, Nutrition</button>
						<button class="nav-link mb-1" id="v-GroupName5Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName5Div" type="button" role="tab" aria-controls="v-GroupName5Div"
							aria-selected="false"><span class="hz-step">8</span> Depistage NCDs/Screening NCDs</button>
						<button class="nav-link mb-1" id="v-GroupName6Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName6Div" type="button" role="tab" aria-controls="v-GroupName6Div"
							aria-selected="false"><span class="hz-step">9</span> Statut d'enregistrement, Etat Gravidique, Ex Parasitologique</button>
					</div>
				</div>
				<script>
					const opdData = {
						date: "<?= $date_opd ?>",
						client: "<?= $code ?>",
						service: "<?= $service ?>"
					};
				</script>

				<div class="tab-content" id="v-pills-tabContent">
					<div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
						<div class="hz-launch">
							<div>
								<div class="hz-launch-title">Consultation &amp; orders</div>
								<div class="hz-launch-sub">Vitals, complaints, screening, consultation act, exams, diagnosis, medication, consumables, acts, hospitalisation, referral, outcome: step by step.</div>
							</div>
							<button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
						</div>
						<div id="hzCareSource">
							<?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
						</div>
					</div>

					<!-- Fever history: required on the paper register. Handlers live in js/opd.js
					     (updateFeverHistorySelection + the fetch of the saved answer). -->
					<div class="tab-pane fade" id="v-GroupName0Div" role="tabpanel" aria-labelledby="v-GroupName0Div-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('History of fever within 48 hours', 'required', 'fever_history', 'updateFeverHistorySelection', [
								[35, 'O = Oui', 'Fever in the last 48 h: yes'],
								[36, 'N = Non', 'Fever in the last 48 h: no'],
							]); ?>
						</div></div></section>
					</div>

					<!-- Outcome result: 2026-10-11 (ported from medisoftn). The block itself is the shared
					     care/sections/outcome-opd.php (same radios pcm21-25 / outcome_selection, same host-outcome.js
					     save and restore) - only wrapped in the same section/row/col shell the other screening
					     tabs use, and moved here from its old standalone spot below the tab-content. -->
					<div class="tab-pane fade" id="v-GroupNameOutcomeDiv" role="tabpanel" aria-labelledby="v-GroupNameOutcomeDiv-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php require __DIR__ . '/../care/sections/outcome-opd.php'; ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade" id="v-GroupName1Div" role="tabpanel" aria-labelledby="v-GroupName1Div-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Dépistage TB, TB Screening', '', 'tb_selection', 'updateTBSelection', [
								[26, 'Y = Presumptive TB', 'TB: presumptive'],
								[27, 'N = Not presumptive', 'TB: not presumptive'],
							]); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel" aria-labelledby="v-GroupName2Div-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Dépistage VIH / HIV Screening', '', 'hiv_selection', 'updateHIVSelection', [
								[28, 'Positif', 'HIV: positive'],
								[29, 'Négatif', 'HIV: negative'],
								[30, 'Pas fait', 'HIV: not done'],
							]); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel" aria-labelledby="v-GroupName3Div-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Dépistage OEIL / EYE Screening', '', 'eye_selection', 'updateEyeSelection', [
								[42, 'YES', 'Eye screening: yes'],
								[43, 'NO', 'Eye screening: no'],
								[44, 'Pas fait', 'Eye screening: not done'],
							]); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade" id="v-GroupName4Div" role="tabpanel" aria-labelledby="v-GroupName4Div-tab">
						<section class="questions"><div class="row">
							<div class="col-md-4">
							<?php hz_scr_group('Dépistage IST', 'IST screening', 'ist_selection', 'updateISTSelection', [
								[13, 'Positif (préciser IST)', 'IST: positive', true],
								[14, 'Négatif', 'IST: negative'],
								[15, 'Pas fait', 'IST: not done'],
								[16, 'Pas applicable', 'IST: not applicable'],
							], 'ist_comment', 'Type IST details'); ?>
							</div>
							<div class="col-md-4">
							<?php hz_scr_group('Dépistage Nutrition', '', 'nutrition_selection', 'updateNutritionSelection', [
								[17, 'Positif', 'Nutrition: positive'],
								[18, 'Négatif', 'Nutrition: negative'],
								[19, 'Pas fait', 'Nutrition: not done'],
								[20, 'Pas applicable', 'Nutrition: not applicable'],
							]); ?>
							</div>
						</div></section>
					</div>

					<div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel" aria-labelledby="v-GroupName5Div-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Depistage NCDs / Screening NCDs', '', 'ncd_selection', 'updateNCDsSelection', [
								[31, 'Positif (préciser NCD)', 'NCD: positive', true],
								[32, 'Négatif', 'NCD: negative'],
								[33, 'Pas fait', 'NCD: not done'],
								[34, 'Pas applicable', 'NCD: not applicable'],
							], 'ncd_comment', 'Type NCD details'); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade" id="v-GroupName6Div" role="tabpanel" aria-labelledby="v-GroupName6Div-tab">
						<section class="questions"><div class="row">
							<div class="col-md-4">
							<?php hz_scr_group("Statut d'enregistrement", '', 'status_selection', 'updateStatusEnregistrement', [
								[4, 'Referée', 'Registration: referred'],
								[5, 'Patient habituel', 'Registration: usual patient'],
								[6, 'Contre référe', 'Registration: counter-referred'],
							]); ?>
							</div>
							<div class="col-md-4">
							<?php hz_scr_group('Etat Gravidique', '', 'gravidique_selection', 'updateGravidiqueSelection', [
								[10, 'Enceinte', 'Pregnant'],
								[11, 'Non Enceinte', 'Not pregnant'],
								[12, 'Non applicable', 'Pregnancy: not applicable'],
							]); ?>
							</div>
							<div class="col-md-4">
							<?php hz_scr_group('Resultat Ex Parasitologique (TDR ou GE)', '', 'ex_parasitologique', 'updateExParasitologiqueSelection', [
								[46, 'Positif (with details)', 'Parasitology: positive', true],
								[47, 'Negatif', 'Parasitology: negative'],
								[48, 'Non applicable', 'Parasitology: not applicable'],
							], 'ex_paras_comment', 'Type details'); ?>
							</div>
						</div></section>
					</div>
				</div>

				<script>
				/* The screening groups' save-and-reload code, unchanged in what it sends
				   and reads (APIs/opd/*.php, GET, same parameters). Two things differ from
				   the old inline copies: errors go to the console instead of a native
				   alert(), and the Ex parasitologique detail box is restored on reload --
				   the old code looked for #pcm38 and `selected == 38`, ids that do not
				   exist, so a saved detail was never shown again. */
				(function () {
					var Q = { date: "<?= $date_opd ?>", client: "<?= $code ?>", service: "<?= $service ?>" };
					function saver(file, what) {
						return function (selectedValue, date, client, service, comment) {
							var data = { value: selectedValue, date: date, client: client, service: service, type: "radio" };
							if (comment !== undefined) data.comment = comment;
							$.ajax({
								url: base_url + "../APIs/opd/" + file, type: "GET", data: data,
								success: function (response) { console.log(what + " updated: " + (response && response.message)); },
								error: function (jXHR, textStatus, errorThrown) { console.error(what + " NOT saved: " + errorThrown); }
							});
						};
					}
					function loader(file, name, detail) {
						$.ajax({
							url: base_url + "../APIs/opd/" + file, type: "GET",
							data: { action: "get", date: Q.date, client: Q.client, service: Q.service },
							success: function (response) {
								if (typeof response === "string") { try { response = JSON.parse(response); } catch (e) { return; } }
								if (response.status === 'success' && response.selected !== null) {
									$("input[name='" + name + "'][id='pcm" + response.selected + "']").prop("checked", true);
									if (detail && response.selected == detail[0] && response.comment) $("#" + detail[1]).val(response.comment);
								}
							},
							error: function (jXHR, textStatus, errorThrown) { console.log("Error retrieving " + name + ": " + errorThrown); }
						});
					}
					window.updateTBSelection        = saver("updateTBSelection.php", "TB screening");
					window.updateHIVSelection       = saver("updateHIVSelection.php", "HIV selection");
					window.updateEyeSelection       = saver("updateEyeSelection.php", "Eye screening");
					window.updateISTSelection       = saver("updateISTSelection.php", "IST screening");
					window.updateNutritionSelection = saver("updateNutritionSelection.php", "Nutrition screening");
					window.updateNCDsSelection      = saver("updateNCDsSelection.php", "NCDs selection");
					window.updateStatusEnregistrement = saver("updateStatusEnregistrement.php", "Registration status");
					window.updateGravidiqueSelection  = saver("updateGravidiqueSelection.php", "Gravidique selection");
					window.updateExParasitologiqueSelection = saver("updateExParasitologiqueSelection.php", "Ex Parasitologique selection");
					$(document).ready(function () {
						loader("updateTBSelection.php", "tb_selection");
						loader("updateHIVSelection.php", "hiv_selection");
						loader("updateEyeSelection.php", "eye_selection");
						loader("updateISTSelection.php", "ist_selection", [13, "ist_comment"]);
						loader("updateNutritionSelection.php", "nutrition_selection");
						loader("updateNCDsSelection.php", "ncd_selection", [31, "ncd_comment"]);
						loader("updateStatusEnregistrement.php", "status_selection");
						loader("updateGravidiqueSelection.php", "gravidique_selection");
						loader("updateExParasitologiqueSelection.php", "ex_parasitologique", [46, "ex_paras_comment"]);
					});
				})();
				</script>

				<!-- ===== Outcome (A/H/R/C/D): care/sections/outcome-opd.php + care/js/host-outcome.js; required. =====
				     2026-10-11: moved into the Screening stepper as the "Outcome result" tab (v-GroupNameOutcomeDiv, above). -->

				<!-- ===== Orders / invoice ===== -->
				<div class="hz-invoice">
					<div class="border border-danger mt-5 shadow rounded">
						<?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
					</div>
				</div>

				<!-- Digital vitals from a connected device (zakhealth), only when something is pending -->
				<div class="modal fade" id="digitalVitalModal" tabindex="-1">
					<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Digital Vital Signs</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
							</div>
							<div class="modal-body p-0" style="height:75vh;">
								<iframe id="digitalVitalFrame" src="" style="width:100%; height:100%; border:0;"></iframe>
							</div>
						</div>
					</div>
				</div>
				<script>
					const urlParams = new URLSearchParams(window.location.search);
					const clientId = urlParams.get('client_id');
					const date = urlParams.get('date');
					const serviceId = urlParams.get('service');

					(function () {
						const btn = document.getElementById('digitalVitalBtn');
						const iframe = document.getElementById('digitalVitalFrame');
						if (clientId && date) {
							fetch(base_url + `../app/api/zakhealth/check_pending_vitals.php?client_id=${clientId}&date=${date}`)
								.then(res => res.json())
								.then(res => {
									if (res.has_pending) {
										btn.style.display = 'inline-flex';
										btn.classList.add('blink-warning');
										iframe.src = base_url + `../vitals/zakhealth.php?patient_id=${clientId}&date=${date}`;
									}
								})
								.catch(function () { /* no device data: the button simply stays hidden */ });
						}
					})();
				</script>

				<?php if ($hz_dental) require __DIR__ . '/sections/dental.php'; ?>

				<!-- ===== Care modal ===== -->
				<div class="hz-care" id="hzCare" hidden>
					<div class="hz-care-dialog" role="dialog" aria-modal="true" aria-labelledby="hzCareTitle">
						<div class="hz-care-head" id="hzCareHead">
							<button type="button" class="hz-care-close" onclick="hzCloseCare()" aria-label="Close">&times;</button>
						</div>
						<div class="hz-care-stepper" id="hzCareStepper"></div>
						<div class="hz-care-body" id="hzCareBody"></div>
						<div class="hz-care-foot">
							<span class="hz-care-foot-note">Every OK saves immediately. Closing this window loses nothing.</span>
							<button type="button" class="hz-btn" onclick="hzCloseCare()">Cancel</button>
							<button type="button" class="hz-btn hz-btn-primary" onclick="hzCloseEncounter(this)"><i class="fas fa-check"></i> Close encounter</button>
						</div>
					</div>
				</div>
				<?php
				$hz_care = [
					'profile'     => $hz_nutrition_page ? 'nutrition' : ($hz_dental ? 'dental' : 'adult'),
					'clientId'    => (int) $code,
					'service'     => (int) $service,
					'serviceName' => $hz_svc_url_name !== '' ? $hz_svc_url_name : $service_name,
					'date'        => $date,
					'insurance'   => $insu ?? '',
					'ageYears'    => $hz_years,                                   // as of the visit date, parsed like the worklist
					'ageMonths'   => isset($years, $mons) ? (int) $years * 12 + (int) $mons : null,
					'ageDays'     => isset($diff) ? (int) $diff->days : null,
					'patientName' => $hz_name ?? '',
					'band'        => '',                                          // no IMCI band pill on the adult page
					// rulesLabel is left unset: sections/patient.php already prints the same badge in the header
					'autoOpen'    => !empty($code),
					'imciFirst'   => 'v-GroupName0Div',
					'assessTitle' => 'Screening',
					'api'         => '../care/api/',
					'worklist'    => '../care/worklist.php',
					'imciSections' => [
						'v-GroupName0Div-tab' => ['Fever in the last 48 h', 'Required'],
						'v-GroupNameOutcomeDiv-tab' => ['Outcome result', 'Required'],
						'v-GroupName1Div-tab' => ['TB', 'Dépistage TB'],
						'v-GroupName2Div-tab' => ['HIV', 'Dépistage VIH'],
						'v-GroupName3Div-tab' => ['Eye', 'Dépistage œil'],
						'v-GroupName4Div-tab' => ['STI & nutrition', 'Dépistage IST · Nutrition'],
						'v-GroupName5Div-tab' => ['NCDs', 'Dépistage NCDs'],
						'v-GroupName6Div-tab' => ['Registration, pregnancy, parasitology', "Statut d'enregistrement · État gravidique · Ex parasitologique"],
					],
				];
				?>
				<script>window.HZ_CARE = <?= json_encode($hz_care, JSON_UNESCAPED_UNICODE) ?>;</script>
				<?php if ($hz_dental): ?>
				<script>window.HZ_DN_CATALOGUE = <?= json_encode($hz_dn_catalogue, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
				<?php endif; ?>
				<script src="../care/js/care-rules.js?v=2"></script>
				<script src="../care/js/care-profiles.js?v=3"></script>
				<?php if ($hz_dental): ?><script src="../care/js/dental-modal.js?v=1"></script><?php endif; ?>
				<?php if ($hz_nutrition_page): ?><script src="../care/js/nut-modal.js?v=2"></script><?php endif; ?>
				<script src="../care/js/care-modal.js?v=39"></script>
				<script src="../care/js/host-outcome.js?v=1"></script>
			</div><!-- /.hz-content -->
		</div><!-- /.hz-main -->
	</div><!-- /.hz-app -->
	<!-- js/opd.js re-declares updateTBSelection() and updateNACSelection() to post through
	     opd/pcmdata_old.php; it also owns the fever-history and outcome handlers. Loaded last,
	     as before, so the behaviour is the one the page has always had. -->
	<script src="js/opd.js?v=3"></script>
	<script src="js/consultation.js"></script>
	<script src="../app/views/js/manage_orders.js"></script>
</body>

</html>
=======
<!DOCTYPE html>
<html lang="en">
<?php
/**
 * OPD Adults consultation page, on the HEARTS360 shell (11 Sep 2026).
 *
 * UI only. Every id, name, endpoint and handler the previous page used is
 * kept; the care modal (../care/js/care-modal.js, profile 'adult') moves the
 * existing nodes into its steps at load. Host files are not touched.
 * What changed on the page itself is listed in the project document
 * opd-adult-page-analysis.md, section 7.
 */
session_start();

if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
	exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: ../logout.php");
	}
}
$_SESSION['timeout'] = time();
/////////////////////
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
error_reporting(1 | 0);
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');
require_once __DIR__ . '/../care/api/hz_clinical.php';   // age parsing + which triage limits apply
$client = getClientInfo($code);

// Guard: prevent infinite self-redirects
$currentFile = basename($_SERVER['PHP_SELF']);

function redirectIfNotSame($target, $currentFile)
{
	$targetFile = basename(parse_url($target, PHP_URL_PATH));
	if ($currentFile !== $targetFile) {
		header("Location: $target");
		exit;
	}
}

if ($client['age_group'] == 'White') {
	redirectIfNotSame("../pcmi/pcmi.php?service=7&client_id=$code&date=$date", $currentFile);
} elseif ($client['age_group'] == 'Yellow') {
	redirectIfNotSame("../pcmi/pcmi-yellow.php?service=7&client_id=$code&date=$date", $currentFile);
} elseif ($client['age_group'] == 'Red') {
	redirectIfNotSame("../pcmi/pcmi-red.php?service=7&client_id=$code&date=$date", $currentFile);
} else {

	if (!empty($code)) {
		switch ($service) {
			case 1:
			case 3:
			case 9:
			case 11:
			case 13:
			case 15:
			case 18:
				redirectIfNotSame("../opd/opd-adult.php?service=$service&client_id=$code&date=$date", $currentFile);
				break;
			case 10:
				redirectIfNotSame("../ncds/ncds.php?service=10&client_id=$code&date=$date", $currentFile);
				break;
			default:
				redirectIfNotSame("../consultation/consultation.php?service=$service&client_id=$code&date=$date", $currentFile);
		}
	} else {
		switch ($service) {
			case 1:
			case 3:
			case 9:
			case 11:
			case 13:
			case 15:
			case 18:
				redirectIfNotSame("../opd/opd-adult.php?service=$service", $currentFile);
				break;
			case 10:
				redirectIfNotSame("../ncds/ncds.php?service=10", $currentFile);
				break;
			default:
				redirectIfNotSame("../consultation/consultation.php?service=$service", $currentFile);
		}
	}
}

$service_name = htmlspecialchars($client['service']);
include __DIR__ . '/php/fun-opd.php';

/* Which queue(s) this patient was actually in on the date on screen.
   getClientInfo() reads one of the patient's clientts rows with no date and
   no order, so its service_id can belong to a different day: on 14 Aug 2026
   client 8738 was queued in Surgery, and the old page opened as OPD Adults
   with no warning. Read-only, host table; nothing here writes. */
$hz_queued = [];
$hz_svc_url_name = '';
try {
	$hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
	$hz_sn->execute([$service]);
	$hz_svc_url_name = (string) $hz_sn->fetchColumn();
	$hz_svc_label = hz_service_label($service, $hz_svc_url_name);
} catch (Throwable $e) { /* the sidebar title falls back to 'OPD' */ }
if (!isset($hz_svc_label)) $hz_svc_label = $hz_svc_url_name;
if (!empty($code)) {
	try {
		$hz_qs = $dbh->prepare("SELECT c.service_id, s.service
		                        FROM clientts c LEFT JOIN services s ON s.id = c.service_id
		                        WHERE c.client_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)
		                        ORDER BY c.`time` ASC");
		$hz_qs->execute([(int) $code, $date]);
		while ($hz_r = $hz_qs->fetch(PDO::FETCH_ASSOC)) $hz_queued[(int) $hz_r['service_id']] = (string) $hz_r['service'];
	} catch (Throwable $e) { /* the pill falls back to the host's own label */ }
}
$hz_in_queue = isset($hz_queued[$service]);

/* Which triage limits apply, from the date of birth as of the visit date --
   the same rule the worklist uses (api/hz_clinical.php). */
$hz_years = hz_age_years($client['age'] ?? '', $date);
$hz_rules_label = $hz_years === null ? 'Age unknown: HR, RR, BP not graded'
                : ($hz_years >= HZ_IITT_ADULT_MIN_YEARS ? 'Adult limits, 12 and over'
                : ($hz_years >= HZ_IITT_CHILD_MIN_YEARS ? 'Child limits, 5 to 11' : 'Under 5: belongs in PCIME'));

$hz_shell = '../care/';   // the shared shell (worklist, care modal, styles, APIs) lives in care/
$hz_adult = true;
/* Dentistry (PLANS/08-dental, 14 Oct 2026): same page, care-modal profile 'dental' -- the adult profile
   plus the dental delta (markup sections/dental.php, behaviour ../care/js/dental-modal.js). */
$hz_dental = hz_is_dental_service($service);
$hz_dn_catalogue = null;
if ($hz_dental) {
	$hz_dn_catalogue = json_decode((string) @file_get_contents(__DIR__ . '/../care/config/dn-catalogue.json'), true);
	if (!is_array($hz_dn_catalogue)) $hz_dental = false;   // no catalogue: fall back to the adult profile rather than half a dental one
}
/* Mental Health (service 11): same page, profile 'mental'. Tab 4 is labelled Mental Health Records. */
$hz_mental = hz_is_mental_service($service);
$hz_mh_catalogue = null;
if ($hz_mental) {
	$hz_mh_catalogue = json_decode((string) @file_get_contents(__DIR__ . '/../care/config/mh-catalogue.json'), true);
	if (!is_array($hz_mh_catalogue)) $hz_mental = false;
}
/* Primary eye care (service 3): same page, profile 'eye'. The host service name stays OPHTALMOLOGY. */
$hz_eye = hz_is_eye_service($service);
$hz_eye_catalogue = null;
if ($hz_eye) {
	$hz_eye_catalogue = json_decode((string) @file_get_contents(__DIR__ . '/../care/config/eye-catalogue.json'), true);
	if (!is_array($hz_eye_catalogue)) $hz_eye = false;
}
/* Inpatient has no services.id. The Screening label becomes Inpatient only when this
   consultation was opened from a stay that belongs to the patient on the page. */
$hz_ipd = false;
$hz_ipd_row = null;
$hz_ipd_id = isset($_GET['ipd']) ? (int) $_GET['ipd'] : 0;
if ($hz_ipd_id > 0 && !empty($code)) {
	try {
		require_once __DIR__ . '/../app/models/ipd/AdmissionModel.php';
		$hz_try = (new AdmissionModel($dbh))->find($hz_ipd_id);
		if ($hz_try && (int) $hz_try['patient_id'] === (int) $code) {
			$hz_ipd = true;
			$hz_ipd_row = $hz_try;
		}
	} catch (Throwable $e) {
		$hz_ipd = false;
	}
}
$hz_ipd_catalogue = $hz_ipd ? json_decode((string) @file_get_contents(__DIR__ . '/../care/config/ipd-catalogue.json'), true) : null;
if ($hz_ipd && !is_array($hz_ipd_catalogue)) $hz_ipd = false;
$hz_eye_ui = $hz_eye && !$hz_ipd;
$hz_module = 'OPD Module';
$hz_wl = ['title' => ($hz_svc_label !== '' ? preg_replace('/\bOpd\b/', 'OPD', ucwords(strtolower($hz_svc_label))) : 'OPD') . ' worklist'];
$date_opd = $date;

/* One screening group = one radio set. Ids, names and the onclick handler
   names are exactly the previous page's; only the markup around them is new.
   $opts: [id, label, finding-for-overview, has-detail-box?] */
function hz_scr_group($title, $sub, $name, $fn, $opts, $detailId = null, $detailPlaceholder = '')
{
	global $date_opd, $code, $service;
	$args = "'" . $date_opd . "', '" . $code . "', '" . $service . "'";
	echo '<details open class="hz-scr"><summary class="fw-bold">' . htmlspecialchars($title) .
	     ($sub ? ' <small>' . htmlspecialchars($sub) . '</small>' : '') . '</summary><div class="row"><div class="col-12">';
	foreach ($opts as $o) {
		$id = (int) $o[0];
		$withDetail = !empty($o[3]) && $detailId;
		$call = $withDetail ? "$fn($id, $args, \$('#$detailId').val())" : "$fn($id, $args)";
		echo '<div class="form-check">';
		echo '<input class="form-check-input" type="radio" name="' . $name . '" id="pcm' . $id . '" data-hz="' . htmlspecialchars($o[2]) . '" onclick="' . htmlspecialchars($call) . '">';
		echo '<label class="form-check-label" for="pcm' . $id . '">' . htmlspecialchars($o[1]) . '</label>';
		if ($withDetail) {
			/* typing a detail ticks the matching option and saves it with the comment */
			echo ' <input type="text" class="form-control form-control-sm hz-scr-detail" id="' . $detailId . '" placeholder="' . htmlspecialchars($detailPlaceholder) . '"' .
			     ' onblur="if (this.value.trim() !== \'\') { $(\'#pcm' . $id . '\').prop(\'checked\', true); ' . $fn . '(' . $id . ', ' . $args . ', this.value); }">';
		}
		echo '</div>';
	}
	echo '</div></div></details>';
}
?>

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<!-- one Bootstrap bundle, not two: the old page loaded 5.3.3 here and 5.3.0 at the foot,
	     so every data-API handler was bound twice -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
	<link rel="stylesheet" href="css/accordion.css">
	<link rel="stylesheet" href="../css/consultation.css">
	<link rel="stylesheet" href="../care/css/hearts.css?v=123"> <!-- v123: retired screening groups stay out of the care modal -->
	<!-- Care modal backdrop is solid on this page: the consultation page behind the popup is not shown while it is open (2026-10-27, requested).
	     Remove this block to get the translucent backdrop back. -->
	<style>.hz-care { background: var(--hz-gray-bg, #eef2f8); backdrop-filter: none; }</style>
	<?php if ($hz_dental): ?><link rel="stylesheet" href="../care/css/dental.css?v=2"><?php endif; ?>
	<?php if ($hz_mental): ?><link rel="stylesheet" href="../care/css/mental.css?v=1"><?php endif; ?>
	<?php if ($hz_eye_ui): ?><link rel="stylesheet" href="../care/css/eye.css?v=1"><?php endif; ?>
	<?php if ($hz_ipd): ?><link rel="stylesheet" href="../care/css/ipd.css?v=2"><?php endif; ?>
	<script src="../app/views/js/manage_consult.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
	<script src="../transfert/js/referral.js"></script>
	<title>Medisoft OPD</title>
	<script>
		const base_url = "<?= BASE_URL ?>";
	</script>
	<script>
	/* The host's secondary-diagnosis list re-renders soft-deleted rows (see
	   pcmi-redesign-status.md, host bugs); drop them client-side, as pcmi.php does. */
	if (window.jQuery) {
		jQuery.ajaxPrefilter(function (options) {
			if (!options.url || options.url.indexOf('order_seconddiagnostic.php') === -1) return;
			if ((options.type || 'GET').toUpperCase() !== 'GET') return;
			options.dataFilter = function (raw) {
				try {
					var rows = JSON.parse(raw);
					if (!Array.isArray(rows)) return raw;
					return JSON.stringify(rows.filter(function (r) { return Number(r.deleted) !== 1; }));
				} catch (e) { return raw; }
			};
		});
	}
	</script>
</head>

<body class="hz-body">
	<div class="hz-app">
		<?php require_once __DIR__ . '/../care/sections/sidebar.php'; ?>
		<div class="hz-main">
			<?php require_once __DIR__ . '/../care/sections/navbar.php'; ?>
			<div class="hz-content">

				<!-- ===== Patient header ===== -->
				<div class="hz-patient">
					<?php
					require_once __DIR__ . '/sections/patient.php';
					$date_opd = $date;

					// Transfer info (internal orientation): shared read-only banner (care/sections/transfer-banner.php)
					require __DIR__ . '/../care/sections/transfer-banner.php';
					?>
				</div>

				<!-- ===== Triage strip: zone / complaints / NC-AC / CHW ===== -->
				<div class="hz-triage">
					<div class="row">
						<?php include 'zone.php';
						if (!empty($client)) {
							include __DIR__ . '/./plaintes.php';
						} else
							echo "";
						?>
						<div class="col-md-1 py-2 pl-4">
							<span class="hz-field-label">Case</span>
							NC:
							<input type="radio" name="nac_selection" id="pcm2"
								onclick="updateNACSelection(2, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
							AC:
							<input type="radio" name="nac_selection" id="pcm3"
								onclick="updateNACSelection(3, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
							<script>
								// Function to update NAC selection via API.
								// NOTE: js/opd.js, loaded at the foot, declares a function of the same
								// name that posts to opd/pcmdata_old.php instead. It wins (later
								// declaration), so the click goes through pcmdata_old.php -- as it
								// always has on this page. Both endpoints write the same row.
								function updateNACSelection(selectedValue, date, client, service) {
									$.ajax({
										url: base_url + "../APIs/opd/updateNACSelection.php",
										type: "GET",
										data: "value=" + selectedValue +
											"&date=" + date +
											"&client=" + client +
											"&service=" + service +
											"&type=radio",
										success: function(response) {
											console.log("NAC selection updated: " + response.message);
										},
										error: function(jXHR, textStatus, errorThrown) {
											console.error("NAC selection not saved:", errorThrown);
										}
									});
								}

								// On page load, retrieve the existing NAC selection and pre-check the radio button.
								$(document).ready(function() {
									$.ajax({
										url: base_url + "../APIs/opd/updateNACSelection.php",
										type: "GET",
										data: "action=get" +
											"&date=" + "<?= $date_opd ?>" +
											"&client=" + "<?= $code ?>" +
											"&service=" + "<?= $service ?>",
										success: function(response) {
											if (response.status === 'success' && response.selected !== null) {
												$("input[name='nac_selection'][id='pcm" + response.selected + "']").prop("checked", true);
											}
										},
										error: function(jXHR, textStatus, errorThrown) {
											console.log("Error retrieving NAC selection: " + errorThrown);
										}
									});
								});
							</script>
						</div>
						<div class="col-md-2 py-2 pl-4">
							<span class="hz-field-label">Transférée par CHW</span>
							Oui
							<input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)" />
							<script>
								function updateChwTransfer(checked) {
									$.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
										value: checked ? 1 : 0,
										client: clientId,
										service: serviceId,
										date: date
									}, function(response) {
										console.log("CHW transfer updated:", response);
									});
								}

								function fetchChwTransfer() {
									$.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
										action: 'get',
										client: clientId,
										service: serviceId,
										date: date
									}, function(response) {
										if (response.status === 'success') {
											document.getElementById('chwCheckbox').checked = response.chwTransfer;
										}
									});
								}

								$(document).ready(function() {
									fetchChwTransfer();
								});
							</script>
						</div>
					</div>
				</div>

				<div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
					<!-- doctor's note -->
					<?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
				</div>
				<?php require_once __DIR__ . '/../app/rhie/history_popup.php'; ?>

				<!-- Internal Orientation: shared dialog (care/sections/orientation-modal.php) -->
				<?php require __DIR__ . '/../care/sections/orientation-modal.php'; ?>

				<?php if (empty($code)): ?>
				<!-- No patient in the URL: say so and point at the queue, instead of a blank pill -->
				<div class="hz-patient-alert"><strong>No patient selected.</strong>
					Open a patient from the <a href="../care/worklist.php?service=<?= (int) $service ?>"><?= htmlspecialchars($hz_wl['title']) ?></a>.</div>
				<?php endif; ?>
				<!-- ===== Action bar ===== -->
				<div class="hz-actions">
					<span class="hz-service">
						<span class="hz-avatar hz-avatar-sm"><?= isset($hz_ini) ? htmlspecialchars($hz_ini) : '' ?></span>
						<span class="hz-service-name"><?= isset($hz_name) ? $hz_name : '' ?></span>
						<span class="hz-service-sep">&middot;</span>
						<i class="fas fa-user"></i>
						<?php
						/* The pill names the service in the URL, and warns from THIS date's
						   queue rows rather than from getClientInfo()'s undated row. */
						$hz_pill = $hz_svc_label !== '' ? htmlspecialchars($hz_svc_label) : $service_name;
						if (empty($code) || $hz_in_queue || (!$hz_queued && $client['service_id'] == $_GET['service'])) {
							echo $hz_pill;
						} elseif ($hz_queued) {
							$hz_other = implode(', ', array_map('htmlspecialchars', $hz_queued));
							echo '<small title="This patient\'s queue on ' . htmlspecialchars($date) . ' is ' . $hz_other . ', not ' . $hz_pill . '">Queued in ' . $hz_other . '</small> ' . $hz_pill;
						} else {
							echo '<small title="No queue row for this patient on ' . htmlspecialchars($date) . '">Not in a queue on this date</small> ' . $hz_pill;
						}
						?>
						<span class="hz-since"><i class="far fa-clock"></i> <?php was_here(); ?></span>
					</span>
					<button id="digitalVitalBtn" type="button" class="hz-btn hz-btn-warning" data-bs-toggle="modal"
						data-bs-target="#digitalVitalModal" style="display:none;"><i class="fas fa-heartbeat"></i> Digital Vital Sign</button>
					<button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
					<a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
						target="_blank" class="hz-btn"><i class="fas fa-print"></i> Fiche MUSA</a>
					<a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank" class="hz-btn"><i class="far fa-id-card"></i> Fiche du Patient</a>
					<button type="button" class="hz-btn" data-bs-toggle="modal" data-bs-target="#drsNoteModal"><i class="far fa-sticky-note"></i> Dr's Note</button>
					<button type="button" class="hz-btn hz-btn-warning" onclick="openInternalOrientation()"><i class="fas fa-random"></i> Internal Orientation</button>
					<a href="../new.php?client_id=<?= $code ?>" target="_blank" class="hz-btn"><i class="fas fa-history"></i> Historique</a>

					<form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
						<input type="hidden" name="client_id" value="<?= $code ?>">
						<input type="hidden" name="date" value="<?= $date ?>">
						<input type="hidden" name="service" value="<?= $service ?>">

						<button type="submit" name="completed" class="btn btn-warning position-relative m-2"
							id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>">
							Complete
						</button>
					</form>

					<script>
						document.addEventListener("DOMContentLoaded", function() {
							const btnId = "completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>";
							const button = document.getElementById(btnId);
							const urlParams = new URLSearchParams(window.location.search);

							// If already marked as completed in localStorage
							if (localStorage.getItem(btnId) === "completed") {
								markButtonCompleted(button);
							}

							// If redirected with ?completed=1, mark it now
							if (urlParams.get("completed") === "0") {
								markButtonCompleted(button);
								localStorage.setItem(btnId, "completed");
							}
						});

						function markButtonCompleted(button) {
							if (!button) return;
							button.classList.remove("btn-warning");
							button.classList.add("btn-success");
							button.textContent = "Completed";
						}

						function turnGreen(form) {
							// Do nothing visually here - only change after successful PHP redirect
						}

					</script>
					<script>window.HZ_XFER = { code: '<?= $code ?>', service: '<?= $service ?>', date: '<?= $date ?>' };</script>
					<script src="../care/js/host-orientation.js?v=1"></script>
				</div>

				<!-- ===== Stepper (was: vertical pills). The care modal turns these into
				     the Screening step; the ids are the previous page's. ===== -->
				<div class="hz-stepper-wrap">
					<div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="horizontal">
						<button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
							data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
							aria-selected="true"><span class="hz-step">1</span> Consultation (drugs,acts,diag,..)</button>
						<button class="nav-link mb-1" id="v-GroupName0Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName0Div" type="button" role="tab" aria-controls="v-GroupName0Div"
							aria-selected="false"><span class="hz-step">2</span> History of fever in the last 48 hours</button>
						<!-- Outcome result: 2026-10-11 (ported from medisoftn, 2026-09-23). The A/H/R/C/D outcome
						     block (care/sections/outcome-opd.php, saved by care/js/host-outcome.js) is shown here as the
						     second screening step instead of as its own top-level care step. See the matching pane below and the
						     imciSections entry, which turns this into an entry in the care modal's "Screening" list. -->
						<button class="nav-link mb-1" id="v-GroupNameOutcomeDiv-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupNameOutcomeDiv" type="button" role="tab" aria-controls="v-GroupNameOutcomeDiv"
							aria-selected="false"><span class="hz-step">3</span> Outcome result</button>
						<!-- The dépistage groups below stay in the page so a saved answer can still be restored.
						     They are not a screening section: hz-scr-retired keeps them out of the care modal. -->
						<button class="nav-link mb-1 hz-scr-retired" id="v-GroupName1Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName1Div" type="button" role="tab" aria-controls="v-GroupName1Div"
							aria-selected="false" hidden><span class="hz-step">4</span> Dépistage TB, TB Screening</button>
						<button class="nav-link mb-1 hz-scr-retired" id="v-GroupName2Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName2Div" type="button" role="tab" aria-controls="v-GroupName2Div"
							aria-selected="false" hidden><span class="hz-step">5</span> Dépistage VIH /HIV Screening</button>
						<button class="nav-link mb-1 hz-scr-retired" id="v-GroupName3Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName3Div" type="button" role="tab" aria-controls="v-GroupName3Div"
							aria-selected="false" hidden><span class="hz-step">6</span> Dépistage OEIL /EYE Screening</button>
						<button class="nav-link mb-1 hz-scr-retired" id="v-GroupName4Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName4Div" type="button" role="tab" aria-controls="v-GroupName4Div"
							aria-selected="false" hidden><span class="hz-step">7</span> Dépistage IST, Nutrition</button>
						<button class="nav-link mb-1 hz-scr-retired" id="v-GroupName5Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName5Div" type="button" role="tab" aria-controls="v-GroupName5Div"
							aria-selected="false" hidden><span class="hz-step">8</span> Depistage NCDs/Screening NCDs</button>
						<button class="nav-link mb-1 hz-scr-retired" id="v-GroupName6Div-tab" data-bs-toggle="pill"
							data-bs-target="#v-GroupName6Div" type="button" role="tab" aria-controls="v-GroupName6Div"
							aria-selected="false" hidden><span class="hz-step">9</span> Statut d'enregistrement, Etat Gravidique, Ex Parasitologique</button>
					</div>
				</div>
				<script>
					const opdData = {
						date: "<?= $date_opd ?>",
						client: "<?= $code ?>",
						service: "<?= $service ?>"
					};
				</script>

				<div class="tab-content" id="v-pills-tabContent">
					<div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
						<div class="hz-launch">
							<div>
								<div class="hz-launch-title">Consultation &amp; orders</div>
								<div class="hz-launch-sub">Vitals, complaints, screening, consultation act, exams, diagnosis, medication, consumables, acts, hospitalisation, referral, outcome: step by step.</div>
							</div>
							<button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
						</div>
						<div id="hzCareSource">
							<?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
						</div>
					</div>

					<!-- Fever history: required on the paper register. Handlers live in js/opd.js
					     (updateFeverHistorySelection + the fetch of the saved answer). -->
					<div class="tab-pane fade" id="v-GroupName0Div" role="tabpanel" aria-labelledby="v-GroupName0Div-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('History of fever in the last 48 hours', 'required', 'fever_history', 'updateFeverHistorySelection', [
								[35, 'O = Oui', 'Fever in the last 48 h: yes'],
								[36, 'N = Non', 'Fever in the last 48 h: no'],
							]); ?>
						</div></div></section>
					</div>

					<!-- Outcome result: 2026-10-11 (ported from medisoftn). The block itself is the shared
					     care/sections/outcome-opd.php (same radios pcm21-25 / outcome_selection, same host-outcome.js
					     save and restore) - only wrapped in the same section/row/col shell the other screening
					     tabs use, and moved here from its old standalone spot below the tab-content. -->
					<div class="tab-pane fade" id="v-GroupNameOutcomeDiv" role="tabpanel" aria-labelledby="v-GroupNameOutcomeDiv-tab">
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php require __DIR__ . '/../care/sections/outcome-opd.php'; ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade hz-scr-retired" id="v-GroupName1Div" role="tabpanel" aria-labelledby="v-GroupName1Div-tab" hidden>
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Dépistage TB, TB Screening', '', 'tb_selection', 'updateTBSelection', [
								[26, 'Y = Presumptive TB', 'TB: presumptive'],
								[27, 'N = Not presumptive', 'TB: not presumptive'],
							]); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade hz-scr-retired" id="v-GroupName2Div" role="tabpanel" aria-labelledby="v-GroupName2Div-tab" hidden>
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Dépistage VIH / HIV Screening', '', 'hiv_selection', 'updateHIVSelection', [
								[28, 'Positif', 'HIV: positive'],
								[29, 'Négatif', 'HIV: negative'],
								[30, 'Pas fait', 'HIV: not done'],
							]); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade hz-scr-retired" id="v-GroupName3Div" role="tabpanel" aria-labelledby="v-GroupName3Div-tab" hidden>
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Dépistage OEIL / EYE Screening', '', 'eye_selection', 'updateEyeSelection', [
								[42, 'YES', 'Eye screening: yes'],
								[43, 'NO', 'Eye screening: no'],
								[44, 'Pas fait', 'Eye screening: not done'],
							]); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade hz-scr-retired" id="v-GroupName4Div" role="tabpanel" aria-labelledby="v-GroupName4Div-tab" hidden>
						<section class="questions"><div class="row">
							<div class="col-md-4">
							<?php hz_scr_group('Dépistage IST', 'IST screening', 'ist_selection', 'updateISTSelection', [
								[13, 'Positif (préciser IST)', 'IST: positive', true],
								[14, 'Négatif', 'IST: negative'],
								[15, 'Pas fait', 'IST: not done'],
								[16, 'Pas applicable', 'IST: not applicable'],
							], 'ist_comment', 'Type IST details'); ?>
							</div>
							<div class="col-md-4">
							<?php hz_scr_group('Dépistage Nutrition', '', 'nutrition_selection', 'updateNutritionSelection', [
								[17, 'Positif', 'Nutrition: positive'],
								[18, 'Négatif', 'Nutrition: negative'],
								[19, 'Pas fait', 'Nutrition: not done'],
								[20, 'Pas applicable', 'Nutrition: not applicable'],
							]); ?>
							</div>
						</div></section>
					</div>

					<div class="tab-pane fade hz-scr-retired" id="v-GroupName5Div" role="tabpanel" aria-labelledby="v-GroupName5Div-tab" hidden>
						<section class="questions"><div class="row"><div class="col-md-4">
							<?php hz_scr_group('Depistage NCDs / Screening NCDs', '', 'ncd_selection', 'updateNCDsSelection', [
								[31, 'Positif (préciser NCD)', 'NCD: positive', true],
								[32, 'Négatif', 'NCD: negative'],
								[33, 'Pas fait', 'NCD: not done'],
								[34, 'Pas applicable', 'NCD: not applicable'],
							], 'ncd_comment', 'Type NCD details'); ?>
						</div></div></section>
					</div>

					<div class="tab-pane fade hz-scr-retired" id="v-GroupName6Div" role="tabpanel" aria-labelledby="v-GroupName6Div-tab" hidden>
						<section class="questions"><div class="row">
							<div class="col-md-4">
							<?php hz_scr_group("Statut d'enregistrement", '', 'status_selection', 'updateStatusEnregistrement', [
								[4, 'Referée', 'Registration: referred'],
								[5, 'Patient habituel', 'Registration: usual patient'],
								[6, 'Contre référe', 'Registration: counter-referred'],
							]); ?>
							</div>
							<div class="col-md-4">
							<?php hz_scr_group('Etat Gravidique', '', 'gravidique_selection', 'updateGravidiqueSelection', [
								[10, 'Enceinte', 'Pregnant'],
								[11, 'Non Enceinte', 'Not pregnant'],
								[12, 'Non applicable', 'Pregnancy: not applicable'],
							]); ?>
							</div>
							<div class="col-md-4">
							<?php hz_scr_group('Resultat Ex Parasitologique (TDR ou GE)', '', 'ex_parasitologique', 'updateExParasitologiqueSelection', [
								[46, 'Positif (with details)', 'Parasitology: positive', true],
								[47, 'Negatif', 'Parasitology: negative'],
								[48, 'Non applicable', 'Parasitology: not applicable'],
							], 'ex_paras_comment', 'Type details'); ?>
							</div>
						</div></section>
					</div>
				</div>

				<script>
				/* The screening groups' save-and-reload code, unchanged in what it sends
				   and reads (APIs/opd/*.php, GET, same parameters). Two things differ from
				   the old inline copies: errors go to the console instead of a native
				   alert(), and the Ex parasitologique detail box is restored on reload --
				   the old code looked for #pcm38 and `selected == 38`, ids that do not
				   exist, so a saved detail was never shown again. */
				(function () {
					var Q = { date: "<?= $date_opd ?>", client: "<?= $code ?>", service: "<?= $service ?>" };
					function saver(file, what) {
						return function (selectedValue, date, client, service, comment) {
							var data = { value: selectedValue, date: date, client: client, service: service, type: "radio" };
							if (comment !== undefined) data.comment = comment;
							$.ajax({
								url: base_url + "../APIs/opd/" + file, type: "GET", data: data,
								success: function (response) { console.log(what + " updated: " + (response && response.message)); },
								error: function (jXHR, textStatus, errorThrown) { console.error(what + " NOT saved: " + errorThrown); }
							});
						};
					}
					function loader(file, name, detail) {
						$.ajax({
							url: base_url + "../APIs/opd/" + file, type: "GET",
							data: { action: "get", date: Q.date, client: Q.client, service: Q.service },
							success: function (response) {
								if (typeof response === "string") { try { response = JSON.parse(response); } catch (e) { return; } }
								if (response.status === 'success' && response.selected !== null) {
									$("input[name='" + name + "'][id='pcm" + response.selected + "']").prop("checked", true);
									if (detail && response.selected == detail[0] && response.comment) $("#" + detail[1]).val(response.comment);
								}
							},
							error: function (jXHR, textStatus, errorThrown) { console.log("Error retrieving " + name + ": " + errorThrown); }
						});
					}
					window.updateTBSelection        = saver("updateTBSelection.php", "TB screening");
					window.updateHIVSelection       = saver("updateHIVSelection.php", "HIV selection");
					window.updateEyeSelection       = saver("updateEyeSelection.php", "Eye screening");
					window.updateISTSelection       = saver("updateISTSelection.php", "IST screening");
					window.updateNutritionSelection = saver("updateNutritionSelection.php", "Nutrition screening");
					window.updateNCDsSelection      = saver("updateNCDsSelection.php", "NCDs selection");
					window.updateStatusEnregistrement = saver("updateStatusEnregistrement.php", "Registration status");
					window.updateGravidiqueSelection  = saver("updateGravidiqueSelection.php", "Gravidique selection");
					window.updateExParasitologiqueSelection = saver("updateExParasitologiqueSelection.php", "Ex Parasitologique selection");
					$(document).ready(function () {
						loader("updateTBSelection.php", "tb_selection");
						loader("updateHIVSelection.php", "hiv_selection");
						loader("updateEyeSelection.php", "eye_selection");
						loader("updateISTSelection.php", "ist_selection", [13, "ist_comment"]);
						loader("updateNutritionSelection.php", "nutrition_selection");
						loader("updateNCDsSelection.php", "ncd_selection", [31, "ncd_comment"]);
						loader("updateStatusEnregistrement.php", "status_selection");
						loader("updateGravidiqueSelection.php", "gravidique_selection");
						loader("updateExParasitologiqueSelection.php", "ex_parasitologique", [46, "ex_paras_comment"]);
					});
				})();
				</script>

				<!-- ===== Outcome (A/H/R/C/D): care/sections/outcome-opd.php + care/js/host-outcome.js; required. =====
				     2026-10-11: moved into the Screening stepper as the "Outcome result" tab (v-GroupNameOutcomeDiv, above). -->

				<!-- ===== Orders / invoice ===== -->
				<div class="hz-invoice">
					<div class="border border-danger mt-5 shadow rounded">
						<?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
					</div>
				</div>

				<!-- Digital vitals from a connected device (zakhealth), only when something is pending -->
				<div class="modal fade" id="digitalVitalModal" tabindex="-1">
					<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Digital Vital Signs</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
							</div>
							<div class="modal-body p-0" style="height:75vh;">
								<iframe id="digitalVitalFrame" src="" style="width:100%; height:100%; border:0;"></iframe>
							</div>
						</div>
					</div>
				</div>
				<script>
					const urlParams = new URLSearchParams(window.location.search);
					const clientId = urlParams.get('client_id');
					const date = urlParams.get('date');
					const serviceId = urlParams.get('service');

					(function () {
						const btn = document.getElementById('digitalVitalBtn');
						const iframe = document.getElementById('digitalVitalFrame');
						if (clientId && date) {
							fetch(base_url + `../app/api/zakhealth/check_pending_vitals.php?client_id=${clientId}&date=${date}`)
								.then(res => res.json())
								.then(res => {
									if (res.has_pending) {
										btn.style.display = 'inline-flex';
										btn.classList.add('blink-warning');
										iframe.src = base_url + `../vitals/zakhealth.php?patient_id=${clientId}&date=${date}`;
									}
								})
								.catch(function () { /* no device data: the button simply stays hidden */ });
						}
					})();
				</script>

				<?php if ($hz_dental) require __DIR__ . '/sections/dental.php'; ?>
				<?php if ($hz_mental) require __DIR__ . '/sections/mental-health.php'; ?>
				<?php if ($hz_eye_ui) require __DIR__ . '/sections/eye.php'; ?>
				<?php if ($hz_ipd) require __DIR__ . '/../care/sections/ipd-tab.php'; ?>

				<!-- ===== Care modal ===== -->
				<div class="hz-care" id="hzCare" hidden>
					<div class="hz-care-dialog" role="dialog" aria-modal="true" aria-labelledby="hzCareTitle">
						<div class="hz-care-head" id="hzCareHead">
							<button type="button" class="hz-care-close" onclick="hzCloseCare()" aria-label="Close">&times;</button>
						</div>
						<div class="hz-care-stepper" id="hzCareStepper"></div>
						<div class="hz-care-body" id="hzCareBody"></div>
						<div class="hz-care-foot">
							<span class="hz-care-foot-note">Every OK saves immediately. Closing this window loses nothing.</span>
							<button type="button" class="hz-btn" onclick="hzCloseCare()">Cancel</button>
							<button type="button" class="hz-btn hz-btn-primary" onclick="hzCloseEncounter(this)"><i class="fas fa-check"></i> Close encounter</button>
						</div>
					</div>
				</div>
				<?php
				$hz_care = [
					'profile'     => $hz_ipd ? 'inpatient' : ($hz_eye_ui ? 'eye' : ($hz_mental ? 'mental' : ($hz_dental ? 'dental' : 'adult'))),
					'clientId'    => (int) $code,
					'service'     => (int) $service,
					'serviceName' => $hz_svc_label !== '' ? $hz_svc_label : $service_name,
					'date'        => $date,
					'insurance'   => $insu ?? '',
					'ageYears'    => $hz_years,                                   // as of the visit date, parsed like the worklist
					'ageMonths'   => isset($years, $mons) ? (int) $years * 12 + (int) $mons : null,
					'ageDays'     => isset($diff) ? (int) $diff->days : null,
					'patientName' => $hz_name ?? '',
					'band'        => '',                                          // no IMCI band pill on the adult page
					// rulesLabel is left unset: sections/patient.php already prints the same badge in the header
					'autoOpen'    => !empty($code),
					'imciFirst'   => 'v-GroupName0Div',
					'assessTitle' => $hz_ipd ? 'Inpatient' : ($hz_mental ? 'Mental Health Records' : ($hz_dental ? 'Dental Records' : 'Screening')),
					'ipdAdmission'=> $hz_ipd ? (int) $hz_ipd_row['id'] : null,
					'api'         => '../care/api/',
					'worklist'    => '../care/worklist.php',
					'imciSections' => [
						'v-GroupName0Div-tab' => ['History of fever in the last 48 hours', 'Required'],
						'v-GroupNameOutcomeDiv-tab' => ['Outcome result', 'Required'],
					],
				];
				?>
				<script>window.HZ_CARE = <?= json_encode($hz_care, JSON_UNESCAPED_UNICODE) ?>;</script>
				<?php if ($hz_dental): ?>
				<script>window.HZ_DN_CATALOGUE = <?= json_encode($hz_dn_catalogue, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
				<?php endif; ?>
				<script src="../care/js/care-rules.js?v=3"></script>
				<script src="../care/js/care-profiles.js?v=7"></script>
				<?php if ($hz_dental): ?><script src="../care/js/dental-modal.js?v=2"></script><?php endif; ?>
				<?php if ($hz_mental): ?>
				<script>window.HZ_MH_CATALOGUE = <?= json_encode($hz_mh_catalogue, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
				<script src="../care/js/mental-modal.js?v=1"></script>
				<?php endif; ?>
				<?php if ($hz_eye_ui): ?>
				<script>window.HZ_EYE_CATALOGUE = <?= json_encode($hz_eye_catalogue, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
				<script src="../care/js/eye-modal.js?v=1"></script>
				<?php endif; ?>
				<?php if ($hz_ipd): ?>
				<script>window.HZ_IPD = { admission: <?= (int) $hz_ipd_row['id'] ?>, patient: <?= (int) $code ?>, service: <?= (int) $hz_ipd_row['service_id'] ?>, catalogue: <?= json_encode($hz_ipd_catalogue, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?> };</script>
				<script src="../care/js/ipd-app.js?v=2"></script>
				<script src="../care/js/ipd-modal.js?v=1"></script>
				<?php endif; ?>
				<script src="../care/js/care-modal.js?v=41"></script>
				<script src="../care/js/host-outcome.js?v=1"></script>
			</div><!-- /.hz-content -->
		</div><!-- /.hz-main -->
	</div><!-- /.hz-app -->
	<!-- js/opd.js re-declares updateTBSelection() and updateNACSelection() to post through
	     opd/pcmdata_old.php; it also owns the fever-history and outcome handlers. Loaded last,
	     as before, so the behaviour is the one the page has always had. -->
	<script src="js/opd.js?v=3"></script>
	<script src="js/consultation.js"></script>
	<script src="../app/views/js/manage_orders.js"></script>
	<script src="../care/js/ipd-entry.js?v=1"></script>
</body>

</html>
>>>>>>> 88d3f6f6214edafbe665001aa17c728128769b82
