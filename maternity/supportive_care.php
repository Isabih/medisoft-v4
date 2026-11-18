<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<link rel="stylesheet" type="text/css" href="styles.css">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

<style>
  .feedback {
    margin-top: 10px;
  }

  .loading {
    color: #007bff;
    font-style: italic;
  }
</style>

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>SUPPORTIVE CARE</h1>
    </div>

    <div class="form-container">
      <form id="supportiveCareForm" action="##" method="post">
        <!-- Hidden context (UNIQUE IDs) -->
        <input type="hidden" id="client_id_supportive_care" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_supportive_care" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_supportive_care" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label class="radio-group-label">Pain relief (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="pain_releif" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="pain_releif" value="N" required> No</label>
            </div>
          </div>
          <div class="form-group">
            <label class="radio-group-label">Oral Fluid (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oral_fluid" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oral_fluid" value="N" required> No</label>
            </div>
          </div>

        </div>
      </form>

      <div id="feedback-supportive_care" class="mt-3"></div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    //functional JS for supportive care form
    const form = document.getElementById("supportiveCareForm");
    const feedback = document.getElementById("feedback-supportive_care");
    let isLoading = false;

    function debounce(fn, wait = 400) {
      let t;
      return (...a) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...a), wait)
      }
    }

    function show(msg, type = "info") {
      feedback.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
      if (!/Loading/i.test(msg)) {
        clearTimeout(show._t);
        show._t = setTimeout(() => feedback.innerHTML = "", 3000);
      }
    }

    // Read only fields that actually exist in the form
    function getData() {
      const pain_releif = form.querySelector('input[name="pain_releif"]:checked');
      const oral_fluid = form.querySelector('input[name="oral_fluid"]:checked');

      return {
        client_id: document.getElementById("client_id_supportive_care")?.value || "",
        service: document.getElementById("service_supportive_care")?.value || null,
        record_date: document.getElementById("record_date_supportive_care")?.value || null, // keep if API needs it

        // Keep exact keys expected by API:
        pain_releif: pain_releif ? pain_releif.value : null, // 'Y' | 'N'
        oral_fluid: oral_fluid ? oral_fluid.value : null // 'Y' | 'N'
        // -> Do NOT reference prolonged_labour / oxytocin_* / delivery_date unless you add those inputs.
      };
    }

    function getClientId() {
      let client_id = document.getElementById("client_id_supportive_care")?.value;
      if (!client_id) client_id = new URLSearchParams(location.search).get("client_id");
      if (!client_id && typeof(Storage) !== "undefined") client_id = sessionStorage.getItem("client_id");
      if (!client_id && typeof window.CLIENT_ID !== "undefined") client_id = window.CLIENT_ID;
      return client_id;
    }

    function loadExistingData() {
      const client_id = getClientId();
      if (!client_id) {
        show("⚠️ No client ID available. Please ensure client ID is provided.", "warning");
        setTimeout(() => feedback.innerHTML = "", 3000);
        return;
      }
      if (!base_url) {
        show("⚠️ base_url is not defined.", "warning");
        return;
      }

      isLoading = true;
      show("🔄 Loading existing data...", "info");

      const apiUrl = base_url + `../app/api/maternity/get_maternal_record.php?client_id=${encodeURIComponent(client_id)}&latest=1`;

      fetch(apiUrl, {
          method: "GET",
          headers: {
            "Content-Type": "application/json"
          }
        })
        .then(r => {
          if (!r.ok) throw new Error(`HTTP ${r.status}`);
          return r.text();
        })
        .then(text => {
          let data;
          try {
            data = JSON.parse(text);
          } catch (e) {
            throw new Error("Invalid JSON from server");
          }
          if (data?.success && data?.data) {
            populateForm(data.data);
            show("Data loaded successfully", "success");
          } else {
            show("No existing data found", "info");
          }
        })
        .catch(err => show("Could not load existing data: " + err.message, "warning"))
        .finally(() => {
          isLoading = false;
          setTimeout(() => {
            if (/Loading|loaded|No existing/.test(feedback.innerHTML)) feedback.innerHTML = "";
          }, 3000);
        });
    }

    function populateForm(data) {
      // Only set the fields you actually have
      if (data.pain_releif) {
        const r = form.querySelector(`input[name="pain_releif"][value="${data.pain_releif}"]`);
        if (r) r.checked = true;
      }
      if (data.oral_fluid) {
        const r = form.querySelector(`input[name="oral_fluid"][value="${data.oral_fluid}"]`);
        if (r) r.checked = true;
      }
    }

    async function submit() {
      if (isLoading) return;

      const payload = getData();
      if (!payload.client_id) return show("❌ Client ID is required.", "danger");
      if (!base_url) return show("❌ base_url is not defined.", "danger");

      try {
        const res = await fetch(base_url + "app/api/maternity/save_maternity_record.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          }, // keep JSON only if your PHP decodes php://input
          body: JSON.stringify(payload)
        });
        const text = await res.text();
        let json;
        try {
          json = JSON.parse(text);
        } catch {
          /* keep raw text */ }

        if (!res.ok) return show(`❌ Server error (${res.status}). ${json?.message || text || "Unexpected response."}`, "danger");
        if (json?.success) show("✅ " + (json.message || "Saved."), "success");
        else show("❌ " + (json?.message || "Save failed."), "danger");
      } catch (e) {
        console.error(e);
        show("❌ Network error or CORS blocked.", "danger");
      }
    }

    document.addEventListener("DOMContentLoaded", function() {
      loadExistingData();
      const debounced = debounce(submit, 400);
      form.querySelectorAll("input, select").forEach(el => el.addEventListener("change", debounced));

      // Optional: prevent accidental real submission if user hits Enter
      form.addEventListener("submit", e => {
        e.preventDefault();
        submit();
      });
    });
  })();
</script>