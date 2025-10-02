<!DOCTYPE html>
<html lang="en">
<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
session_start();
$date    = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code    = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'] ?? null;


include '../link.php';
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link2.php'; // uses your Database class

include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
if ($client['age_group'] == 'White') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Yellow') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Red') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  header("Location: ../pcmi/pcmi-red.php?service=$service&client_id=$code&date=$date");
  exit;
}

$patient_id = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service_name = htmlspecialchars($client['service']);
include 'php/fun-opd.php';
?>

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="../labour-guide/labour.css">
  <link rel="stylesheet" href="css/accordion.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="../app/views/js/manage_consult.js"></script>

  <script src="js/opd.js"></script>
  <title>Medisoft Maternity</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .mini-feedback {
      font-size: 12px;
    }

    .ts-dropdown {
      background-color: white !important;
      border: 1px solid #ccc;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
      z-index: 1050 !important;
      /* Do NOT override position */
    }

    .input_vitals {
      width: 55px;
      padding: 2px;
      border-radius: 5px;
      border: 1px solid #92f;
    }
  </style>
  <script>
    const base_url = "<?= BASE_URL ?>";
  </script>
</head>

<body>
  <!-- Hidden context for JS (used by auto-save/retrieve) -->
  <input type="hidden" id="client_id" value="<?= htmlspecialchars($code ?? '') ?>">
  <input type="hidden" id="service" value="<?= htmlspecialchars($service ?? '') ?>">
  <input type="hidden" id="record_date" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

  <div class="container-fluid">
    <div class="card-body" style="background-color: #EFEFEF;">
      <?php require_once __DIR__ . '/sections/navbar.php'; ?>
      <div class="row">
        <div class="col-md-12 rounded" style="background-color: #6be3e9;">
          <div class="row h5 bg-light m-2 border border-light p-2 rounded">
            <?php
            require_once __DIR__ . '/sections/patient.php';
            $date_opd = $date;
            $period   = date('F-Y', strtotime($date));
            ?>
          </div>

          <div class="col-md-12 rounded" style="background-color: #6be3e9;">
            <div class="row my-1 h6 bg-light border border-light p-2 rounded">
              <?php
              include 'zone.php';
              include 'input_vitals.php';
              ?>

              <?php //include_once(__DIR__ . '/../app/views/mate_form.php'); ?>
            </div>
          </div>

          <div class="row m-2 d-flex justify-content-between align-items-center rounded">
            <?php include './plaintes.php' ?>
            <div class="col-md-5 p-2 rounded text-center">
              <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>
            </div>
          </div>
        </div>

        <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
          <?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
        </div>

        <?php
        require_once __DIR__ . '/../app/rhie/history_popup.php';
        // require_once __DIR__ . '/sections/followup.php';
        ?>



        <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
          <div class="row">
            <div class="col-md-2">
              <?php
              echo '<span class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
              if (($_GET['service'] ?? null) == 10) {
                echo '';
              } else {
                echo '<font size=2 color=white>Should be in </font>' . $service_name;
              }
              echo '</span>';
              ?>
            </div>
            <div class="col-md-9 d-flex justify-content-end flex-wrap">
              <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History (RHIE)</button>
              <!-- <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">Follow Up</button> -->
              <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche MUSA</a>
              <!-- <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Mate</a> -->
              <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Patient</a>
              <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Maternite</a>
              <button class="btn btn-info position-relative m-2" data-bs-toggle="modal" data-bs-target="#drsNoteModal">Dr's Note</button>
              <button class="btn btn-info position-relative m-2">Edit</button>
              <button class="btn btn-warning position-relative m-2">Complete</button>
            </div>
          </div>
        </div>

        <div class="col-md-12 mt-1 mx-1">
          <div class="d-flex align-items-start">
            <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="vertical" style="width: 20%;">
              <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

              <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">
                Consultation (drugs,acts,diag,..)
              </button>

              <button class="nav-link mb-1" id="v-register-tab" data-bs-toggle="pill"
                data-bs-target="#v-register" type="button" role="tab" aria-controls="v-register" aria-selected="false">
                Registration
              </button>

              <button class="nav-link mb-1" id="v-pregnancy-tab" data-bs-toggle="pill"
                data-bs-target="#v-pregnancy" type="button" role="tab" aria-controls="v-pregnancy" aria-selected="false">
                Term Of Pregnancy
              </button>

              <button class="nav-link mb-1" id="v-labor-tab" data-bs-toggle="pill"
                data-bs-target="#v-labor" type="button" role="tab" aria-controls="v-labor" aria-selected="false">
                Labor & Delivery
              </button>

              <button class="nav-link mb-1" id="v-mode-tab" data-bs-toggle="pill"
                data-bs-target="#v-mode" type="button" role="tab" aria-controls="v-mode" aria-selected="false">
                Mode Of Delivery
              </button>

              <button class="nav-link mb-1" id="v-born-tab" data-bs-toggle="pill"
                data-bs-target="#v-born" type="button" role="tab" aria-controls="v-born" aria-selected="false">
                New Born
              </button>

              <button class="nav-link mb-1" id="v-feeding-tab" data-bs-toggle="pill"
                data-bs-target="#v-feeding" type="button" role="tab" aria-controls="v-feeding" aria-selected="false">
                Breast Feeding
              </button>

              <button class="nav-link mb-1" id="v-syphilis-tab" data-bs-toggle="pill"
                data-bs-target="#v-syphilis" type="button" role="tab" aria-controls="v-syphilis" aria-selected="false">
                Syphilis & HIV
              </button>

              <br />

              <!-- Family Planning (auto-save + auto-fill) -->
              <div class="form-group">
                <label class="radio-group-label">
                  Méthode de Planification familiale reçue / Family planning method received (Y/N)
                </label>
                <div class="radio-container">
                  <label class="radio-option">
                    <input type="radio" name="family_planning" value="Y" required> Yes
                  </label>
                  <label class="radio-option">
                    <input type="radio" name="family_planning" value="N" required> No
                  </label>
                </div>
              </div>

              <!-- Infant Feeding Choice (auto-save + auto-fill) -->
              <div class="form-group">
                <label class="radio-group-label">
                  Alimentation du bébé choisie (AM/AA) / Infant feeding choice
                </label>
                <div class="radio-container">
                  <label class="radio-option">
                    <input type="radio" name="infant_feeding" value="AM" required> Breastfeeding
                  </label>
                  <label class="radio-option">
                    <input type="radio" name="infant_feeding" value="AA" required> Formula Feeding
                  </label>
                </div>
              </div>
              <button class="nav-link mb-1" id="v-supportive-care-tab" data-bs-toggle="pill"
                data-bs-target="#v-supportive-care" type="button" role="tab" aria-controls="v-supportive-care" aria-selected="false">
                Labour Care
              </button>
              <button class="nav-link mb-1" id="v-baby-care-tab" data-bs-toggle="pill"
                data-bs-target="#v-baby-care" type="button" role="tab" aria-controls="v-baby-care" aria-selected="false">
                Labour Summary
              </button>
              <div id="fpFeedFeedback" class="mini-feedback mt-2"></div>
            </div>

            <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 100%;">
              <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                <div class="border border-danger mt-5 shadow rounded">
                  <?php
                  require_once __DIR__ . '/../app/views/manage_invoice.php';
                  ?>
                </div>
              </div>

              <div class="tab-pane fade" id="v-register" role="tabpanel" aria-labelledby="v-register-tab" style="height: auto;">
                <section class="questions"><?php include './mother_register.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-pregnancy" role="tabpanel" aria-labelledby="v-pregnancy-tab" style="height: auto;">
                <section class="questions"><?php include './term_pregnancy.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-labor" role="tabpanel" aria-labelledby="v-labor-tab" style="height: auto;">
                <section class="questions"><?php include './labor_delivery.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-mode" role="tabpanel" aria-labelledby="v-mode-tab" style="height: auto;">
                <section class="questions"><?php include './mode_delivery.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-born" role="tabpanel" aria-labelledby="v-born-tab" style="height: auto;">
                <section class="questions"><?php include './new_born.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-feeding" role="tabpanel" aria-labelledby="v-feeding-tab" style="height: auto;">
                <section class="questions"><?php include './breast_feeding.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-syphilis" role="tabpanel" aria-labelledby="v-syphilis-tab" style="height: auto;">
                <section class="questions"><?php include './syphilis.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-mother" role="tabpanel" aria-labelledby="v-mother-tab" style="height: auto;">
                <section class="questions"><?php include './mother_dashboard.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-child" role="tabpanel" aria-labelledby="v-child-tab" style="height: auto;">
                <section class="questions"><?php include './baby_dashboard.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-supportive-care" role="tabpanel" aria-labelledby="v-supportive-care-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/labour_table.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-supportive-care" role="tabpanel" aria-labelledby="v-supportive-care-tab" style="height: auto;">
                <section class="questions"><?php //include '../labour-guide/labour_summary.php' ?></section>
              </div>
              <div class="border border-danger mt-5 shadow rounded">
                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
              </div>
            </div>
          </div>
        </div>

      </div> <!-- /row -->
    </div> <!-- /card-body -->
  </div> <!-- /container-fluid -->

