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

              <?php //include_once(__DIR__ . '/../app/views/mate_form.php'); 
              ?>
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
              <!-- Mother Dashboard -->
              <button class="nav-link mb-1" id="v-supportive-baby-women-tab" data-bs-toggle="pill"
                data-bs-target="#v-supportive-baby-women" type="button" role="tab" aria-controls="v-supportive-baby-women" aria-selected="false">
                Supportive,Baby,Women
              </button>
              <!--contaction_medication_assessment_plan-->
              <button class="nav-link mb-1" id="v-contaction-medication-assessment-plan-tab" data-bs-toggle="pill"
                data-bs-target="#v-contaction-medication-assessment-plan" type="button" role="tab" aria-controls="v-contaction-medication-assessment-plan" aria-selected="false">
                Medications,Assessment,Plan 
              </button>
 
              <button class="nav-link mb-1" id="v-pregnancy-tab" data-bs-toggle="pill"
                data-bs-target="#v-pregnancy" type="button" role="tab" aria-controls="v-pregnancy" aria-selected="false">
                Term Of Pregnancy
              </button>
              
              <button class="nav-link mb-1" id="v-pph-tab" data-bs-toggle="pill" data-bs-target="#v-pph" type="button" role="tab" aria-controls="v-pph" aria-selected="false">
                PPH Diagnostic
              </button>
              
              <button class="nav-link mb-1" id="v-labor-tab" data-bs-toggle="pill" data-bs-target="#v-labor" type="button" role="tab" aria-controls="v-labor" aria-selected="false">
                Labor & Delivery
              </button>

              <button class="nav-link mb-1" id="v-woman-tab" data-bs-toggle="pill"
                data-bs-target="#v-woman" type="button" role="tab" aria-controls="v-woman" aria-selected="false">
                woman (Syphilis & HIV)
              </button>

              <button class="nav-link mb-1" id="v-born-tab" data-bs-toggle="pill"
                data-bs-target="#v-born" type="button" role="tab" aria-controls="v-born" aria-selected="false">
                New Born
              </button>

              <button class="nav-link mb-1" id="v-screening-tab" data-bs-toggle="pill"
                data-bs-target="#v-screening" type="button" role="tab" aria-controls="v-screening" aria-selected="false">
                screening Test
              </button>

              <button class="nav-link mb-1" id="v-baby-tab" data-bs-toggle="pill"
                data-bs-target="#v-baby" type="button" role="tab" aria-controls="v-baby" aria-selected="false">
                baby
              </button>
<!-- Mother Dashboard 
               <button class="nav-link mb-1" id="v-post-patrum-tab" data-bs-toggle="pill"
                data-bs-target="#v-post-patrum" type="button" role="tab" aria-controls="v-post-patrum" aria-selected="false">
                POST-PARTUM
              </button>
               <button class="nav-link mb-1" id="v-post-natal-tab" data-bs-toggle="pill"
                data-bs-target="#v-post-natal" type="button" role="tab" aria-controls="v-post-natal" aria-selected="false">
                POST-NATAL
              </button>-->

              <br />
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
                <section class="questions"><?php include '../labour-guide/labour_table.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-pregnancy" role="tabpanel" aria-labelledby="v-pregnancy-tab" style="height: auto;">
                <section class="questions"><?php include './term_pregnancy.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-pph" role="tabpanel" aria-labelledby="v-pph-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/pph_diagnostic.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-labor" role="tabpanel" aria-labelledby="v-labor-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/woman.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-woman" role="tabpanel" aria-labelledby="v-woman-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/woman.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-born" role="tabpanel" aria-labelledby="v-born-tab" style="height: auto;">
                <section class="questions"> <?php include __DIR__ . '/../labour-guide/new_born.php'; ?></section>
              </div>

              <div class="tab-pane fade" id="v-screening" role="tabpanel" aria-labelledby="v-screening-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/screening.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-baby" role="tabpanel" aria-labelledby="v-baby-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/baby.php' ?></section>
              </div>

