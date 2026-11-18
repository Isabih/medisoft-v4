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

  .radio-container {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
  }

  .radio-option {
    margin-right: 15px;
    font-weight: normal;
  }

  .form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
  }

  .form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
  }

  .form-group input,
  .form-group select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
  }
</style>

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Newborn Information</h1>
      <h6>Please fill out newborn details carefully</h6>
    </div>

    <div class="form-container">
      <form id="newbornForm" action="##" method="post">
        <!-- Hidden context -->
        <input type="hidden" id="client_id_newborn" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_newborn" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_newborn" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label for="newborn_name">Nom du nouveau-né / Name of newborn</label>
            <input type="text" id="newborn_name" name="newborn_name" placeholder="Enter newborn's name" required>
          </div>

          <div class="form-group">
            <label for="sex">Sexe / Sex (M/F)</label>
            <select id="sex" name="sex" required>
              <option value="" disabled selected>-- Select Sex --</option>
              <option value="M">M</option>
              <option value="F">F</option>
            </select>
          </div>

          <div class="form-group">
            <label for="status">État du nouveau-né / Newborn status</label>
            <!-- <input type="text" id="status" name="status" placeholder="e.g., Stable, Critical" required> -->
            <select id="status" name="status" required>
              <option value="" disabled selected>-- Select Status --</option>
              <option value="1">live birth</option>
              <option value="2">fresh stillbirth</option>
              <option value="3">macerated stillbirth</option>
            </select>
          </div>

          <div class="form-group">
            <label for="apgar1">APGAR M1</label>
            <input type="number" id="apgar1" name="apgar1" min="0" max="10" placeholder="0-10" required>
          </div>

          <div class="form-group">
            <label for="apgar5">APGAR 5 M</label>
            <input type="number" id="apgar5" name="apgar5" min="0" max="10" placeholder="0-10" required>
          </div>

          <div class="form-group">
            <label for="apgar10">APGAR 10 M</label>
            <input type="number" id="apgar10" name="apgar10" min="0" max="10" placeholder="0-10" required>
          </div>

          <div class="form-group">
            <label for="live_outcome">Issue du bébé né vivant / Outcome of live newborn</label>
            <input type="text" id="live_outcome" name="live_outcome" placeholder="Describe outcome" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Newborns placed skin-to-skin after birth (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="skin_contact" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="skin_contact" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Cri à la naissance / Cry at birth (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="cry_at_birth" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="cry_at_birth" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Réanimé / Resuscitation actions taken</label>
            <select name="resuscitated" required>
              <option value="" disabled selected>-- Select Action --</option>
              <option value="none">None</option>
              <option value="stimulation">Stimulation</option>
              <option value="bag&mask">Bag & mask</option>
            </select>
            <!-- <div class="radio-container">
              <label class="radio-option"><input type="radio" name="resuscitated" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="resuscitated" value="N" required> No</label>
            </div>-->
          </div>

          <div class="form-group">
            <label class="radio-group-label">Réanimé et cri dans 5 min / Cried within 5 min (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="cry_5min" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="cry_5min" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="head_circumference">Périmètre crânien / Head circumference (cm)</label>
            <input type="number" step="0.1" id="head_circumference" name="head_circumference" min="10" max="50" placeholder="cm" required>
          </div>

          <div class="form-group">
            <label for="height">Height (cm)</label>
            <input type="number" step="0.1" id="height" name="height" min="20" max="70" placeholder="cm" required>
          </div>

          <div class="form-group">
            <label for="weight">Weight at birth (kg)</label>
            <input type="number" step="0.01" id="weight" name="weight" min="0.5" max="6" placeholder="kg" required>
          </div>
        </div>
      </form>

      <div id="feedback-newborn" class="mt-3"></div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    const form = document.getElementById("newbornForm");
    const feedback = document.getElementById("feedback-newborn");
    let isLoading = false;

    function debounce(fn, wait = 400) {
      let timeout;
      return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => fn(...args), wait);
      };
    }

    function show(msg, type = "info") {
      feedback.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
      if (!msg.includes("Loading")) {
        clearTimeout(show._timeout);
        show._timeout = setTimeout(() => feedback.innerHTML = "", 3000);
      }
    }

    function getData() {
      const skin = form.querySelector('input[name="skin_contact"]:checked');
      const cry = form.querySelector('input[name="cry_at_birth"]:checked');
      const resus = form.querySelector('input[name="resuscitated"]:checked');
      const cry5 = form.querySelector('input[name="cry_5min"]:checked');

      return {
        client_id: document.getElementById("client_id_newborn")?.value || "",
        service: document.getElementById("service_newborn")?.value || null,
        // record_date: document.getElementById("record_date_newborn")?.value || null,  // ← REMOVED - PHP handles this automatically

        newborn_name: form.newborn_name.value || null,
        newborn_sex: form.sex.value || null,
        newborn_status: form.status.value || null,
        apgar1: form.apgar1.value || null,
        apgar5: form.apgar5.value || null,
        apgar10: form.apgar10.value || null,
        newborn_outcome: form.live_outcome.value || null,
        skin_to_skin: skin ? skin.value : null,
        cry_at_birth: cry ? cry.value : null,
        resuscitated: resus ? resus.value : null,
        cry_within_5min: cry5 ? cry5.value : null,
        head_circumference: form.head_circumference.value || null,
        newborn_height: form.height.value || null,
        birth_weight: form.weight.value || null
      };
    }

    // Function to get client ID dynamically
    function getClientId() {
      // Method 1: Try to get from hidden input
      let client_id = document.getElementById("client_id_newborn")?.value;

      // Method 2: Try to get from URL parameters
      if (!client_id) {
        const urlParams = new URLSearchParams(window.location.search);
        client_id = urlParams.get('client_id');
      }

      // Method 3: Try to get from session storage
      if (!client_id && typeof(Storage) !== "undefined") {
        client_id = sessionStorage.getItem('client_id');
      }

      // Method 4: Try to get from global JavaScript variable
      if (!client_id && typeof window.CLIENT_ID !== 'undefined') {
        client_id = window.CLIENT_ID;
      }

      console.log("Client ID found:", client_id); // Debug log
      return client_id;
    }

    // Function to load existing data from API
    function loadExistingData() {
      const client_id = getClientId();

      if (!client_id) {
        console.warn("No client ID found - checking all possible sources");
        show("⚠️ No client ID available. Please ensure client ID is provided.", "warning");
        setTimeout(() => {
          feedback.innerHTML = "";
        }, 3000);
        return;
      }

      isLoading = true;
      show("🔄 Loading existing data...", "info");

      // Use 'latest=1' to get the most recent record
      const apiUrl = base_url + `../app/api/maternity/get_maternal_record.php?client_id=${encodeURIComponent(client_id)}&latest=1`;

      console.log("API URL:", apiUrl); // Debug log

      fetch(apiUrl, {
          method: "GET",
          headers: {
            "Content-Type": "application/json"
          }
        })
        .then(response => {
          console.log("Response status:", response.status); // Debug log

          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }

          return response.text(); // Get as text first to see raw response
        })
        .then(text => {
          console.log("Raw response:", text); // Debug log

          try {
            const data = JSON.parse(text);
            console.log("Parsed data:", data);

            if (data.success && data.data && Object.keys(data.data).length > 0) {
              populateForm(data.data);
              show("Data loaded successfully", "success");
            } else {
              console.log("No data found or empty data object");
              show("No existing data found", "info");
            }
          } catch (parseError) {
            console.error("JSON parse error:", parseError);
            console.error("Raw text that failed to parse:", text);
            show("Invalid response from server", "danger");
          }
        })
        .catch(error => {
          console.error("Fetch error details:", error);
          console.error("Error message:", error.message);
          show("Could not load existing data: " + error.message, "warning");
        })
        .finally(() => {
          isLoading = false;
          // Clear the loading message after a short delay
          setTimeout(() => {
            if (feedback.innerHTML.includes("Loading") || feedback.innerHTML.includes("loaded") || feedback.innerHTML.includes("No existing")) {
              feedback.innerHTML = "";
            }
          }, 3000);
        });
    }

    // Function to populate form with data
    function populateForm(data) {
      // Map API field names to form field names
      const fieldMap = {
        'newborn_name': 'newborn_name',
        'newborn_sex': 'sex',
        'newborn_status': 'status',
        'apgar1': 'apgar1',
        'apgar5': 'apgar5',
        'apgar10': 'apgar10',
        'newborn_outcome': 'live_outcome',
        'skin_to_skin': 'skin_contact',
        'cry_at_birth': 'cry_at_birth',
        'resuscitated': 'resuscitated',
        'cry_within_5min': 'cry_5min',
        'head_circumference': 'head_circumference',
        'newborn_height': 'height',
        'birth_weight': 'weight'
      };

      // Populate form fields
      Object.entries(fieldMap).forEach(([apiField, formField]) => {
        if (data[apiField] !== null && data[apiField] !== undefined && data[apiField] !== '') {
          const element = form.querySelector(`[name="${formField}"]`);

          if (element) {
            if (element.type === 'radio') {
              // Handle radio buttons
              const radioButton = form.querySelector(`input[name="${formField}"][value="${data[apiField]}"]`);
              if (radioButton) {
                radioButton.checked = true;
              }
            } else {
              // Handle regular input and select fields
              element.value = data[apiField];
            }
          }
        }
      });
    }

    async function submit() {
      // Don't submit while loading existing data
      if (isLoading) {
        return;
      }

      const payload = getData();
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
        } catch (parseError) {
          console.error("JSON parse error:", parseError);
        }

        if (!res.ok) return show(`❌ Server error (${res.status}). ${json?.message||text||"Unexpected response."}`, "danger");
        if (json?.success) {
          show("✅ " + (json.message || "Saved successfully."), "success");
        } else {
          show("❌ " + (json?.message || "Save failed."), "danger");
        }
      } catch (e) {
        console.error("Network error:", e);
        show("❌ Network error or CORS blocked.", "danger");
      }
    }

    // Initialize form when page loads
    document.addEventListener("DOMContentLoaded", function() {
      // Load existing data first
      loadExistingData();

      // Set up auto-submit on field change with debouncing
      const debouncedSubmit = debounce(submit, 400);
      form.querySelectorAll("input, select").forEach(el =>
        el.addEventListener("change", debouncedSubmit)
      );
    });
  })();
</script>