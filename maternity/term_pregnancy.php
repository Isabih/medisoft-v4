<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Pregnancy Term</title>

  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet"
    href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

  <style>
    .main-container {
      padding: 16px;
    }

    .feedback {
      margin-top: 10px;
    }
  </style>
</head>

<body>
  <div class="main-container container mt-4">
    <div class="form-wrapper">
      <div class="header">
        <h1>Pregnancy Term</h1>
        <h6>Save the pregnancy term independently (ENUM-safe)</h6>
      </div>

      <div class="form-container">
        <form id="pregnancyTermForm" action="##" method="post">
          <input type="hidden" id="client_id_term" value="<?= htmlspecialchars($client_id ?? '') ?>">
          <input type="hidden" id="service_term" value="<?= htmlspecialchars($service ?? '') ?>">
          <input type="hidden" id="record_date_term" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

          <div class="form-group">
            <label for="term">Term of Pregnancy</label>
            <!-- IMPORTANT: values must match ENUM('Term delivery','Premature','Post term') -->
            <select id="term" name="term" required>
              <option value="">-- Select Term --</option>
              <option value="Term delivery">Term delivery (37-42 weeks)</option>
              <option value="Premature">Premature (&lt;37 weeks)</option>
              <option value="Post term">Post term (&gt;42 weeks)</option>
            </select>
          </div>
        </form>

        <div id="feedback-term" class="feedback"></div>

        <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
          <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function() {
      const form = document.getElementById("pregnancyTermForm");
      const fb = document.getElementById("feedback-term");
      const SAVE_API = base_url + "app/api/maternity/save_maternity_record.php";
      let isLoading = false;

      function debounce(fn, w = 400) {
        let t;
        return (...a) => {
          clearTimeout(t);
          t = setTimeout(() => fn(...a), w);
        }
      }

      function show(msg, type = "info") {
        fb.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
        if (!/Loading/i.test(msg)) {
          clearTimeout(show._t);
          show._t = setTimeout(() => fb.innerHTML = "", 3000);
        }
      }

      function getClientId() {
        let id = document.getElementById("client_id_term")?.value;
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
        return {
          client_id: getClientId(),
          service: document.getElementById("service_term").value || null,
          record_date: document.getElementById("record_date_term").value || null,
          pregnancy_term: form.term.value || null // MUST be one of: 'Term delivery', 'Premature', 'Post term'
        };
      }

      async function loadExisting() {
        const client_id = getClientId();
        if (!client_id) {
          show("⚠️ No client ID available. Please ensure client ID is provided.", "warning");
          return;
        }
        const url = base_url + `../app/api/maternity/get_maternal_record.php?client_id=${encodeURIComponent(client_id)}&latest=1`;

        isLoading = true;
        show("🔄 Loading existing data...", "info");
        try {
          const res = await fetch(url, {
            method: "GET",
            headers: {
              "Content-Type": "application/json"
            }
          });
          const txt = await res.text();
          if (!res.ok) throw new Error(`HTTP ${res.status}: ${txt}`);

          let json;
          try {
            json = JSON.parse(txt);
          } catch {
            throw new Error("Invalid JSON: " + txt);
          }

          if (json?.success && json?.data) {
            const v = json.data.pregnancy_term;
            // only set if valid enum
            if (["Term delivery", "Premature", "Post term"].includes(v)) {
              isLoading = true;
              const el = form.querySelector("#term");
              if (el) el.value = v;
              isLoading = false;
            }
            show("Data loaded successfully", "success");
          } else {
            show("No existing data found", "info");
          }
        } catch (e) {
          console.error(e);
          show("Could not load existing data: " + e.message, "warning");
        } finally {
          isLoading = false;
          setTimeout(() => {
            if (/Loading|loaded|No existing/.test(fb.innerText)) fb.innerHTML = "";
          }, 3000);
        }
      }

      async function submit() {
        if (isLoading) return;

        const p = getPayload();
        if (!p.client_id) return show("❌ Client ID required", "danger");
        // Guard: ensure enum-safe
        if (p.pregnancy_term && !["Term delivery", "Premature", "Post term"].includes(p.pregnancy_term)) {
          return show("❌ Invalid term value", "danger");
        }

        try {
          const r = await fetch(SAVE_API, {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify(p)
          });
          const txt = await r.text();
          let j = null;
          try {
            j = JSON.parse(txt);
          } catch {}
          if (!r.ok) {
            return show(`❌ Server error (${r.status}). ${j?.message || txt || "Unexpected response."}`, "danger");
          }
          if (j?.success) show("✅ " + (j.message || "Saved"), "success");
          else show("❌ " + (j?.message || "Save failed"), "danger");
        } catch (e) {
          console.error(e);
          show("❌ Network error or CORS blocked.", "danger");
        }
      }

      const deb = debounce(submit, 400);

      document.addEventListener("DOMContentLoaded", () => {
        loadExisting();
        form.querySelectorAll("select").forEach(el => el.addEventListener("change", () => setTimeout(deb, 50)));
      });
    })();
  </script>
</body>

</html>