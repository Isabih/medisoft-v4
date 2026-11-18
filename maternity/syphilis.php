<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Syphilis and HIV Information</title>

  <link rel="stylesheet" type="text/css" href="styles.css">
  <link rel="stylesheet"
    href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

  <style>
    .feedback {
      margin-top: 10px;
    }

    .loading {
      color: #007bff;
      font-style: italic;
    }

    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      grid-gap: 16px;
    }

    .radio-container {
      display: flex;
      gap: 16px;
      align-items: center;
    }

    .radio-option {
      margin-right: 12px;
    }

    .header h1 {
      margin-bottom: 0;
    }

    .header p {
      margin-top: 4px;
      color: #6c757d;
    }

    .main-container {
      padding: 16px;
    }
  </style>
</head>

<body>

  <div class="main-container container mt-4">
    <div class="form-wrapper">
      <div class="header">
        <h1>Syphilis and HIV Information</h1>
        <h6>Maternal HIV & Syphilis Info Entry</h6>
      </div>

      <div class="form-container">
        <form id="hivSyphilisForm" action="##" method="post">
          <!-- Hidden context -->
          <input type="hidden" id="client_id_hiv" value="<?= htmlspecialchars($client_id ?? '') ?>">
          <input type="hidden" id="service_hiv" value="<?= htmlspecialchars($service ?? '') ?>">
          <input type="hidden" id="record_date_hiv" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

          <div class="form-grid">
            <div class="form-group">
              <label for="rpr_result">Résultat RPR / RPR Result</label>
              <select id="rpr_result" name="rpr_result" required>
                <option value="" disabled selected>-- Select --</option>
                <option value="P">Positive</option>
                <option value="N">Negative</option>
                <option value="ND">Not done</option>
              </select>
            </div>

            <div class="form-group">
              <label for="hiv_status">Statut VIH à l'admission / HIV Status on Admission</label>
              <select id="hiv_status" name="hiv_status" required>
                <option value="" disabled selected>-- Select --</option>
                <option value="P">Positive</option>
                <option value="N">Negative</option>
              </select>
            </div>

            <div class="form-group">
              <label for="hiv_testing_labor">Test VIH pendant le travail / HIV Testing During Labor</label>
              <select id="hiv_testing_labor" name="hiv_testing_labor" required>
                <option value="" disabled selected>-- Select --</option>
                <option value="P">Positive</option>
                <option value="N">Negative</option>
                <option value="ND">Not done</option>
              </select>
            </div>

            <div class="form-group">
              <label for="tracnet">TRACNET de la mère / Mother's TracNet ID</label>
              <input type="text" id="tracnet" name="tracnet" placeholder="TracNet ID" required>
            </div>

            <div class="form-group">
              <label for="art_regimen">ARV Regimen (e.g., ABC+3TC/DTG)</label>
              <input type="text" id="art_regimen" name="art_regimen" placeholder="Regimen">
            </div>

            <div class="form-group">
              <label class="radio-group-label d-block">ARV started during labor?</label>
              <div class="radio-container">
                <label class="radio-option"><input type="radio" name="arv_started" value="Y" required> Yes</label>
                <label class="radio-option"><input type="radio" name="arv_started" value="N" required> No</label>
              </div>
            </div>

            <div class="form-group">
              <label for="arv_date">Date ARV Started</label>
              <input type="date" id="arv_date" name="arv_date">
            </div>

            <div class="form-group">
              <label class="radio-group-label d-block">DTG 3D given during labor?</label>
              <div class="radio-container">
                <label class="radio-option"><input type="radio" name="dtg_given" value="Y" required> Yes</label>
                <label class="radio-option"><input type="radio" name="dtg_given" value="N" required> No</label>
              </div>
            </div>

            <div class="form-group">
              <label for="azt_syrup_date">AZT+NVP syrup given (date/time)</label>
              <input type="date" id="azt_syrup_date" name="azt_syrup_date">
              <input type="time" id="azt_syrup_time" name="azt_syrup_time" class="mt-2">
            </div>

            <div class="form-group">
              <label for="followup_location">Lieu de suivi postnatal / Infant follow-up location</label>
              <input type="text" id="followup_location" name="followup_location">
            </div>

            <div class="form-group">
              <label class="radio-group-label d-block">Service de suivi notifié / Follow-up service notified?</label>
              <div class="radio-container">
                <label class="radio-option"><input type="radio" name="notified" value="Y" required> Yes</label>
                <label class="radio-option"><input type="radio" name="notified" value="N" required> No</label>
              </div>
            </div>
          </div>
        </form>

        <div id="feedback-hiv" class="feedback"></div>

        <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
          <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function() {
      const form = document.getElementById("hivSyphilisForm");
      const feedback = document.getElementById("feedback-hiv");
      let isLoading = false; // prevent autosave while populating

      /* -----------------------
         Helpers
      ------------------------*/
      function debounce(fn, wait = 400) {
        let t;
        return (...a) => {
          clearTimeout(t);
          t = setTimeout(() => fn(...a), wait)
        }
      }

      function show(msg, type = "info") {
        feedback.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
        if (!String(msg).includes("Loading")) {
          clearTimeout(show._t);
          show._t = setTimeout(() => feedback.innerHTML = "", 3000);
        }
      }

      // Try multiple sources for client_id, like your antenatal form
      function getClientId() {
        let id = document.getElementById("client_id_hiv")?.value;
        if (!id) {
          const qs = new URLSearchParams(window.location.search);
          id = qs.get("client_id");
        }
        if (!id && typeof(Storage) !== "undefined") {
          id = sessionStorage.getItem("client_id");
        }
        if (!id && typeof window.CLIENT_ID !== "undefined") {
          id = window.CLIENT_ID;
        }
        return id || "";
      }

      function getPayload() {
        const arv_started = form.querySelector('input[name="arv_started"]:checked');
        const dtg_given = form.querySelector('input[name="dtg_given"]:checked');
        const notified = form.querySelector('input[name="notified"]:checked');

        return {
          client_id: getClientId(),
          service: document.getElementById("service_hiv")?.value || null,
          record_date: document.getElementById("record_date_hiv")?.value || null,

          // API field names expected by your backend
          rpr_result: form.rpr_result.value || null,
          hiv_status_admission: form.hiv_status.value || null,
          hiv_testing_during_labor: form.hiv_testing_labor.value || null,
          tracnet_id: form.tracnet.value || null,
          art_regimen: form.art_regimen.value || null,
          arv_started_labor: arv_started ? arv_started.value : null,
          arv_start_date: form.arv_date.value || null,
          dtg_given: dtg_given ? dtg_given.value : null,
          azt_syrup_date: form.azt_syrup_date.value || null,
          azt_syrup_time: form.azt_syrup_time.value || null,
          followup_location: form.followup_location.value || null,
          followup_notified: notified ? notified.value : null
        };
      }

      /* -----------------------
         Load existing data
      ------------------------*/
      async function loadExistingData() {
        const client_id = getClientId();
        if (!client_id) {
          show("⚠️ No client ID available. Please ensure client ID is provided.", "warning");
          return;
        }

        const apiUrl = base_url + `../app/api/maternity/get_maternal_record.php?client_id=${encodeURIComponent(client_id)}&latest=1`;
        isLoading = true;
        show("🔄 Loading existing data...", "info");

        try {
          const res = await fetch(apiUrl, {
            method: "GET",
            headers: {
              "Content-Type": "application/json"
            }
          });
          const text = await res.text();

          if (!res.ok) {
            throw new Error(`HTTP ${res.status}: ${text}`);
          }

          let json;
          try {
            json = JSON.parse(text);
          } catch (parseErr) {
            throw new Error("Invalid JSON: " + text);
          }

          if (json?.success && json?.data && Object.keys(json.data).length) {
            populateForm(json.data);
            show("Data loaded successfully", "success");
          } else {
            show("No existing data found", "info");
          }
        } catch (err) {
          console.error("Load error:", err);
          show("Could not load existing data: " + err.message, "warning");
        } finally {
          isLoading = false;
          setTimeout(() => {
            if (/Loading|loaded|No existing/.test(feedback.innerText)) feedback.innerHTML = "";
          }, 3000);
        }
      }

      function populateForm(data) {
        // Map: API field name -> form control name/id
        const map = {
          rpr_result: "rpr_result",
          hiv_status_admission: "hiv_status",
          hiv_testing_during_labor: "hiv_testing_labor",
          tracnet_id: "tracnet",
          art_regimen: "art_regimen",
          arv_started_labor: "arv_started", // radio (Y/N)
          arv_start_date: "arv_date",
          dtg_given: "dtg_given", // radio (Y/N)
          azt_syrup_date: "azt_syrup_date",
          azt_syrup_time: "azt_syrup_time",
          followup_location: "followup_location",
          followup_notified: "notified" // radio (Y/N)
        };

        isLoading = true; // guard autosave while setting values

        Object.entries(map).forEach(([apiField, formName]) => {
          const value = data?.[apiField];
          if (value === undefined || value === null || value === "") return;

          // Radios
          if (["arv_started", "dtg_given", "notified"].includes(formName)) {
            const radio = form.querySelector(`input[name="${formName}"][value="${value}"]`);
            if (radio) {
              radio.checked = true;
            }
            return;
          }

          // Inputs/selects
          const el = form.querySelector(`#${formName}, [name="${formName}"]`);
          if (el) {
            el.value = value;
          }
        });

        // done populating
        setTimeout(() => {
          isLoading = false;
        }, 50);
      }

      /* -----------------------
         Submit (auto-save)
      ------------------------*/
      async function submit() {
        if (isLoading) return; // don't save while loading values

        const payload = getPayload();
        if (!payload.client_id) return show("❌ Client ID is required.", "danger");

        try {
          const res = await fetch(base_url + "app/api/maternity/save_maternity_record.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify(payload)
          });
          const text = await res.text();
          let json = null;
          try {
            json = JSON.parse(text);
          } catch {}

          if (!res.ok) {
            return show(`❌ Server error (${res.status}). ${json?.message || text || "Unexpected response."}`, "danger");
          }
          if (json?.success) {
            show("✅ " + (json.message || "Saved."), "success");
          } else {
            show("❌ " + (json?.message || "Save failed."), "danger");
          }
        } catch (e) {
          console.error(e);
          show("❌ Network error or CORS blocked.", "danger");
        }
      }

      const debouncedSubmit = debounce(submit, 400);

      /* -----------------------
         Init
      ------------------------*/
      document.addEventListener("DOMContentLoaded", () => {
        // load existing record first
        loadExistingData();

        // auto-save on changes
        form.querySelectorAll("input, select").forEach(el => {
          el.addEventListener("change", () => {
            // small delay to ensure change propagation
            setTimeout(debouncedSubmit, 50);
          });
        });
      });
    })();
  </script>

</body>

</html>