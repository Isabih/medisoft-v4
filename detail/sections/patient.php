<?php
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : null;
function fetchAPIOPDNew($url)
{
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Set timeout to 5 seconds
  $response = curl_exec($ch);
  curl_close($ch);
  return $response;
}

if ($code):
  // echo $code;
  // In-process load (no BASE_URL HTTP loopback — breaks on www/medisoft.rw vhosts).
  $__ph = dirname(__DIR__, 2) . '/app/helpers/patient_header_fetch.php';
  if (!is_file($__ph)) {
    $__ph = dirname(__DIR__) . '/app/helpers/patient_header_fetch.php';
  }
  require_once $__ph;
  $data = medisoft_patient_header_data($code, 'code');

  // echo $response;
  // Check if the response contains an error
  if (!is_array($data) || (isset($data['error']) && $data['error'] === "Client not found")) :
    echo '<font size=+2 color=salmon>Client not found! Please check the patient come from reception.</font>';
    // exit; // Stop further execution
    $district = 'none';
    $sector = 'none';
    $cell = 'none';
    $vill = 'none';
    $service_name = 'none';
  else:

    $dobDateTime = new DateTime(htmlspecialchars($data['age']));
    $currentDate = new DateTime();
    $diff = $currentDate->diff($dobDateTime);
    $nowyear = date('Y');

    $day = $dobDateTime->format('d');
    $mon = $dobDateTime->format('F');
    $year = $dobDateTime->format('Y');
    $years = $diff->y;
    $mons = $diff->m;
    $days = $diff->d;
    $gender = htmlspecialchars($data['sex']);
    $nida = htmlspecialchars($data['nida']);
    $upid = $data['upid'];
    $insu = $data['insurance'];
    $insu_id = $data['insu_id'];
    $district = $data['district'];
    $sector = $data['sector'];
    $cell = $data['cell'];
    $vill = $data['village'];
    $service_name = $data['service'];
    $service_id = $data['service_id'];
    $date = $_GET['date'] ?? date('Y-m-d');
    $code = htmlspecialchars($data['client_id']);
    $period = date('F-Y', strtotime($date));
    $use_id = htmlspecialchars($data['user_id']);
    $name = htmlspecialchars($data['beneficiary']);
    if ($insu == 'MUSA') {
      $categorie = $data['categorie'];
      $cat = $data['categorie'];
    } elseif ($insu == 'PRISONER') {
      $dep = $data['department_aff'];
    } else {
      $percentage = $data['percentage'];
      $cat = $data['percentage'];
    }
?>