<div class="tab-pane fade" id="v-post-patrum" role="tabpanel" aria-labelledby="v-post-patrum-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/post-patrum.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-post-natal" role="tabpanel" aria-labelledby="v-post-natal-tab" style="height: auto;">
                <section class="questions"><?php include __DIR__ . '/../labour-guide/post-natal.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-mother" role="tabpanel" aria-labelledby="v-mother-tab" style="height: auto;">
                <section class="questions"><?php include './mother_dashboard.php' ?></section>
              </div>

              <div class="tab-pane fade" id="v-child" role="tabpanel" aria-labelledby="v-child-tab" style="height: auto;">
                <section class="questions"><?php include './baby_dashboard.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-supportive-baby-women" role="tabpanel" aria-labelledby="v-supportive-baby-women-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/supportive_baby_women.php' ?></section>
              </div>
               <div class="tab-pane fade" id="v-contaction-medication-assessment-plan" role="tabpanel" aria-labelledby="v-contaction-medication-assessment-plan-tab" style="height: auto;">
                <section class="questions"><?php include '../labour-guide/medications_assessment.php' ?></section>
              </div>
              <div class="tab-pane fade" id="v-baby-care" role="tabpanel" aria-labelledby="v-baby-care-tab" style="height: auto;">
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
  (function() {
    const entryIdEl = document.getElementById('entry_id');
    const saveBadge = document.getElementById('saveBadge');
    const toastsEl = document.getElementById('toastContainer');

    // Same-folder endpoint
    const ENDPOINT = new URL('../labour-guide/save_field.php', window.location.href).toString();

    const LABELS = {
      labour_date: 'Labour date',
      labour_time: 'Labour time',
      mode_childbirth: 'Mode of childbirth',
      conducted_by: 'Conducted by',
      uterotonics: 'Uterotonics',
      dose: 'Dose',
      placenta_time: 'Placenta time',
      placenta_mode: 'Placenta delivery',
      administration_time: 'Admin time',
      placenta_complete: 'Placenta completeness',
      fundus_contracted: 'Fundus contracted',
      blood_loss_ml: 'Blood loss (mL)',
      perineum: 'Perineum',
      repaired_by: 'Repaired by',
      complications: 'Complications',
      pph_present: 'PPH present',
      pph_management: 'PPH management',
      pph_blood_loss_ml: 'PPH blood loss (mL)',
      pph_date: 'PPH date',
      pph_time: 'PPH time',
      uterine_massage: 'Uterine massage',
      iv_access: 'IV access',
      oxytocin_10iu_500ml: '10 IU oxytocin/500 mL',
      oxytocin_20iu_1l: '20 IU oxytocin/1L',
      txa_1g_iv: 'TXA 1g IV (1st dose IF < 3h since childbirth)',
      massage: 'Massage',
      uterotonics_atony: 'Uterotonics',
      iv_fluids_atony: 'IV fluids',
      bimanual_compression: 'Bimanual compression',
      aortic_compression: 'Aortic compression',
      ubt: 'UBT',
      others: 'Others',
      surgery: 'Surgery',
      manual_removal: 'Manual removal',
      surgical_removal: 'Surgical removal',
      repair: 'Repair',
      blood_transfusion: 'Blood transfusion',
      lmp_date: 'LMP',
      ga_weeks: 'GA (weeks)',
      newborn_outcome: 'Newborn outcome',
      cord_cut_time: 'Cord cut time',
      apgar_1min: 'APGAR 1 min',
      apgar_5min: 'APGAR 5 min',
      resuscitation: 'Resuscitation',
      gender: 'Gender',
      weight_kg: 'Weight (kg)',
      skin_to_skin: 'Skin-to-skin ≥1h',
      bf_within_1h: 'Breastscreening within 1h',
      congenital_malformations: 'Congenital malformation(s)',
      discharge_date: 'Discharge date',
      discharge_time: 'Discharge time',
      hiv_status_admission: 'HIV Status',
      syphilis_status: 'Syphilis Status admission',
      syphilis_status_date: 'Syphilis status date',
      haemoglobin: 'Haemoglobin (g/dL)',
      haemoglobin_date: 'Haemoglobin test date',
      danger_signs: 'Danger signs',
      danger_signs_list: 'List of danger signs',
      under_treatment: 'Under treatment',
      condition_stabilized: 'Condition stabilized',
      temperature: 'Temperature (°C)',
      pulse: 'Pulse (bpm)',
      pallor: 'Pallor',
      breasts: 'Breasts',
      uterine_height: 'Uterine height',
      uterine_tone: 'Uterine tone',
      uterine_tenderness: 'Uterine tenderness',
      caesarean_incision: 'Caesarean incision',
      lochia_colour: 'Lochia colour',
      lochia_odour: 'Lochia odour',
      lochia_amount: 'Lochia amount',
      voiding_difficulty: 'Voiding difficulty',
      urinary_incontinence: 'Urinary incontinence',
      bowel_function: 'Bowel function',
      fecal_incontinence: 'Fecal incontinence',
      perineum_condition: 'Perineum condition',
      genital_tears: 'Genital tears',
      ppd_screening: 'PPD screening',
      bonding_with_baby: 'Bonding with baby',
      substance_use: 'Substance use',
      substance_use_confident: 'Substance use confident',
      social_network: 'Social network',
      hiv_catchup: 'HIV catch-up',
      rpr_catchup: 'RPR catch-up',
      fp_method_received: 'Family planning method received',
      fp_method: 'Family planning method',
      iron_folate: 'Iron/Folate',
      advice_local_cooling: 'Advice local cooling',
      advice_oral_analgesia: 'Advice oral analgesia',
      advice_pharmacological_relief: 'Advice pharmacological relief',
      advice_non_pharmacological_engorgement: 'Advice non-pharmacological engorgement',
      advice_non_pharmacological_mastitis: 'Advice non-pharmacological mastitis',
      advice_prevention_constipation: 'Advice prevention constipation',
      advice_other_1: 'Other advice 1',
      advice_other_2: 'Other advice 2',
      advice_other_3: 'Other advice 3',
      baby_danger_signs: 'Baby danger signs',
      baby_danger_signs_list: 'Baby danger signs list',
      baby_under_treatment: 'Baby under treatment',
      baby_condition_stabilized: 'Baby condition stabilized',
      baby_medications: 'Baby medications',
      baby_medications_home: 'Baby medications home',
      baby_temperature: 'Baby temperature',
      baby_heart_rate: 'Baby heart rate',
      baby_respirations: 'Baby respirations',
      baby_weight: 'Baby weight',
      baby_skin_colour: 'Baby skin colour',
      baby_movement_tone: 'Baby movement and tone',
      baby_cord_appearance: 'Baby cord appearance',
      baby_abnormalities: 'Baby abnormalities',
      baby_abnormalities_desc: 'Baby abnormalities description',
      baby_passing_urine: 'Baby passing urine',
      baby_passing_stool: 'Baby passing stool',
      baby_eye_abnormalities: 'Baby eye abnormalities',
      baby_hearing_impairment: 'Baby hearing impairment',
      baby_hyperbilirubinaemia: 'Baby hyperbilirubinaemia',
      baby_care_confident: 'Baby care confident',
      baby_prevention_1: 'Baby prevention 1',
      baby_prevention_2: 'Baby prevention 2',
      baby_prevention_3: 'Baby prevention 3',
      baby_prevention_4: 'Baby prevention 4',
      baby_next_appointment_date: 'Baby next appointment date',
      baby_healthcare_provider: 'Baby healthcare provider',
      baby_discharge_form_sign: 'Baby discharge form sign'
    };

    function showToast(msg, variant = 'success') {
      const color = variant === 'success' ? 'text-bg-success' : (variant === 'warning' ? 'text-bg-warning' : 'text-bg-danger');
      const wrap = document.createElement('div');
      wrap.className = `toast ${color}`;
      wrap.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${msg}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>`;
      toastsEl.appendChild(wrap);
      const t = new bootstrap.Toast(wrap, {
        delay: 2200
      });
      t.show();
      wrap.addEventListener('hidden.bs.toast', () => wrap.remove());
    }

    const showSavedBadge = () => {
      saveBadge.classList.add('show');
      setTimeout(() => saveBadge.classList.remove('show'), 700);
    };

    async function saveField(field, value, prettyValue = null) {
      const form = new FormData();
      form.append('id', entryIdEl.value);
      form.append('patient_id', document.getElementById('patient_id').value); // 🔑 add this
      form.append('field', field);
      form.append('value', value);


      let res, text, data;
      try {
        res = await fetch(ENDPOINT, {
          method: 'POST',
          body: form
        });
        if (!res.ok) {
          text = await res.text();
          showToast(`Save failed (${res.status}): ${text.slice(0, 120)}…`, 'danger');
          return;
        }
        const ct = (res.headers.get('content-type') || '').toLowerCase();
        if (!ct.includes('application/json')) {
          text = await res.text();
          showToast(`Non-JSON response: ${text.slice(0, 120)}…`, 'danger');
          return;
        }
        data = await res.json();
      } catch (err) {
        showToast(`Network/parse error: ${err.message}`, 'danger');
        return;
      }

      if (data && data.ok) {
        if (data.id && !entryIdEl.value) entryIdEl.value = data.id;
        const label = LABELS[field] || field;
        const opText = data.op === 'insert' ? 'inserted' : 'updated';
        const vText = (prettyValue ?? value);
        const suffix = (vText !== '' && vText != null) ? ` → <strong>${vText}</strong>` : '';
        showToast(`${label} ${opText} for record #${data.id}${suffix ? ' ' + suffix : ''}`, 'success');
        showSavedBadge();
      } else {
        showToast(`Save failed: ${data && data.error ? data.error : 'Unknown error'}`, 'danger');
      }
    }

    // text/date/number/time/select → blur/change
    document.querySelectorAll('.autosave').forEach(el => {
      const handler = e => {
        const field = e.target.dataset.field;
        if (!field) return;
        saveField(field, e.target.value);
      };
      if (['SELECT', 'INPUT'].includes(el.tagName)) {
        el.addEventListener('change', handler);
      } else {
        el.addEventListener('blur', handler);
      }
    });

    // Checkboxes → change (send 1/blank)
    document.querySelectorAll('.autochek').forEach(el => {
      el.addEventListener('change', e => {
        const field = e.target.dataset.field;
        if (!field) return;
        const value = e.target.checked ? '1' : '';
        saveField(field, value, e.target.checked ? 'Yes' : 'No');
      });
    });


  })();
