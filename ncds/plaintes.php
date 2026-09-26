<?php
session_start();

// 1️⃣ Try JSON (for AJAX)
$rawInput = json_decode(file_get_contents("php://input"), true);

// 2️⃣ Resolve values safely
$client_id = $rawInput['client_id']
  ?? $_POST['client_id']
  ?? $_GET['client_id']
  ?? ($client_id ?? null);

$service = $rawInput['service']
  ?? $_POST['service']
  ?? $_GET['service']
  ?? ($service ?? null);

$date = $rawInput['date']
  ?? $_POST['date']
  ?? $_GET['date']
  ?? ($date ?? date('Y-m-d'));

$user_id = $_SESSION['user_id'] ?? null;

if (empty($client_id) || empty($service)) {
  echo '<div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Please select a patient first.
          </div>';
}

// curl_init() needs a full URL (protocol + host), not a bare path, so this
// builds one from the request instead of a hardcoded install path.
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$API = "{$isHttps}://{$host}{$appRoot}/app/api/plaintes/plaintes_api.php";

/* ---- Load initial saved items with CURL ---- */
$initial_url = $API . "?mode=initial&client_id={$client_id}&date={$date}";

$ch = curl_init($initial_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$initial_json = curl_exec($ch);
curl_close($ch);

$initial = json_decode($initial_json, true);
if (!is_array($initial)) $initial = [];
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">

<div class="col-md-7 p-3 rounded">

  <!-- SELECT FIELD -->
  <select id="plaintes-select" multiple placeholder="Add complaint...">
    <?php foreach ($initial as $item): ?>
      <option selected value="<?= htmlspecialchars($item['plainte']) ?>">
        <?= htmlspecialchars($item['plainte']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <!-- LABEL TO DISPLAY PLAINTES -->
  <div id="plaintes-label" class="d-block mt-3"></div>

</div>

<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

<script>
  (function() {

    const API = "<?= $API ?>";
    const base = {
      client_id: "<?= $client_id ?>",
      service: "<?= $service ?>",
      user_id: "<?= $user_id ?>",
      date: "<?= $date ?>"
    };

    const initialData = <?= json_encode($initial) ?>;
    const span = document.getElementById("plaintes-label");

    /* ------------------------------
          DISPLAY INITIAL BADGES
    ------------------------------ */
    function loadInitialBadges() {
      fetch(API + "?mode=initial&client_id=<?= $client_id ?>&date=<?= $date ?>")
        .then(res => res.json())
        .then(data => {
          if (!Array.isArray(data) || data.length === 0) {
            span.innerHTML = `<span class="badge bg-secondary">No plaintes</span>`;
            return;
          }

          let html = "";
          data.forEach(item => {
            html += `
            <span class="badge bg-white border border-secondary p-2 me-1 mb-1">
              ${item.plainte}
            </span>
            <span class="badge text-danger fw-bold mb-1 remove-item p-2 bg-light rounded shadow-sm border border-secondary" data-value="${item.plainte}" style="cursor:pointer;">×</span>
          `;
          });

          span.innerHTML = html;
        })
        .catch(err => {
          console.error("Error loading plaintes:", err);
          span.innerHTML = `<span class="badge bg-danger">Failed to load</span>`;
        });
    }

    loadInitialBadges();

    /* ------------------------------
                SEND API
       ------------------------------ */
    async function send(mode, comment) {

      const body = new URLSearchParams({
        ...base,
        comment
      });

      const res = await fetch(API + "?mode=" + mode, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded"
        },
        body
      });

      const json = await res.json();

      if (!json || json.status !== "success") {
        console.error("API ERROR", json);
        return false;
      }

      return true;
    }


    /* ------------------------------
                TOM SELECT
       ------------------------------ */
    const ts = new TomSelect('#plaintes-select', {
      plugins: ['remove_button'],
      create: true,
      persist: true,

      valueField: 'plainte',
      labelField: 'plainte',
      searchField: ['plainte'],

      load(query, callback) {
        fetch(API + "?mode=fetch&q=" + encodeURIComponent(query))
          .then(r => r.json())
          .then(data => callback(data))
          .catch(() => callback());
      },

      items: initialData.map(i => i.plainte),

      onItemAdd: async function(value) {

        const success = await send("insert", value);

        if (success) {
          loadInitialBadges();
        }
      },


      onItemRemove: async function(value) {

        const success = await send("delete", value);

        if (success) {
          loadInitialBadges();
        }
      }

    });

    /* ------------------------------
          DELETE BUTTON (×) CLICK
       ------------------------------ */
    document.addEventListener("click", function(e) {
      if (e.target.classList.contains("remove-item")) {

        const plainte = e.target.dataset.value;

        // delete from server
        send("delete", plainte);

        // remove badges from UI
        const prevBadge = e.target.previousElementSibling;
        if (prevBadge) prevBadge.remove();
        e.target.remove();

        // remove from TomSelect
        ts.removeItem(plainte, true);
      }
    });

  })();
</script>