<?php
  /* Patient card of the Rapid Entry page (billing/details.php, the only page that includes this file):
     name + chips on top, the facts as label / value cells below, and a column kept for the citizen photo only. */
  $bl_age = ($years < 1 && $mons < 1) ? $days . ' days' : (($years < 1) ? $mons . ' mons' : $years . ' yrs');
  $bl_parts = preg_split('/\s+/', trim((string) $data['beneficiary']));
  $bl_ini = strtoupper(substr($bl_parts[0] ?? '', 0, 1) . substr($bl_parts[1] ?? '', 0, 1));
  $bl_cat = ($insu == 'MUSA') ? 'CAT ' . $categorie : ($insu == 'PRISONER' ? '' : $percentage . '%');

  /* Last visit = the most recent day before the selected date on which this patient has orders (deleted ones ignored). */
  $bl_last = null;
  try {
    if (isset($dbh) && $dbh instanceof PDO) {
      $q = $dbh->prepare("SELECT o.date, COALESCE(s.service, '') AS svc
                            FROM orders o LEFT JOIN services s ON s.id = o.service
                           WHERE o.client_id = ? AND o.date < ? AND o.deleted = 0
                           ORDER BY o.date DESC, o.order_id DESC LIMIT 1");
      $q->execute([$code, $date]);
      $bl_last = $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
  } catch (Throwable $e) { $bl_last = null; }
?>
<div class="bl-pat">
    <div class="bl-pat-top">
        <a href="#" class="bl-pat-name bl-name-link" id="blNameLink" title="Open the patient profile (editable)"><?= strtoupper(htmlspecialchars($data['beneficiary'])) ?></a>
        <span class="bl-chip"><?= htmlspecialchars($date) ?></span>
        <?php if ($bl_cat !== ''): ?><span class="bl-chip"><?= htmlspecialchars($bl_cat) ?></span><?php endif; ?>
        <?php if ($data['prisoner'] === 'Yes'): ?><span class="bl-chip is-alert">Prisoner</span><?php endif; ?>
        <?php if ($data['disability'] === 'Yes'): ?><span class="bl-chip is-alert">Disability</span><?php endif; ?>
    </div>
    <div class="bl-pat-meta">
        <span class="bl-code">Code <b><?= htmlspecialchars($data['client_id']) ?></b></span>
        <span>Age <b><?= $bl_age ?></b> (<?= $day . ' ' . $mon . ' ' . $year ?>)</span>
        <span>Gender <b><?= $gender ?></b></span>
        <span>Insurance <b><?= htmlspecialchars($data['insurance']) ?></b> <?= htmlspecialchars($data['insurance_code']) ?></span>
        <?php if (!empty($data['nida'])): ?><span>NIDA <?= htmlspecialchars($data['nida']) ?></span><?php endif; ?>
        <span>Tel <?= htmlspecialchars($data['tel']) ?></span>
        <span>UPID <?= $upid ? '<b>' . htmlspecialchars($data['upid']) . '</b>' : '<b class="bl-warn">No UPID</b>' ?></span>
        <?php if ($insu == 'PRISONER') : ?><span>Station <b><?= htmlspecialchars($dep) ?></b></span><?php endif; ?>
    </div>
</div>
<div class="bl-pat-photo" id="citizenPhotoSlot"
    data-nida="<?= htmlspecialchars((string) ($data['nida'] ?? ''), ENT_QUOTES) ?>"
    data-upid="<?= htmlspecialchars((string) ($data['upid'] ?? ''), ENT_QUOTES) ?>">
    <span class="bl-pat-ph"><?= htmlspecialchars($bl_ini) ?></span>
    <img id="detailCitizenPhoto" alt="Citizen photo" title="Citizen photo (National ID Registry)" hidden>
</div>
<script>
(function () {
    var nl = document.getElementById("blNameLink");
    if (!nl) return;
    function closeOv() { var o = document.getElementById("hzProfileOv"); if (o) o.remove(); }
    nl.addEventListener("click", function (e) {
        e.preventDefault(); closeOv();
        var o = document.createElement("div"); o.id = "hzProfileOv"; o.className = "hz-profile-ov";
        o.innerHTML = '<div class="hz-profile-box"><iframe title="Patient profile" src="../care/patient-profile.php?client_id=<?= (int) $data['client_id'] ?>"></iframe></div>';
        o.addEventListener("click", function (ev) { if (ev.target === o) closeOv(); });
        document.body.appendChild(o);
    });
    window.addEventListener("message", function (ev) {
        if (ev.origin !== location.origin || !ev.data || !ev.data.hzProfile) return;
        if (ev.data.hzProfile === "close") closeOv();
        if (ev.data.hzProfile === "saved") setTimeout(function () { closeOv(); location.reload(); }, 600);
    });
})();
</script>
<script>
(function () {
    var slot = document.getElementById("citizenPhotoSlot");
    if (!slot) return;
    var rawNida = String(slot.getAttribute("data-nida") || "").trim();
    var nidDigits = rawNida.replace(/\D/g, "");
    var upi = String(slot.getAttribute("data-upid") || "").trim();
    var attempts = [];
    if (nidDigits.length === 16 && rawNida.toUpperCase().indexOf("TP") !== 0) {
        attempts.push({ documentType: "NID", documentNumber: nidDigits });
    }
    if (upi && upi.toUpperCase().indexOf("TP") !== 0 && upi.length >= 8) {
        attempts.push({ documentType: "UPI", documentNumber: upi });
    }
    if (!attempts.length) return;

    function photoFrom(json) {
        var photo = "";
        if (json && typeof json.photo === "string") photo = json.photo;
        else if (json && json.data && typeof json.data.photo === "string") photo = json.data.photo;
        else if (json && json.data && json.data.photo && json.data.photo[0] && json.data.photo[0].data) {
            photo = json.data.photo[0].data;
        }
        return String(photo || "").trim();
    }

    function showPhoto(photo) {
        var img = document.getElementById("detailCitizenPhoto");
        if (!img) return;
        img.src = photo.indexOf("data:") === 0 ? photo : ("data:image/jpeg;base64," + photo);
        img.hidden = false;
        slot.classList.add("has-photo");
    }

    function pull(index) {
        if (index >= attempts.length) return;
        fetch("../app/views/forms/fetch_citizen.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(attempts[index])
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                var photo = photoFrom(json);
                if (json && json.status === "ok" && photo) {
                    showPhoto(photo);
                    return;
                }
                pull(index + 1);
            })
            .catch(function () { pull(index + 1); });
    }
    pull(0);
})();
</script>
<?php
  endif;
else:
  $district = 'none';
  $sector = 'none';
  $cell = 'none';
  $vill = 'none';
  echo '<font color=salmon size=+3>Select Patient Please ..!!</font>';
endif;
?>