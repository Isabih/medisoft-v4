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
  $response = fetchAPIOPDNew(BASE_URL . "../app/api/all_patients.php?code=" . $code);
  $data = json_decode($response, true);
  // echo $response;
  // Check if the response contains an error
  if (isset($data['error']) && $data['error'] === "Client not found") :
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

<div class="p-2 bd-highlight" style=""><b><?= strtoupper(htmlspecialchars($data['beneficiary'])); ?></b></div>
<div class="p-2 bd-highlight d-none d-md-block">- <?= htmlspecialchars($data['nida']); ?></div>
<div class="p-2 bd-highlight"><b>DATE:</b><?= $date; ?></div>
<div class="p-2 bd-highlight"><b>AGE:</b>
    <font color=salmon size=+1>
        <?php
        if ($years < 1 && $mons < 1) {
          echo $days . ' days';
        } else if ($years < 1) {
          echo $mons . ' mons';
        } else {
          echo $years . ' yrs';
        }

        echo ' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')'
        ?>&nbsp;
</div>
<div class="p-2 bd-highlight d-none d-md-block">
    <?php if ($insu == 'MUSA') {
        echo "<strong>CAT::</strong> " . $categorie;
      } else {
        echo $percentage . "<strong>%</strong>";
      } ?>&nbsp;
</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Gender:</strong> <?= $gender ?>&nbsp;</div>
<div class="p-2 bd-highlight"><strong>CODE:</strong><b
        style="color: salmon;"><?= htmlspecialchars($data['client_id']); ?></b></div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Insurance:</strong>
    (<?= htmlspecialchars($data['insurance']) . ' : ' . htmlspecialchars($data['insurance_code']) ?>)&nbsp;</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong> <?= htmlspecialchars($data['tel']); ?>&nbsp;</div>
<div class="p-2 bd-highlight d-none d-md-block">
    <strong>Prisoner:</strong><?= htmlspecialchars($data['prisoner']) ?>&nbsp;
</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Disability:</strong>
    <?= htmlspecialchars($data['disability']) ?>&nbsp;</div>
<div class="p-2 bd-highlight d-none d-md-block"><strong>UPID:</strong>
    <?php
      if (!$upid) {
        echo '<span style="color:salmon;">No UPID</span>';
      } else {
        echo htmlspecialchars($data['upid']);
      }
      ?>&nbsp;
</div>
<?php if ($insu == 'PRISONER') : ?>
<div class="p-2 bd-highlight d-none d-md-block"><strong>Station:</strong>
    <?= htmlspecialchars($dep) ?>&nbsp;
</div>
<?php endif; ?>
<div class="citizen-photo-slot" id="citizenPhotoSlot" hidden
    data-nida="<?= htmlspecialchars((string) ($data['nida'] ?? ''), ENT_QUOTES) ?>"
    data-upid="<?= htmlspecialchars((string) ($data['upid'] ?? ''), ENT_QUOTES) ?>">
    <img id="detailCitizenPhoto" alt="Citizen photo"
        style="width: 96px; height: 120px; object-fit: cover; border-radius: 6px; border: 1px solid #c5cdd6; background: #eee; display: block;">
    <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">Citizen photo</div>
</div>
<style>
    .citizen-photo-slot {
        position: absolute !important;
        top: 8px;
        right: 10px;
        width: auto !important;
        max-width: none !important;
        flex: none !important;
        margin: 0 !important;
        padding: 0 !important;
        z-index: 3;
        text-align: center;
        background: #fff;
        border-radius: 8px;
    }
    .citizen-photo-slot::before { content: none !important; }
</style>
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
        slot.hidden = false;
        if (slot.parentElement) {
            slot.parentElement.style.position = "relative";
            slot.parentElement.style.minHeight = "160px";
            slot.parentElement.style.paddingRight = "130px";
        }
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