</script>

<script>
	(function() {
		const entryIdEl = document.getElementById('entry_id');
		const saveBadge = document.getElementById('saveBadge');
		const toastsEl = document.getElementById('toastContainer');

		// Endpoint: in same folder as index.php
		const ENDPOINT = new URL('../labour-guide/save_field.php', window.location.href).toString();

		const LABELS = {
			patient_id: 'Patient ID',
			patient_name: 'Name',
			ruptured_membranes_date: 'Ruptured membranes (Date)',
			time_of_entry: 'Time',
			fosaid: 'FOSA ID',
			labour_onset: 'Labour onset',
			active_labour_date: 'Active labour (Date)',
			gravida: 'Gravida',
			para: 'Para',
			live_children: 'Live children',
			abortions: 'Abortions',
			stillbirths: 'Stillbirths',
			companions: 'Companions',
			pain_relief: 'Pain relief',
			oral_fluid: 'Oral fluid',
			posture: 'Posture',
			baseline_fhr: 'Baseline FHR',
			fhr_accdec: 'FHR acc/dec',
			amniotic_fluid: 'Amniotic fluid',
			fetal_position: 'Fetal position',
			caput: 'Caput',
			moulding: 'Moulding',
			pulse: 'Pulse',
			respirations: 'Respirations',
			systolic_bp: 'Systolic BP',
			diastolic_bp: 'Diastolic BP',
			temperature: 'Temperature',
			urine_findings: 'Urine (findings)',
			urine_volume: 'Urine volume',
			contractions_10min: 'Contractions / 10 min',
			contraction_duration: 'Duration (s)',
			oxytocin: 'Oxytocin',
			medicine: 'Medicine',
			iv_fluids: 'IV fluids',
			assessment: 'Assessment',
			plan: 'Plan',
			notes: 'Notes'
		};

		function showToast(msg, variant = 'success') {
			const color = variant === 'success' ? 'text-bg-success' : (variant === 'warning' ? 'text-bg-warning' : 'text-bg-danger');
			const wrap = document.createElement('div');
			wrap.className = `toast ${color}`;
			wrap.innerHTML = `
	  <div class="d-flex">
		<div class="toast-body">${msg}</div>
		<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
	  </div>`;
			toastsEl.appendChild(wrap);
			const t = new bootstrap.Toast(wrap, {
				delay: 2200
			});
			t.show();
			wrap.addEventListener('hidden.bs.toast', () => wrap.remove());
		}

		const showSavedBadge = () => {
			saveBadge.classList.add('show');
			setTimeout(() => saveBadge.classList.remove('show'), 700);
		};

		async function saveField(fosaid, field, value, prettyValue = null) {
			const form = new FormData();
			form.append('id', entryIdEl.value);
			form.append('patient_id', document.getElementById('patient_id').value); // 🔑 add this
			form.append('field', field);
			form.append('fosaid', fosaid);
			form.append('value', value);

			let res, text, data;
			try {
				res = await fetch(ENDPOINT, {
					method: 'POST',
					body: form
				});

				if (!res.ok) {
					text = await res.text();
					showToast(`Save failed (${res.status}): ${text.slice(0, 120)}…`, 'danger');
					return;
				}
				const ct = (res.headers.get('content-type') || '').toLowerCase();
				if (!ct.includes('application/json')) {
					text = await res.text();
					showToast(`Non-JSON response: ${text.slice(0, 120)}…`, 'danger');
					return;
				}
				data = await res.json();
			} catch (err) {
				showToast(`Network/parse error: ${err.message}`, 'danger');
				return;
			}

			if (data && data.ok) {
				if (data.id && !entryIdEl.value) entryIdEl.value = data.id;
				const label = LABELS[field] || field;
				const opText = data.op === 'insert' ? 'inserted' : 'updated';
				const vText = (prettyValue ?? value);
				const suffix = (vText !== '' && vText != null) ? ` → <strong>${vText}</strong>` : '';
				showToast(`${label} ${opText} for record #${data.id}${suffix ? ' ' + suffix : ''}`, 'success');
				showSavedBadge();
			} else {
				showToast(`Save failed: ${data && data.error ? data.error : 'Unknown error'}`, 'danger');
			}
		}

		// Text/date/number/time → blur
		document.querySelectorAll('.autosave').forEach(el => {
			el.addEventListener('blur', e => {
				const field = e.target.dataset.field;
				if (!field) return;
				const fosaid = document.getElementById('fosaid')?.value || '';
				saveField(fosaid, field, e.target.value);
			});
		});


		// Checkboxes → change (send Yes/No)
		document.querySelectorAll('.autochek').forEach(el => {
			el.addEventListener('change', e => {
				const field = e.target.dataset.field;
				if (!field) return;
				const checked = e.target.checked ? '1' : '';
				const fosaid = document.getElementById('fosaid')?.value || '';
				saveField(fosaid, field, checked, e.target.checked ? 'Yes' : 'No');
			});
		});

	})();
</script>