</body>

<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
  /** ---------- Persist active tab ---------- */
  document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('#v-pills-tab button');

    function setActiveTab(tabId) {
      const tabButton = document.getElementById(tabId + '-tab');
      const tabPane = document.getElementById(tabId);
      if (!tabButton || !tabPane) return;

      tabButtons.forEach(btn => {
        btn.classList.remove('active');
        btn.setAttribute('aria-selected', 'false');
      });
      document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.remove('show', 'active');
      });

      tabButton.classList.add('active');
      tabButton.setAttribute('aria-selected', 'true');
      tabPane.classList.add('show', 'active');
    }

    const storedActiveTabId = localStorage.getItem('activeTabId');
    setActiveTab(storedActiveTabId || 'v-pills-home');

    tabButtons.forEach(button => {
      button.addEventListener('click', function() {
        const targetTabId = this.getAttribute('data-bs-target').substring(1);
        localStorage.setItem('activeTabId', targetTabId);
      });
    });
  });

  /** ---------- Family planning + Infant feeding: load & autosave ---------- */
  (function() {
    const API_BASE = base_url + "app/api/maternity/";
    const API_GET = API_BASE + "get_maternal_record.php";
    const API_SAVE = API_BASE + "save_maternity_record.php"; // ensure this filename matches your server

    const fb = document.getElementById('fpFeedFeedback');

    const debounce = (fn, wait = 400) => {
      let t;
      return (...a) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...a), wait);
      }
    };
    const show = (m, t = "info") => {
      if (!fb) return;
      const cls = t === "success" ? "text-success" : (t === "danger" ? "text-danger" : "text-muted");
      fb.innerHTML = `<span class="${cls}">${m}</span>`;
      clearTimeout(show._t);
      show._t = setTimeout(() => fb.innerHTML = "", 3000);
    };

    function ctx() {
      return {
        client_id: document.getElementById("client_id")?.value || "",
        service: document.getElementById("service")?.value || "",
        record_date: document.getElementById("record_date")?.value || ""
      };
    }

    const LS_KEY = (cid, svc, date) => `maternity:sidebar:${cid}:${svc}:${date}`;

    function saveLocal(data) {
      const {
        client_id,
        service,
        record_date
      } = ctx();
      if (!client_id) return;
      localStorage.setItem(LS_KEY(client_id, service, record_date), JSON.stringify(data));
    }

    function loadLocal() {
      const {
        client_id,
        service,
        record_date
      } = ctx();
      if (!client_id) return null;
      try {
        const raw = localStorage.getItem(LS_KEY(client_id, service, record_date));
        return raw ? JSON.parse(raw) : null;
      } catch {
        return null;
      }
    }

    function getPayload() {
      const {
        client_id,
        service,
        record_date
      } = ctx();
      const fp = document.querySelector('input[name="family_planning"]:checked');
      const ifc = document.querySelector('input[name="infant_feeding"]:checked');
      return {
        client_id,
        service,
        record_date,
        family_planning: fp ? fp.value : null, // Y or N
        infant_feeding: ifc ? ifc.value : null // AM or AA
      };
    }

    function fill(data = {}) {
      if (data.family_planning) {
        document.querySelector(`input[name="family_planning"][value="${data.family_planning}"]`)?.click();
      }
      if (data.infant_feeding) {
        document.querySelector(`input[name="infant_feeding"][value="${data.infant_feeding}"]`)?.click();
      }
    }

    async function loadFromServer() {
      const {
        client_id,
        service,
        record_date
      } = ctx();
      if (!client_id) return null;
      const url = `${API_GET}?client_id=${encodeURIComponent(client_id)}&service=${encodeURIComponent(service)}&record_date=${encodeURIComponent(record_date)}`;
      try {
        const res = await fetch(url, {
          method: "GET"
        });
        const json = await res.json().catch(() => null);
        if (res.ok && json?.success && json.data) return json.data;
      } catch (e) {
        /* ignore */ }
      return null;
    }

    async function saveNow() {
      const payload = getPayload();
      if (!payload.client_id) return show("❌ Missing client id", "danger");
      try {
        const res = await fetch(API_SAVE, {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify(payload)
        });
        const text = await res.text();
        let data = null;
        try {
          data = JSON.parse(text);
        } catch {}
        if (res.ok && data?.success) {
          saveLocal(payload);
          show("✅ Saved", "success");
        } else {
          show("❌ " + (data?.message || text || "Save failed"), "danger");
        }
      } catch (e) {
        console.error(e);
        show("❌ Network error", "danger");
      }
    }
    const saveDebounced = debounce(saveNow, 300);

    document.addEventListener("DOMContentLoaded", async () => {
      // 1) Prefill from server, else local
      const server = await loadFromServer();
      if (server && (server.family_planning || server.infant_feeding)) {
        fill(server);
      } else {
        const local = loadLocal();
        if (local) fill(local);
      }

      // 2) Auto-save on change
      document.querySelectorAll('input[name="family_planning"], input[name="infant_feeding"]').forEach(el => {
        el.addEventListener('change', saveDebounced);
      });
    });
  })();
</script>