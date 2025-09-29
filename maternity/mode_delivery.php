<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<link rel="stylesheet" href="styles.css">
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
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
  }

  .form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
  }

  .form-group input[type="text"] {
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
      <h1>Maternal Health Record</h1>
      <h6>Delivery Information</h6>
    </div>

    <div class="form-container">
      <form id="deliveryInfoForm" action="##" method="post">
        <input type="hidden" id="c" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_delivery" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_delivery" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <!-- creating mode of delivery form and placenta delivery form with time of placenta delivery -->
        <div class="form-grid">
          <div class="form-group">
            <label for="delivery_mode">Mode of delivery</label>
            <select name="delivery_mode" class="form-control" required>
              <option value="">-- Select Mode of Delivery --</option>
              <option value="Normal Vaginal Delivery">Normal Vaginal Delivery (NVD)</option>
              <option value="Assisted - Vacuum">Assisted Vaginal (Vacuum)</option>
              <option value="Assisted - Forceps">Assisted Vaginal (Forceps)</option>
              <option value="Elective C-section">Cesarean Section (Elective)</option>
              <option value="Emergency C-section">Cesarean Section (Emergency)</option>
              <option value="VBAC">Vaginal Birth After Cesarean (VBAC)</option>
            </select>
          </div>
          <div class="form-group">
            <div for="placenta_delivery" class="form-group">
              <label for="placenta_delivery">Placenta delivery</label>
              <select name="placenta_delivery" class="form-control">
                <option value="">-- Select Placenta Delivery --</option>
                <option value="Spontaneous">Spontaneous</option>
                <option value="Assisted">Assisted (Active Management)</option>
                <option value="Manual Removal">Manual Removal</option>
                <option value="Retained">Retained</option>
              </select>
            </div>
            <div class="form-group">
              <label for="placenta_time">Time of Placenta Delivery</label>
              <input type="time" id="placenta_time" name="placenta_time" placeholder="HH:MM">
            </div>

            <div class="form-group">
              <label class="radio-group-label">Delivery location</label>
              <div class="radio-container">
                <label class="radio-option"><input type="radio" name="delivery_location" value="H" required> Home</label>
                <label class="radio-option"><input type="radio" name="delivery_location" value="F" required> Facility</label>
              </div>
            </div>

            <div class="form-group">
              <label for="complications">Complications</label>
              <input type="text" id="complications" name="complications" placeholder="Describe any complications">
            </div>

            <div class="form-group">
              <label class="radio-group-label">Episiotomy performed (Y/N)</label>
              <div class="radio-container">
                <label class="radio-option"><input type="radio" name="episiotomy" value="Y" required> Yes</label>
                <label class="radio-option"><input type="radio" name="episiotomy" value="N" required> No</label>
              </div>
            </div>

            <div class="form-group">
              <label class="radio-group-label">Healthcare Provider</label>
              <div class="radio-container">
                <label class="radio-option"><input type="radio" name="provider" value="D" required> Doctor</label>
                <label class="radio-option"><input type="radio" name="provider" value="M" required> Midwife</label>
                <label class="radio-option"><input type="radio" name="provider" value="N" required> Nurse</label>
              </div>
            </div>

            <div class="form-group">
              <label class="radio-group-label">Oxytocin given after birth (Y/N)</label>
              <div class="radio-container">
                <label class="radio-option"><input type="radio" name="oxytocin_post_birth" value="Y" required> Yes</label>
                <label class="radio-option"><input type="radio" name="oxytocin_post_birth" value="N" required> No</label>
              </div>
            </div>
          </div>
        </div>
      </form>

      <div id="feedback-delivery" class="mt-3"></div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    const form = document.getElementById("deliveryInfoForm");
    const feedback = document.getElementById("feedback-delivery");
    const API = base_url + "app/api/maternity/save_maternity_record.php";
    let isLoading = false;

    const debounce = (fn, wait = 400) => {
      let timeout;
      return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => fn(...args), wait);
      };
    };

    const show = (msg, type = "info") => {
      feedback.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
      if (!msg.includes("Loading")) {
        clearTimeout(show._timeout);
        show._timeout = setTimeout(() => feedback.innerHTML = "", 3000);
      }
    };

    function getData() {
      return {
        client_id: document.getElementById("client_id_delivery").value || "",
        service: document.getElementById("service_delivery").value || null,
        // record_date: document.getElementById("record_date_delivery").value || null,  // ← REMOVED - PHP handles this automatically

        delivery_mode: form.delivery_mode.value || null,
        placenta_delivery: form.placenta_delivery.value || null,
        placenta_time: form.placenta_time.value || null,
        delivery_location: form.querySelector('input[name="delivery_location"]:checked')?.value || null,
        complications: form.complications.value || null,
        episiotomy: form.querySelector('input[name="episiotomy"]:checked')?.value || null,
        provider: form.querySelector('input[name="provider"]:checked')?.value || null,
        oxytocin_post_birth: form.querySelector('input[name="oxytocin_post_birth"]:checked')?.value || null
      };
    }

    // Function to get client ID dynamically
    function getClientId() {
      // Method 1: Try to get from hidden input
      let client_id = document.getElementById("client_id_delivery")?.value;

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
      const apiUrl = base_url + `app/api/maternity/get_maternal_record.php?client_id=${encodeURIComponent(client_id)}&latest=1`;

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
        'delivery_mode': 'delivery_mode',
        'placenta_delivery': 'placenta_delivery',
        'placenta_time': 'placenta_time',
        'delivery_location': 'delivery_location',
        'complications': 'complications',
        'episiotomy': 'episiotomy',
        'provider': 'provider',
        'oxytocin_post_birth': 'oxytocin_post_birth'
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
              // Handle regular input fields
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
        const res = await fetch(API, {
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

        if (res.ok && json?.success) {
          show("✅ " + (json.message || "Saved successfully"), "success");
        } else {
          show("❌ " + (json?.message || text || "Save failed"), "danger");
        }
      } catch (e) {
        console.error("Network error:", e);
        show("❌ Network error. Please try again.", "danger");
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